<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\ShipmentStage;
use App\Models\Order;
use App\Models\User;
use App\Notifications\OrderUpdatedNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/** Pelacakan pengiriman: Marketing mencatat posisi barang, member melihatnya di Member Portal. */
class ShipmentTrackingTest extends TestCase
{
    use RefreshDatabase;

    private User $member;

    private User $marketing;

    private Order $order;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        Notification::fake();

        $this->member = User::where('email', 'member@dml.test')->firstOrFail();
        $this->marketing = User::where('email', 'marketing@dml.test')->firstOrFail();
        $this->order = $this->member->orders()->where('status', OrderStatus::DalamPengiriman->value)->firstOrFail();
    }

    public function test_position_recorded_by_marketing_moves_the_vehicle_for_the_member(): void
    {
        $this->order->shipmentUpdates()->delete();
        $show = route('member.orders.show', $this->order);

        // Baru dikirim: kendaraan di titik pertama.
        $this->actingAs($this->member)->get($show)->assertOk()->assertSee('Pelacakan Pengiriman')
            ->assertSee('data-position="8.33"', false)->assertSee('data-moving="1"', false)->assertSee('Gudang DML');

        $this->record(ShipmentStage::PelabuhanTujuan->value, 'Cat Lai Port')->assertSessionHasNoErrors()->assertSessionHas('success');
        Notification::assertSentTo($this->member, OrderUpdatedNotification::class, fn ($n) => $n->title === 'Posisi pengiriman diperbarui');
        $this->assertSame(OrderStatus::DalamPengiriman, $this->order->fresh()->status, 'Status pesanan (Tabel 2) tidak berubah.');

        $this->actingAs($this->member)->get($show)->assertSee('data-position="58.33"', false)->assertSee('Cat Lai Port');
        $this->get(route('member.orders.index'))->assertSee('Lacak Pengiriman')->assertSee('Pelabuhan Tujuan & Bea Cukai: Cat Lai Port');

        // Salah catat → dihapus, kendaraan kembali.
        $update = $this->order->shipmentUpdates()->firstOrFail();
        $this->actingAs($this->marketing)->delete(route('backoffice.marketing.orders.shipment.destroy', [$this->order, $update->id]))->assertSessionHas('success');
        $this->actingAs($this->member)->get($show)->assertSee('data-position="8.33"', false)->assertDontSee('Cat Lai Port</strong>', false);
    }

    public function test_animation_follows_the_order_from_warehouse_to_completion(): void
    {
        $show = route('member.orders.show', $this->order);
        $scene = fn (OrderStatus $status, array $data = []) => tap($this->order)->forceFill(['status' => $status] + $data)->save();
        $this->actingAs($this->member);

        // Di gudang: produksi, lalu pemuatan. Pelacakan belum ada karena belum dikirim.
        $shipped = $this->order->shipped_at;
        $scene(OrderStatus::DalamProduksi, ['shipped_at' => null]);
        $this->get($show)->assertSee('data-warehouse-scene="production"', false)->assertDontSee('data-shipment-tracker', false);
        $scene(OrderStatus::SiapDikirim);
        $this->get($show)->assertSee('data-warehouse-scene="loading"', false)->assertDontSee('data-order-complete', false);

        // Baru berangkat: belum ada perjalanan yang bisa diputar ulang.
        $this->order->shipmentUpdates()->delete();
        $scene(OrderStatus::DalamPengiriman, ['shipped_at' => $shipped]);
        $this->get($show)->assertDontSee('data-warehouse-scene', false)->assertDontSee('data-replay-toggle', false)->assertDontSee('data-arrival', false);

        // Titik yang tidak dicatat (pelabuhan asal, laut) tetap dilewati, tanpa lokasi karangan.
        $this->record(ShipmentStage::PelabuhanTujuan->value, 'Cat Lai Port')->assertSessionHasNoErrors();
        $this->actingAs($this->member);
        $this->assertSame(['Berangkat — Gudang DML, Curug, Tangerang', 'Di Pelabuhan Asal', 'Di Laut', 'Pelabuhan Tujuan & Bea Cukai — Cat Lai Port'], array_column($this->replay($show), 'title'));

        // Baru diterima: barang diturunkan di tujuan. Setelah selesai, hanya hasil akhirnya yang tampak.
        $scene(OrderStatus::Diterima, ['delivered_at' => now(), 'pod_receiver_name' => 'Andi']);
        $this->get($show)->assertSee('Barang sudah sampai')->assertSee('data-arrival', false)->assertDontSee('is-done', false)->assertDontSee('data-order-complete', false);
        $scene(OrderStatus::Selesai, ['completed_at' => now()]);
        $this->get($show)->assertSee('data-order-complete', false)->assertSee('shipment-arrival is-done', false)->assertSee('Putar ulang perjalanan');
        $this->assertSame('Diterima — Diterima oleh Andi', collect($this->replay($show))->last()['title']);
    }

    public function test_replay_switches_vehicles_on_the_export_route(): void
    {
        $buyer = User::where('email', 'buyer@dml.test')->firstOrFail();
        $order = $buyer->orders()->where('shipment_mode', 'Ekspor Laut')->where('status', OrderStatus::DalamPengiriman->value)->firstOrFail();
        $show = route('member.orders.show', $order);

        $page = $this->actingAs($buyer)->get($show)->assertSee('data-vehicle-template="truck"', false)->assertSee('data-vehicle-template="ship"', false);
        $page->assertDontSee('data-vehicle-template="plane"', false);
        $this->assertSame(['truck', 'truck', 'ship'], array_column($this->replay($show), 'vehicle'));

        // Tiba di luar negeri: truk setempat mengantar, lalu barang diturunkan di titik terakhir.
        $order->forceFill(['status' => OrderStatus::Diterima, 'delivered_at' => now(), 'pod_receiver_name' => 'Anna'])->save();
        $this->get($show)->assertSee('data-arrival', false)->assertSee('--x: 91.67%', false)->assertSee('data-vehicle="truck"', false);
        $this->assertSame(['truck', 'truck', 'ship', 'ship', 'truck', 'truck'], array_column($this->replay($show), 'vehicle'));
    }

    /** @return list<array<string, mixed>> */
    private function replay(string $url): array
    {
        preg_match('/data-replay="([^"]*)"/', $this->get($url)->assertOk()->getContent(), $match);

        return json_decode(html_entity_decode($match[1], ENT_QUOTES), true, flags: JSON_THROW_ON_ERROR);
    }

    public function test_position_is_validated_and_only_recorded_while_in_transit(): void
    {
        $count = $this->order->shipmentUpdates()->count();

        $this->record('Berangkat', 'Gudang')->assertSessionHasErrors('stage');
        $this->record('Ngawur', 'Gudang')->assertSessionHasErrors('stage');
        $this->record(ShipmentStage::Diantar->value, '')->assertSessionHasErrors('location');
        $this->record(ShipmentStage::Diantar->value, 'Binh Duong', now()->addHour()->format('Y-m-d\TH:i'))->assertSessionHasErrors('happened_at');
        $this->record(ShipmentStage::Diantar->value, 'Binh Duong', $this->order->shipped_at->subHour()->format('Y-m-d\TH:i'))->assertSessionHasErrors('happened_at');
        $this->assertSame($count, $this->order->shipmentUpdates()->count());

        // Pesanan yang sudah selesai: posisi tidak bisa ditambah atau dihapus, truk berhenti di titik akhir.
        $done = $this->member->orders()->where('status', OrderStatus::Selesai->value)->firstOrFail();
        $updates = $done->shipmentUpdates()->count();
        $this->record(ShipmentStage::Diantar->value, 'Binh Duong', order: $done)->assertSessionHas('error');
        $this->actingAs($this->marketing)->from(route('backoffice.marketing.orders.show', $done))
            ->delete(route('backoffice.marketing.orders.shipment.destroy', [$done, $done->shipmentUpdates()->firstOrFail()->id]))->assertSessionHas('error');
        $this->assertSame($updates, $done->shipmentUpdates()->count());
        $this->actingAs($this->member)->get(route('member.orders.show', $done))->assertOk()
            ->assertSee('data-position="91.67"', false)->assertSee('data-moving="0"', false);
    }

    public function test_only_marketing_records_positions_and_each_update_belongs_to_its_order(): void
    {
        $store = route('backoffice.marketing.orders.shipment.store', $this->order);
        $count = $this->order->shipmentUpdates()->count();
        $payload = ['stage' => ShipmentStage::Diantar->value, 'location' => 'Binh Duong', 'happened_at' => now()->format('Y-m-d\TH:i')];

        foreach ([$this->member, User::where('email', 'gudang@dml.test')->firstOrFail()] as $user) {
            $this->actingAs($user)->post($store, $payload);
        }
        $this->assertSame($count, $this->order->shipmentUpdates()->count());

        $other = $this->member->orders()->where('status', OrderStatus::Selesai->value)->firstOrFail()->shipmentUpdates()->firstOrFail();
        $this->actingAs($this->marketing)->delete(route('backoffice.marketing.orders.shipment.destroy', [$this->order, $other->id]))->assertNotFound();
        $this->assertModelExists($other);
    }

    private function record(string $stage, string $location, ?string $at = null, ?Order $order = null): TestResponse
    {
        $order ??= $this->order;

        return $this->actingAs($this->marketing)->from(route('backoffice.marketing.orders.show', $order))
            ->post(route('backoffice.marketing.orders.shipment.store', $order), [
                'stage' => $stage, 'location' => $location, 'happened_at' => $at ?? now()->format('Y-m-d\TH:i'),
            ]);
    }
}
