<?php

namespace Tests\Feature;

use App\Enums\Currency;
use App\Enums\OrderStatus;
use App\Enums\ShipmentMode;
use App\Enums\ShipmentStage;
use App\Models\Inquiry;
use App\Models\Order;
use App\Models\User;
use App\Notifications\OrderUpdatedNotification;
use App\Support\Countries;
use App\Support\WhatsAppNumber;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** Pengiriman luar negeri: nomor internasional, alamat yang dicek member, serta pelacakan kapal & pesawat. */
class ExportShippingTest extends TestCase
{
    use RefreshDatabase;

    private const ADDRESS = ['shipping_address' => 'Beispielweg 7', 'destination_country' => 'DE', 'destination_city' => 'Bremen', 'destination_postal_code' => '28195'];

    private User $buyer;

    private User $marketing;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        Notification::fake();
        $this->buyer = User::where('email', 'buyer@dml.test')->firstOrFail();
        $this->marketing = User::where('email', 'marketing@dml.test')->firstOrFail();
    }

    #[DataProvider('phones')]
    public function test_whatsapp_number_from_any_country(string $phone, ?string $normalized): void
    {
        $response = $this->post(route('member.register.store'), [
            'name' => 'Buyer Baru', 'phone' => $phone, 'email' => 'baru@example.test',
            'password' => 'rahasia123', 'password_confirmation' => 'rahasia123', 'agree' => '1',
        ]);

        if ($normalized === null) {
            $response->assertSessionHasErrors('phone');

            return;
        }
        $response->assertSessionHasNoErrors();
        $this->assertSame($normalized, WhatsAppNumber::normalize(User::where('email', 'baru@example.test')->firstOrFail()->phone));
    }

    public static function phones(): array
    {
        return [
            'Indonesia lokal' => ['0812-3456-7890', '6281234567890'],
            'Indonesia +62' => ['+62 812 3456 7890', '6281234567890'],
            'Indonesia +62 0' => ['+62 0812 3456 7890', '6281234567890'],
            'Jerman' => ['+49 151 23456789', '4915123456789'],
            'Jepang (berawalan 8)' => ['+81 90-1234-5678', '819012345678'],
            'Tiongkok (berawalan 8)' => ['+86 138 0013 8000', '8613800138000'],
            'Inggris dengan (0)' => ['+44 (0)7911 123456', '447911123456'],
            'Awalan 00' => ['0031 6 12345678', '31612345678'],
            'Terlalu pendek' => ['+49 12', null],
            'Tanpa kode negara' => ['151 23456789', null],
            'Bukan nomor' => ['+49 abc 12345678', null],
        ];
    }

    public function test_export_member_fills_address_and_confirms_directly_under_fob(): void
    {
        $order = $this->buyer->orders()->where('status', OrderStatus::MenungguKonfirmasi->value)->firstOrFail();
        $show = route('member.orders.show', $order);
        $confirm = fn () => $this->actingAs($this->buyer)->from($show)->post(route('member.orders.confirm', $order), ['agree' => '1']);
        $save = fn (array $data) => $this->actingAs($this->buyer)->from($show)->put(route('member.orders.address', $order), $data);

        // Alamat kosong: belum bisa dikonfirmasi.
        $this->actingAs($this->buyer)->get($show)->assertOk()->assertSee('Alamat belum lengkap')->assertDontSee('name="agree"', false);
        $this->get(route('member.orders.index'))->assertSee('Isi Alamat');
        $confirm()->assertSessionHas('error');
        $save(['shipping_address' => 'X', 'destination_country' => 'ID', 'destination_city' => ''])->assertSessionHasErrors(['destination_country', 'destination_city']);

        // Diisi member → Marketing diberi tahu; ongkir ditanggung pembeli (FOB) sehingga tidak perlu dicek.
        $save(self::ADDRESS)->assertSessionHasNoErrors();
        $order->refresh();
        $this->assertSame("Beispielweg 7\n28195 Bremen\nJerman", $order->fullAddress());
        $this->assertFalse($order->address_needs_review);
        Notification::assertSentTo($this->marketing, OrderUpdatedNotification::class, fn ($n) => $n->title === 'Alamat pengiriman diubah member');
        $this->get($show)->assertSee('FOB '.config('dml.export.seaport'))->assertSee('Ditanggung pembeli')->assertSee('name="agree"', false);

        // Alamat yang sama ditolak; setelah dikonfirmasi alamat terkunci.
        $save(self::ADDRESS)->assertSessionHasErrors('shipping_address');
        $confirm()->assertSessionHas('success');
        $this->assertSame(OrderStatus::Terkonfirmasi, $order->fresh()->status);
        $save(['destination_city' => 'Berlin'] + self::ADDRESS)->assertSessionHas('error');
        $this->assertSame('Bremen', $order->fresh()->destination_city);
    }

    public function test_old_domestic_address_change_is_checked_by_marketing_before_confirmation(): void
    {
        $member = User::where('email', 'member@dml.test')->firstOrFail();
        $order = $member->orders()->where('status', OrderStatus::MenungguKonfirmasi->value)->firstOrFail();
        $order->forceFill(['shipment_mode' => ShipmentMode::Domestik, 'currency' => Currency::Rupiah, 'trade_term' => null])->save();
        $show = route('member.orders.show', $order);
        $confirm = fn () => $this->actingAs($member)->from($show)->post(route('member.orders.confirm', $order), ['agree' => '1']);

        $this->actingAs($member)->put(route('member.orders.address', $order), ['shipping_address' => 'Jl. Baru No. 5, Surabaya'])->assertSessionHasNoErrors();
        $this->assertTrue($order->fresh()->address_needs_review);
        $confirm()->assertSessionHas('error');
        $this->assertSame(OrderStatus::MenungguKonfirmasi, $order->fresh()->status);

        $this->actingAs($this->marketing)->get(route('backoffice.marketing.orders.index'))->assertSee('cek ongkir');
        $this->get(route('backoffice.marketing.orders.show', $order))->assertSee('Ongkir Sudah Sesuai')->assertSee('Surabaya');
        $this->post(route('backoffice.marketing.orders.address.approve', $order))->assertSessionHas('success');
        Notification::assertSentTo($member, OrderUpdatedNotification::class, fn ($n) => $n->title === 'Alamat pengiriman sudah dicek');
        $this->from($show)->post(route('backoffice.marketing.orders.address.approve', $order))->assertSessionHas('error');

        $confirm()->assertSessionHas('success');
        $this->assertSame(OrderStatus::Terkonfirmasi, $order->fresh()->status);
    }

    public function test_air_shipment_uses_fca_and_domestic_has_no_trade_term(): void
    {
        $air = $this->buyer->orders()->where('shipment_mode', ShipmentMode::Udara->value)->firstOrFail();

        $this->assertSame('FCA '.config('dml.export.airport'), $air->trade_term);
        $this->assertSame(0, $air->shipping_cost);
        $this->actingAs($this->buyer)->get(route('member.orders.show', $air))->assertSee($air->trade_term)->assertSee('Ongkos kirim udara')->assertDontSee('FOB');
        $this->assertNull(ShipmentMode::Domestik->tradeTerm());
    }

    public function test_address_of_other_members_and_marketing_action_are_protected(): void
    {
        $order = $this->buyer->orders()->where('status', OrderStatus::MenungguKonfirmasi->value)->firstOrFail();
        $member = User::where('email', 'member@dml.test')->firstOrFail();

        $this->actingAs($member)->put(route('member.orders.address', $order), self::ADDRESS)->assertNotFound();
        $order->update(self::ADDRESS + ['address_needs_review' => true]);
        $this->actingAs($this->buyer)->post(route('backoffice.marketing.orders.address.approve', $order));
        $this->assertTrue($order->fresh()->address_needs_review);
    }

    public function test_marketing_sets_the_route_when_creating_and_editing_an_order(): void
    {
        $inquiry = Inquiry::where('inquiry_number', 'LOI-DEMO-M01')->firstOrFail();
        $store = route('backoffice.marketing.orders.store', $inquiry);
        $data = [
            'member_id' => $this->buyer->id, 'shipping_cost' => 5_000_000, 'shipment_mode' => ShipmentMode::Laut->value,
            'items' => [['product_name' => 'Outsole', 'quantity' => 10, 'unit' => 'Pcs', 'unit_price' => 1000]],
        ];

        $this->actingAs($this->marketing)->get(route('backoffice.marketing.orders.create', $inquiry))->assertOk()->assertSee('Kapal laut')->assertSee('Pesawat')->assertDontSee('Dalam negeri')->assertSee('Belanda');
        $this->post($store, $data)->assertSessionHasErrors('destination_country');
        foreach (['Roket', ShipmentMode::Domestik->value, ''] as $invalid) {
            $this->post($store, ['shipment_mode' => $invalid] + $data)->assertSessionHasErrors(['shipment_mode' => 'Pilih jalur kirim: kapal laut atau pesawat.']);
        }
        $this->post($store, $data + ['destination_country' => 'NL'])->assertSessionHasNoErrors();

        $order = $inquiry->order()->firstOrFail();
        $this->assertSame(ShipmentMode::Laut, $order->shipment_mode);
        $this->assertFalse($order->hasCompleteAddress());

        // Dari formulir Marketing: ongkir sudah ditetapkan, jadi tidak perlu dicek ulang.
        $order->update(['address_needs_review' => true]);
        $this->get(route('backoffice.marketing.orders.edit', $order))->assertOk();
        $this->put(route('backoffice.marketing.orders.update', $order), ['shipment_mode' => ShipmentMode::Udara->value, 'shipping_address' => 'Contoh Road 1', 'destination_country' => 'NL', 'destination_city' => 'Rotterdam'] + $data)->assertSessionHasNoErrors();
        $order->refresh();
        $this->assertSame([ShipmentMode::Udara, 'FCA '.config('dml.export.airport')], [$order->shipment_mode, $order->trade_term]);
        $this->assertTrue($order->canConfirm());
    }

    public function test_sea_shipment_is_tracked_by_ship_and_air_shipment_by_plane(): void
    {
        $sea = $this->buyer->orders()->where('shipment_mode', ShipmentMode::Laut->value)->where('status', OrderStatus::DalamPengiriman->value)->firstOrFail();
        $air = $this->buyer->orders()->where('shipment_mode', ShipmentMode::Udara->value)->firstOrFail();

        $this->actingAs($this->buyer)->get(route('member.orders.show', $sea))->assertOk()
            ->assertSee('data-vehicle="ship"', false)->assertSee('data-position="41.67"', false)->assertSee('data-from="33.33"', false)
            ->assertSee('Bill of Lading')->assertSee('DEMO 123456-7')->assertSee('Perkiraan tiba di tujuan')->assertSee('Jerman')->assertDontSee('surat jalan');
        $this->get(route('member.orders.show', $air))->assertOk()->assertSee('data-vehicle="plane"', false)->assertSee('Air Waybill');

        // Tahap mengikuti jalur: tahap dalam negeri ditolak, tahap laut diterima dan perkiraan tiba ikut diperbarui.
        $record = fn (ShipmentStage $stage) => $this->actingAs($this->marketing)->post(route('backoffice.marketing.orders.shipment.store', $sea), [
            'stage' => $stage->value, 'location' => 'Hamburg', 'happened_at' => now()->format('Y-m-d\TH:i'), 'estimated_arrival' => now()->addDays(3)->toDateString(),
        ]);
        $record(ShipmentStage::Perjalanan)->assertSessionHasErrors('stage');
        $record(ShipmentStage::DiUdara)->assertSessionHasErrors('stage');
        $record(ShipmentStage::Diantar)->assertSessionHasNoErrors();
        $this->assertSame(now()->addDays(3)->toDateString(), $sea->fresh()->estimated_arrival->toDateString());
        $this->actingAs($this->buyer)->get(route('member.orders.show', $sea))->assertSee('data-vehicle="truck"', false)->assertSee('data-from="66.67"', false);
    }

    public function test_marketing_records_export_documents(): void
    {
        $order = Order::where('status', OrderStatus::SiapDikirim->value)->firstOrFail();
        $order->update(['shipment_mode' => ShipmentMode::Laut] + self::ADDRESS);
        $ship = route('backoffice.marketing.orders.ship', $order);
        $data = ['courier' => 'Pelayaran X', 'tracking_number' => 'BL-1', 'shipped_at' => now()->format('Y-m-d\TH:i'), 'container_number' => 'ABCD 123', 'estimated_arrival' => now()->addMonth()->toDateString()];

        $this->actingAs($this->marketing)->get(route('backoffice.marketing.orders.show', $order))->assertOk()->assertSee('No. kontainer')->assertSee('Bill of Lading');
        $this->post($ship, ['estimated_arrival' => now()->subWeek()->toDateString()] + $data)->assertSessionHasErrors('estimated_arrival');
        $this->post($ship, $data)->assertSessionHasNoErrors();

        $order->refresh();
        $this->assertSame(OrderStatus::DalamPengiriman, $order->status);
        $this->assertSame('ABCD 123', $order->container_number);
        $this->assertStringContainsString('B/L BL-1', $order->histories->last()->note);
    }

    public function test_all_demo_orders_are_shipped_abroad_in_usd(): void
    {
        $this->assertGreaterThan(10, Order::count());
        foreach (Order::all() as $order) {
            $this->assertTrue($order->shipment_mode->isExport(), $order->order_number);
            $this->assertSame(Currency::Dolar, $order->currency);
            $this->assertContains($order->destination_country, Countries::codes());
            $this->assertLessThanOrEqual(now(), $order->updated_at, $order->order_number);
            foreach ($order->shipmentUpdates as $update) {
                $this->assertTrue($update->happened_at <= ($order->delivered_at ?? now()), $order->order_number);
            }
        }
    }

    public function test_country_list_is_consistent(): void
    {
        $codes = Countries::codes();
        $this->assertSame($codes, array_unique($codes));
        $this->assertNotContains('ID', $codes, 'Semua pengiriman ke luar negeri.');
        $this->assertSame('Belanda', Countries::name('NL'));
    }
}
