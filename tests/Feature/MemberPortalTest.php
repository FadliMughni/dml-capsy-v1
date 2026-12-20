<?php

namespace Tests\Feature;

use App\Enums\InquiryStatus;
use App\Enums\OrderStatus;
use App\Enums\UserRole;
use App\Models\Inquiry;
use App\Models\Order;
use App\Models\User;
use App\Notifications\OrderUpdatedNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Member Portal: skenario UC-07 s/d UC-12 beserta sisi Marketing. */
class MemberPortalTest extends TestCase
{
    use RefreshDatabase;

    private User $member;

    private User $marketing;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        Storage::fake(Order::DISK);

        $this->member = User::where('email', 'member@dml.test')->firstOrFail();
        $this->marketing = User::where('email', 'marketing@dml.test')->firstOrFail();
    }

    // ---------------- UC-07 Registrasi & Login ----------------

    public function test_guest_can_register_as_member_and_is_logged_in(): void
    {
        $this->get(route('member.register'))->assertOk()->assertSee('Daftar Akun Member');

        $this->post(route('member.register.store'), [
            'name' => 'Rudi Hartono',
            'company' => 'PT Armada Logistik',
            'phone' => '081233344455',
            'email' => 'Rudi@Armada.co.id',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
            'agree' => '1',
        ])->assertRedirect(route('member.orders.index'));

        $user = User::where('email', 'rudi@armada.co.id')->firstOrFail();
        $this->assertTrue($user->isMember());
        $this->assertFalse($user->canAccessBackoffice());
        $this->assertSame('PT Armada Logistik', $user->company);
        $this->assertAuthenticatedAs($user);
    }

    public function test_registration_validates_duplicate_email_and_weak_password(): void
    {
        $this->post(route('member.register.store'), [
            'name' => 'X', 'phone' => '12', 'email' => 'member@dml.test',
            'password' => 'short', 'password_confirmation' => 'beda',
        ])->assertSessionHasErrors(['email', 'phone', 'password', 'agree']);

        $this->assertGuest();
    }

    public function test_member_can_login_and_staff_is_rejected_on_member_login(): void
    {
        $this->get(route('member.portal'))->assertOk()->assertSee('Masuk Member');

        $this->post(route('member.login'), ['email' => 'member@dml.test', 'password' => 'password'])
            ->assertRedirect(route('member.orders.index'));
        $this->assertAuthenticatedAs($this->member);

        $this->post(route('member.logout'))->assertRedirect(route('member.portal'));
        $this->assertGuest();

        $this->post(route('member.login'), ['email' => 'marketing@dml.test', 'password' => 'password'])
            ->assertRedirect(route('member.portal'))
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_guests_are_sent_to_member_login_and_members_cannot_open_backoffice(): void
    {
        $this->get(route('member.orders.index'))->assertRedirect(route('member.portal'));

        $this->actingAs($this->member)->get(route('backoffice.marketing.dashboard'))->assertForbidden();
        $this->actingAs($this->member)->get(route('member.portal'))->assertRedirect(route('member.orders.index'));
    }

    // ---------------- UC-10 & UC-12 Memantau & Riwayat ----------------

    public function test_member_sees_active_orders_and_history_separately(): void
    {
        $active = $this->member->orders()->active()->pluck('order_number');
        $closed = $this->member->orders()->closed()->pluck('order_number');
        $this->assertCount(5, $active);
        $this->assertCount(3, $closed);

        $index = $this->actingAs($this->member)->get(route('member.orders.index'))->assertOk()
            ->assertSee('menunggu tindakan Anda')
            ->assertSee('LOI-DEMO-M02'); // LOI yang belum menjadi pesanan
        foreach ($active as $number) {
            $index->assertSee($number);
        }
        foreach ($closed as $number) {
            $index->assertDontSee($number);
        }

        $history = $this->get(route('member.orders.history'))->assertOk();
        foreach ($closed as $number) {
            $history->assertSee($number);
        }

        $this->get(route('member.orders.history', ['status' => OrderStatus::Dibatalkan->value]))
            ->assertOk()->assertSee('Dibatalkan')->assertSee('1 pesanan');
    }

    public function test_order_detail_shows_timeline_and_member_cannot_open_other_members_order(): void
    {
        $order = $this->member->orders()->where('status', OrderStatus::Dikirim->value)->firstOrFail();

        $this->actingAs($this->member)->get(route('member.orders.show', $order))->assertOk()
            ->assertSee('Linimasa Pesanan')
            ->assertSee('Pembayaran terverifikasi')
            ->assertSee($order->tracking_number);

        $other = User::factory()->create();
        $other->assignRole(UserRole::Member);
        $this->actingAs($other)->get(route('member.orders.show', $order))->assertNotFound();
        $this->actingAs($other)->get(route('member.orders.file', [$order, 'bukti-bayar']))->assertNotFound();
    }

    // ---------------- UC-11 Proof of Delivery ----------------

    public function test_member_can_view_proof_of_delivery_of_completed_order(): void
    {
        $order = $this->member->orders()->where('status', OrderStatus::Selesai->value)->firstOrFail();

        $this->actingAs($this->member)->get(route('member.orders.show', $order))->assertOk()
            ->assertSee('Proof of Delivery')
            ->assertSee($order->pod_receiver_name)
            ->assertSee(route('member.orders.file', [$order, 'bukti-terima']), false);

        $this->get(route('member.orders.file', [$order, 'bukti-terima']))
            ->assertOk()->assertHeader('Content-Type', 'image/svg+xml');
    }

    // ---------------- Alur lengkap: Marketing → UC-08 → UC-09 → kirim → POD ----------------

    public function test_full_order_flow_from_loi_to_proof_of_delivery(): void
    {
        Notification::fake();

        // Member mengirim LOI saat login → tertaut ke akunnya.
        $product = \App\Models\Product::active()->firstOrFail();
        $this->actingAs($this->member)->postJson(route('order-list.store'), [
            'items' => [['product_id' => $product->id, 'quantity' => 100, 'unit' => 'Pcs']],
        ])->assertCreated();
        $inquiry = Inquiry::latest('id')->firstOrFail();
        $this->assertSame($this->member->id, $inquiry->user_id);
        $this->assertSame($this->member->name, $inquiry->name);

        // Belum dicek Gudang → belum boleh dibuat pesanan.
        $this->actingAs($this->marketing)->get(route('backoffice.marketing.orders.create', $inquiry))
            ->assertRedirect(route('backoffice.marketing.inquiries.show', $inquiry));

        $inquiry->forceFill(['status' => InquiryStatus::Tersedia])->save();

        $this->get(route('backoffice.marketing.orders.create', $inquiry))->assertOk()->assertSee($this->member->email);

        $this->post(route('backoffice.marketing.orders.store', $inquiry), [
            'member_id' => $this->member->id,
            'items' => [['product_id' => $product->id, 'product_name' => $product->name, 'quantity' => 100, 'unit' => 'Pcs', 'unit_price' => 15000]],
            'shipping_cost' => 50000,
            'shipping_address' => 'Jl. Industri No. 1, Bekasi',
            'payment_due_date' => now()->addDays(7)->toDateString(),
        ])->assertRedirect();

        $order = Order::where('inquiry_id', $inquiry->id)->firstOrFail();
        $this->assertSame(OrderStatus::MenungguKonfirmasi, $order->status);
        $this->assertSame(1_550_000, $order->total);

        // UC-08: member mengonfirmasi (wajib centang persetujuan).
        $this->actingAs($this->member);
        $this->post(route('member.orders.confirm', $order))->assertSessionHasErrors('agree');
        $this->post(route('member.orders.confirm', $order), ['agree' => '1'])->assertRedirect();
        $this->assertSame(OrderStatus::MenungguPembayaran, $order->fresh()->status);
        Notification::assertSentTo($this->marketing, OrderUpdatedNotification::class);

        // UC-09: informasi pembayaran tampil, lalu unggah bukti.
        $this->get(route('member.orders.show', $order))->assertOk()
            ->assertSee(config('dml.payment.account_number'))
            ->assertSee('Rp 1.550.000');

        $this->post(route('member.orders.payment', $order), [
            'payment_proof' => UploadedFile::fake()->create('bukti.exe', 10),
            'payment_sender_name' => 'PT Sepatu',
            'payment_transfer_date' => now()->toDateString(),
        ])->assertSessionHasErrors('payment_proof');

        $this->post(route('member.orders.payment', $order), [
            'payment_proof' => UploadedFile::fake()->create('bukti.jpg', 120, 'image/jpeg'),
            'payment_sender_name' => 'PT Sepatu',
            'payment_transfer_date' => now()->toDateString(),
        ])->assertRedirect();
        $order->refresh();
        $this->assertSame(OrderStatus::VerifikasiPembayaran, $order->status);
        Storage::disk(Order::DISK)->assertExists($order->payment_proof_path);

        // Konfirmasi ulang tidak boleh (status sudah berubah).
        $this->from(route('member.orders.show', $order))->post(route('member.orders.confirm', $order), ['agree' => '1'])
            ->assertSessionHas('error');
        $this->assertSame(OrderStatus::VerifikasiPembayaran, $order->fresh()->status);

        // Marketing menolak bukti → member unggah ulang → Marketing menyetujui.
        $this->actingAs($this->marketing);
        $this->post(route('backoffice.marketing.orders.payment.reject', $order), ['payment_rejection_note' => 'Nominal kurang'])->assertRedirect();
        $this->assertSame(OrderStatus::MenungguPembayaran, $order->fresh()->status);

        $this->actingAs($this->member)->get(route('member.orders.show', $order))->assertSee('Nominal kurang');
        $this->post(route('member.orders.payment', $order), [
            'payment_proof' => UploadedFile::fake()->create('bukti.pdf', 50, 'application/pdf'),
            'payment_sender_name' => 'PT Sepatu',
            'payment_transfer_date' => now()->toDateString(),
        ])->assertRedirect();

        $this->actingAs($this->marketing);
        $this->get(route('backoffice.marketing.orders.show', $order))->assertOk()->assertSee('Pembayaran Valid');
        $this->post(route('backoffice.marketing.orders.payment.approve', $order))->assertRedirect();
        $this->assertSame(OrderStatus::Diproses, $order->fresh()->status);

        $this->post(route('backoffice.marketing.orders.ship', $order), [
            'courier' => 'JNE Trucking', 'tracking_number' => 'JT123', 'shipped_at' => now()->subMinute()->format('Y-m-d H:i'),
        ])->assertRedirect();
        $this->assertSame(OrderStatus::Dikirim, $order->fresh()->status);

        $this->post(route('backoffice.marketing.orders.deliver', $order), [
            'pod_receiver_name' => 'Pak Joko',
            'delivered_at' => now()->subMinute()->format('Y-m-d H:i'),
            'pod_photo' => UploadedFile::fake()->create('pod.png', 120, 'image/png'),
        ])->assertRedirect();

        $order->refresh();
        $this->assertSame(OrderStatus::Selesai, $order->status);
        $this->assertSame(
            [OrderStatus::MenungguKonfirmasi, OrderStatus::MenungguPembayaran, OrderStatus::VerifikasiPembayaran, OrderStatus::MenungguPembayaran,
                OrderStatus::VerifikasiPembayaran, OrderStatus::Diproses, OrderStatus::Dikirim, OrderStatus::Selesai],
            $order->histories->pluck('status')->all(),
        );

        // UC-11 & UC-12: POD terlihat dan pesanan pindah ke riwayat.
        $this->actingAs($this->member)->get(route('member.orders.show', $order))->assertSee('Pak Joko');
        $this->get(route('member.orders.file', [$order, 'bukti-terima']))->assertOk();
        $this->get(route('member.orders.history'))->assertSee($order->order_number);
    }

    public function test_member_can_reject_offer_with_reason(): void
    {
        $order = $this->member->orders()->where('status', OrderStatus::MenungguKonfirmasi->value)->firstOrFail();

        $this->actingAs($this->member)->post(route('member.orders.cancel', $order), [])->assertSessionHasErrors('cancel_reason');
        $this->post(route('member.orders.cancel', $order), ['cancel_reason' => 'Harga terlalu tinggi'])->assertRedirect();

        $order->refresh();
        $this->assertSame(OrderStatus::Dibatalkan, $order->status);
        $this->assertSame('Harga terlalu tinggi', $order->cancel_reason);
    }

    public function test_gudang_cannot_manage_orders(): void
    {
        $gudang = User::where('email', 'gudang@dml.test')->firstOrFail();
        $order = Order::firstOrFail();

        $this->actingAs($gudang)->get(route('backoffice.marketing.orders.index'))->assertForbidden();
        $this->actingAs($gudang)->post(route('backoffice.marketing.orders.payment.approve', $order))->assertForbidden();
    }
}
