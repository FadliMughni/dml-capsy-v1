<?php

namespace Tests\Feature;

use App\Enums\InquiryStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\UserRole;
use App\Enums\VerificationResult;
use App\Models\Inquiry;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Notifications\OrderUpdatedNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Member Portal (UC-07 s/d UC-12) dan alur status pesanan sesuai Tabel 2 laporan. */
class MemberPortalTest extends TestCase
{
    use RefreshDatabase;

    private User $member;

    private User $marketing;

    private User $gudang;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        Storage::fake(Order::DISK);

        $this->member = User::where('email', 'member@dml.test')->firstOrFail();
        $this->marketing = User::where('email', 'marketing@dml.test')->firstOrFail();
        $this->gudang = User::where('email', 'gudang@dml.test')->firstOrFail();
    }

    // ---------------- UC-07 Registrasi & Login ----------------

    public function test_guest_can_register_as_member_and_is_logged_in(): void
    {
        $this->get(route('member.register'))->assertOk()->assertSee('Daftar Akun Member');

        $this->post(route('member.register.store'), [
            'name' => 'Rudi Hartono', 'company' => 'PT Armada Logistik', 'phone' => '081233344455',
            'email' => 'Rudi@Armada.co.id', 'password' => 'rahasia123', 'password_confirmation' => 'rahasia123', 'agree' => '1',
        ])->assertRedirect(route('member.orders.index'));

        $user = User::where('email', 'rudi@armada.co.id')->firstOrFail();
        $this->assertTrue($user->isMember());
        $this->assertFalse($user->canAccessBackoffice());
        $this->assertAuthenticatedAs($user);
    }

    public function test_registration_validates_input(): void
    {
        $this->post(route('member.register.store'), [
            'name' => 'X', 'phone' => '12', 'email' => 'member@dml.test', 'password' => 'short', 'password_confirmation' => 'beda',
        ])->assertSessionHasErrors(['email', 'phone', 'password', 'agree']);

        $this->assertGuest();
    }

    public function test_member_login_rejects_staff_and_inactive_accounts(): void
    {
        $this->post(route('member.login'), ['email' => 'member@dml.test', 'password' => 'password'])
            ->assertRedirect(route('member.orders.index'));
        $this->post(route('member.logout'))->assertRedirect(route('member.portal'));

        $this->post(route('member.login'), ['email' => 'marketing@dml.test', 'password' => 'password'])->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->member->forceFill(['is_active' => false])->save();
        $this->post(route('member.login'), ['email' => 'member@dml.test', 'password' => 'password'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_guests_are_sent_to_member_login_and_members_cannot_open_backoffice(): void
    {
        $this->get(route('member.orders.index'))->assertRedirect(route('member.portal'));
        $this->actingAs($this->member)->get(route('backoffice.marketing.dashboard'))->assertForbidden();
    }

    // ---------------- UC-10, UC-11, UC-12 ----------------

    public function test_member_sees_active_orders_history_and_proof_of_delivery(): void
    {
        $active = $this->member->orders()->active()->pluck('order_number');
        $closed = $this->member->orders()->closed()->pluck('order_number');
        $this->assertCount(9, $active);
        $this->assertCount(3, $closed);

        $index = $this->actingAs($this->member)->get(route('member.orders.index'))->assertOk()
            ->assertSee('menunggu tindakan Anda')
            ->assertSee('LOI-DEMO-M03');
        $active->each(fn ($n) => $index->assertSee($n));
        $closed->each(fn ($n) => $index->assertDontSee($n));

        $history = $this->get(route('member.orders.history'))->assertOk();
        $closed->each(fn ($n) => $history->assertSee($n));

        $done = $this->member->orders()->where('status', OrderStatus::Selesai->value)->firstOrFail();
        $this->get(route('member.orders.show', $done))->assertOk()
            ->assertSee('Proof of Delivery')
            ->assertSee($done->pod_receiver_name)
            ->assertSee('Linimasa Pesanan')
            ->assertSee('Diterima (Proof of Delivery)');
        $this->get(route('member.orders.file', [$done, 'bukti-terima']))->assertOk()->assertHeader('Content-Type', 'image/svg+xml');
    }

    public function test_member_cannot_open_other_members_order(): void
    {
        $order = $this->member->orders()->firstOrFail();
        $other = User::factory()->create();
        $other->assignRole(UserRole::Member);

        $this->actingAs($other)->get(route('member.orders.show', $order))->assertNotFound();
        $this->actingAs($other)->get(route('member.orders.file', [$order, 'bukti-bayar']))->assertNotFound();
    }

    // ---------------- Alur end-to-end (UAT laporan Tabel 7 no. 2) ----------------

    public function test_full_flow_from_inquiry_to_completed_order(): void
    {
        Notification::fake();
        $product = Product::active()->firstOrFail();

        // LOI dari Daftar Permintaan oleh member yang login → tersimpan & tertaut, kontak terisi dari profil.
        $this->actingAs($this->member)->postJson(route('order-list.store'), [
            'items' => [['product_id' => $product->id, 'quantity' => 100, 'unit' => 'Pcs']],
        ])->assertCreated();
        $inquiry = Inquiry::latest('id')->firstOrFail();
        $this->assertSame($this->member->id, $inquiry->user_id);
        $this->assertSame($this->member->name, $inquiry->name);
        $this->assertMatchesRegularExpression('/^LOI-\d{8}-\d{4}$/', $inquiry->inquiry_number);
        $this->assertSame(InquiryStatus::Baru, $inquiry->status);

        // Konversi hanya setelah verifikasi Gudang.
        $this->actingAs($this->marketing)->get(route('backoffice.marketing.orders.create', $inquiry))
            ->assertRedirect(route('backoffice.marketing.inquiries.show', $inquiry));

        $this->post(route('backoffice.marketing.inquiries.verification.store', $inquiry))->assertRedirect();
        $vr = $inquiry->verificationRequests()->firstOrFail();
        $this->actingAs($this->gudang)->put(route('backoffice.gudang.verifications.update', $vr), [
            'result' => VerificationResult::Tersedia->value, 'available_quantity' => 100,
        ])->assertRedirect();

        // FR-19: konversi tanpa input ulang → inquiry Dikonversi, pesanan Menunggu Konfirmasi.
        $this->actingAs($this->marketing)->get(route('backoffice.marketing.orders.create', $inquiry))->assertOk()->assertSee($product->name);
        $this->post(route('backoffice.marketing.orders.store', $inquiry), [
            'member_id' => $this->member->id,
            'items' => [['product_id' => $product->id, 'product_name' => $product->name, 'quantity' => 100, 'unit' => 'Pcs', 'unit_price' => 15000]],
            'shipping_cost' => 50000,
            'shipping_address' => 'Jl. Industri No. 1, Bekasi',
        ])->assertRedirect();

        $order = Order::where('inquiry_id', $inquiry->id)->firstOrFail();
        $this->assertSame(OrderStatus::MenungguKonfirmasi, $order->status);
        $this->assertSame(InquiryStatus::Dikonversi, $inquiry->fresh()->status);
        $this->assertSame(1_550_000, $order->total);
        Notification::assertSentTo($this->member, OrderUpdatedNotification::class);

        // FR-20: Marketing mengubah detail sebelum konfirmasi.
        $this->put(route('backoffice.marketing.orders.update', $order), [
            'items' => [['product_id' => $product->id, 'product_name' => $product->name, 'quantity' => 120, 'unit' => 'Pcs', 'unit_price' => 15000]],
            'shipping_cost' => 50000, 'shipping_address' => 'Jl. Industri No. 1, Bekasi',
        ])->assertRedirect();
        $this->assertSame(1_850_000, $order->fresh()->total);

        // FR-10: member mengonfirmasi → Pesanan Terkonfirmasi.
        $this->actingAs($this->member)->post(route('member.orders.confirm', $order))->assertSessionHasErrors('agree');
        $this->post(route('member.orders.confirm', $order), ['agree' => '1'])->assertRedirect();
        $this->assertSame(OrderStatus::Terkonfirmasi, $order->fresh()->status);

        // Member belum bisa mengunggah bukti sebelum tagihan terbit.
        $this->from(route('member.orders.show', $order))->post(route('member.orders.payment', $order), $this->paymentPayload())->assertSessionHas('error');

        // FR-21: Marketing mencatat ketentuan pemenuhan & tagihan → Menunggu Pembayaran.
        $this->actingAs($this->marketing)->post(route('backoffice.marketing.orders.invoice', $order), [
            'payment_due_date' => now()->addDays(7)->toDateString(), 'fulfillment_terms' => 'Produksi 10 hari kerja.',
        ])->assertRedirect();
        $order->refresh();
        $this->assertSame(OrderStatus::MenungguPembayaran, $order->status);
        $this->assertSame(PaymentStatus::BelumDibayar, $order->payment_status);

        // FR-11: informasi pembayaran + unggah bukti (status pembayaran Menunggu Verifikasi).
        $this->actingAs($this->member)->get(route('member.orders.show', $order))->assertOk()
            ->assertSee(config('dml.payment.account_number'))->assertSee('Rp 1.850.000')->assertSee('Produksi 10 hari kerja.');
        $this->post(route('member.orders.payment', $order), ['payment_proof' => UploadedFile::fake()->create('x.exe', 10)] + $this->paymentPayload())
            ->assertSessionHasErrors('payment_proof');
        $this->post(route('member.orders.payment', $order), $this->paymentPayload())->assertRedirect();
        $order->refresh();
        $this->assertSame(OrderStatus::MenungguPembayaran, $order->status);
        $this->assertSame(PaymentStatus::MenungguVerifikasi, $order->payment_status);
        Storage::disk(Order::DISK)->assertExists($order->payment_proof_path);

        // Ditolak → unggah ulang → dikonfirmasi.
        $this->actingAs($this->marketing)->post(route('backoffice.marketing.orders.payment.reject', $order), ['payment_rejection_note' => 'Nominal kurang'])->assertRedirect();
        $this->assertSame(PaymentStatus::Ditolak, $order->fresh()->payment_status);
        $this->actingAs($this->member)->post(route('member.orders.payment', $order), $this->paymentPayload('application/pdf', 'bukti.pdf'))->assertRedirect();
        $this->actingAs($this->marketing)->post(route('backoffice.marketing.orders.payment.approve', $order))->assertRedirect();
        $this->assertSame(OrderStatus::PembayaranTerkonfirmasi, $order->fresh()->status);
        Notification::assertSentTo($this->gudang, OrderUpdatedNotification::class);

        // Marketing tidak bisa mengirim sebelum Gudang menandai Siap Dikirim.
        $this->from(route('backoffice.marketing.orders.show', $order))->post(route('backoffice.marketing.orders.ship', $order), $this->shipPayload())->assertSessionHas('error');

        // FR-29/FR-30: Gudang → Dalam Produksi → Siap Dikirim (+ notifikasi Marketing).
        $this->actingAs($this->gudang)->get(route('backoffice.gudang.readiness.index'))->assertOk()->assertSee($order->order_number);
        $this->post(route('backoffice.gudang.readiness.start', $order))->assertRedirect();
        $this->assertSame(OrderStatus::DalamProduksi, $order->fresh()->status);
        $this->post(route('backoffice.gudang.readiness.ready', $order))->assertRedirect();
        $this->assertSame(OrderStatus::SiapDikirim, $order->fresh()->status);
        Notification::assertSentTo($this->marketing, OrderUpdatedNotification::class, fn ($n) => $n->title === 'Barang siap dikirim');

        // FR-23: pengiriman (tanggal, armada, surat jalan) → POD → Selesai.
        $this->actingAs($this->marketing)->post(route('backoffice.marketing.orders.ship', $order), $this->shipPayload())->assertRedirect();
        $this->assertSame(OrderStatus::DalamPengiriman, $order->fresh()->status);
        $this->post(route('backoffice.marketing.orders.deliver', $order), [
            'pod_receiver_name' => 'Pak Joko', 'delivered_at' => now()->subMinute()->format('Y-m-d H:i'),
            'pod_photo' => UploadedFile::fake()->create('pod.png', 120, 'image/png'),
        ])->assertRedirect();
        $this->assertSame(OrderStatus::Diterima, $order->fresh()->status);
        $this->post(route('backoffice.marketing.orders.complete', $order))->assertRedirect();

        $order->refresh();
        $this->assertSame(OrderStatus::Selesai, $order->status);
        $this->assertSame(
            [OrderStatus::MenungguKonfirmasi, OrderStatus::Terkonfirmasi, OrderStatus::MenungguPembayaran, OrderStatus::PembayaranTerkonfirmasi,
                OrderStatus::DalamProduksi, OrderStatus::SiapDikirim, OrderStatus::DalamPengiriman, OrderStatus::Diterima, OrderStatus::Selesai],
            $order->histories->pluck('status')->unique()->values()->all(),
        );
        $this->assertNull($order->histories->first()->from_status);
        $this->assertSame(OrderStatus::Diterima, $order->histories->last()->from_status);

        // FR-32: riwayat status inquiry tercatat lengkap.
        $this->assertSame(
            [InquiryStatus::Baru, InquiryStatus::MenungguVerifikasi, InquiryStatus::Tersedia, InquiryStatus::Dikonversi],
            $inquiry->statusHistories()->get()->pluck('to_status')->all(),
        );

        // UC-11 & UC-12 di sisi member.
        $this->actingAs($this->member)->get(route('member.orders.show', $order))->assertSee('Pak Joko');
        $this->get(route('member.orders.history'))->assertSee($order->order_number);
    }

    public function test_conversion_requires_indent_when_material_not_available(): void
    {
        $inquiry = Inquiry::where('inquiry_number', 'LOI-DEMO-M02')->firstOrFail();
        $this->assertTrue($inquiry->requiresIndent());
        $payload = [
            'member_id' => $this->member->id,
            'items' => [['product_name' => 'Produk', 'quantity' => 10, 'unit' => 'Pcs', 'unit_price' => 1000]],
            'shipping_address' => 'Bekasi',
        ];

        $this->actingAs($this->marketing)->from(route('backoffice.marketing.orders.create', $inquiry))
            ->post(route('backoffice.marketing.orders.store', $inquiry), $payload)->assertSessionHas('error');
        $this->post(route('backoffice.marketing.orders.store', $inquiry), $payload + ['is_indent' => '1', 'indent_estimate' => '3 minggu'])->assertRedirect();

        $this->assertTrue($inquiry->order()->firstOrFail()->is_indent);
    }

    public function test_marketing_can_cancel_before_production_and_member_cannot(): void
    {
        $order = $this->member->orders()->where('status', OrderStatus::MenungguKonfirmasi->value)->firstOrFail();

        $this->actingAs($this->member)->post('/member/pesanan/'.$order->order_number.'/batalkan', ['cancel_reason' => 'x'])->assertNotFound();

        $this->actingAs($this->marketing)->post(route('backoffice.marketing.orders.cancel', $order), ['cancel_reason' => 'Customer membatalkan'])->assertRedirect();
        $this->assertSame(OrderStatus::Dibatalkan, $order->fresh()->status);

        $inProduction = Order::where('status', OrderStatus::DalamProduksi->value)->firstOrFail();
        $this->from(route('backoffice.marketing.orders.show', $inProduction))
            ->post(route('backoffice.marketing.orders.cancel', $inProduction), ['cancel_reason' => 'x'])->assertSessionHas('error');
    }

    public function test_member_notifications_page(): void
    {
        $order = $this->member->orders()->firstOrFail();
        $this->member->notify(new OrderUpdatedNotification($order, 'Uji notifikasi', 'Pesan uji', UserRole::Member));

        $this->actingAs($this->member)->get(route('member.notifications'))->assertOk()->assertSee('Uji notifikasi');
        $id = $this->member->unreadNotifications()->firstOrFail()->id;
        $this->post(route('member.notifications.read', $id))->assertRedirect(route('member.orders.show', $order));
        $this->assertSame(0, $this->member->unreadNotifications()->count());
    }

    public function test_gudang_cannot_manage_marketing_orders(): void
    {
        $order = Order::firstOrFail();

        $this->actingAs($this->gudang)->get(route('backoffice.marketing.orders.index'))->assertForbidden();
        $this->actingAs($this->gudang)->post(route('backoffice.marketing.orders.payment.approve', $order))->assertForbidden();
    }

    private function paymentPayload(string $mime = 'image/jpeg', string $name = 'bukti.jpg'): array
    {
        return [
            'payment_proof' => UploadedFile::fake()->create($name, 120, $mime),
            'payment_sender_name' => 'PT Sepatu',
            'payment_transfer_date' => now()->toDateString(),
        ];
    }

    private function shipPayload(): array
    {
        return ['courier' => 'Armada DML', 'tracking_number' => 'SJ/001', 'shipped_at' => now()->subMinute()->format('Y-m-d H:i')];
    }
}
