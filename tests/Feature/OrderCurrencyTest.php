<?php

namespace Tests\Feature;

use App\Enums\Currency;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\ShipmentMode;
use App\Models\Inquiry;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/** Pesanan ekspor memakai USD (dua desimal), pesanan dalam negeri tetap rupiah; keduanya tidak pernah dijumlahkan. */
class OrderCurrencyTest extends TestCase
{
    use RefreshDatabase;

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

    public function test_amounts_are_converted_without_rounding_errors(): void
    {
        foreach ([1, 7, 29, 57, 115, 185, 1999, 410_05, 999_999_99] as $cents) {
            $this->assertSame($cents, Currency::Dolar->toMinor(Currency::Dolar->toInput($cents)));
        }
        $this->assertSame('USD 1,234.50', Currency::Dolar->format(123450));
        $this->assertSame('Rp 31.000', Currency::Rupiah->format(Currency::Rupiah->toMinor('31000')));
        $this->assertSame(Currency::Rupiah, ShipmentMode::Domestik->currency());
        $this->assertSame(Currency::Dolar, ShipmentMode::Udara->currency());
    }

    public function test_orders_are_priced_in_usd_and_old_rupiah_orders_stay_readable(): void
    {
        $order = $this->createOrder(ShipmentMode::Laut, '1.85', '120.5');

        $this->assertSame(Currency::Dolar, $order->currency);
        $this->assertSame([185, 555_000, 0, 555_000], [$order->items[0]->unit_price, $order->subtotal, $order->shipping_cost, $order->total]);
        $page = $this->get(route('backoffice.marketing.orders.show', $order))->assertSee('USD 1.85')->assertSee('USD 5,550.00');
        $this->assertDoesNotMatchRegularExpression('/Rp \d/', strstr($page->getContent(), '<main'));
        $this->get(route('backoffice.marketing.orders.edit', $order))->assertSee('value="1.85"', false);

        // FOB: ongkir yang ikut terkirim diabaikan karena ditanggung pembeli.
        $this->assertSame('FOB '.config('dml.export.seaport'), $order->trade_term);
        $this->get(route('backoffice.marketing.orders.show', $order))->assertSee('Ditanggung pembeli')->assertSee($order->trade_term);

        // Tidak bisa dipindah ke dalam negeri.
        $update = fn (ShipmentMode $mode, string $price, string $shipping) => $this->put(route('backoffice.marketing.orders.update', $order), $this->payload($mode, $price, $shipping));
        $this->get(route('backoffice.marketing.orders.edit', $order))->assertDontSee('Dalam negeri');
        $update(ShipmentMode::Domestik, '31000', '500000')->assertSessionHasErrors('shipment_mode');

        // Pesanan dalam negeri yang sudah ada sebelum aturan ini masih bisa dibuka dan diubah dalam rupiah.
        $order->forceFill(['shipment_mode' => ShipmentMode::Domestik, 'currency' => Currency::Rupiah])->save();
        $this->get(route('backoffice.marketing.orders.edit', $order))->assertSee('pesanan lama');
        $update(ShipmentMode::Domestik, '12500.5', '0')->assertSessionHasErrors('items.0.unit_price');
        $update(ShipmentMode::Domestik, '31000', '500000')->assertSessionHasNoErrors();
        $order->refresh();
        $this->assertSame([Currency::Rupiah, 93_500_000, null], [$order->currency, $order->total, $order->trade_term]);
        $this->get(route('backoffice.marketing.orders.show', $order))->assertSee('Rp 93.500.000')->assertDontSee('USD 1.85');
    }

    public function test_invalid_amounts_are_rejected(): void
    {
        $inquiry = $this->openInquiry();
        $this->actingAs($this->marketing);

        foreach (['1.855', '0', 'abc'] as $price) {
            $this->post(route('backoffice.marketing.orders.store', $inquiry), ['member_id' => $this->buyer->id] + $this->payload(ShipmentMode::Udara, $price, '0'))
                ->assertSessionHasErrors('items.0.unit_price');
        }
        $this->assertFalse($inquiry->order()->exists());
    }

    public function test_payment_page_shows_account_for_the_order_currency(): void
    {
        $invoice = ['invoice_issued_at' => now(), 'status' => OrderStatus::MenungguPembayaran, 'payment_status' => PaymentStatus::BelumDibayar, 'payment_due_date' => now()->addWeek()];
        $order = $this->createOrder(ShipmentMode::Laut, '1.85', '120.50');
        $order->forceFill($invoice)->save();

        $this->actingAs($this->buyer)->get(route('member.orders.show', $order))
            ->assertSee(config('dml.payment_usd.swift_code'))->assertSee(config('dml.payment_usd.account_number'))
            ->assertSee('data-copy="5550.00"', false)->assertDontSee(config('dml.payment.account_number'));

        $order->forceFill(['shipment_mode' => ShipmentMode::Domestik, 'currency' => Currency::Rupiah])->save();
        $this->get(route('member.orders.show', $order))
            ->assertSee(config('dml.payment.account_number'))->assertDontSee(config('dml.payment_usd.swift_code'));
    }

    public function test_totals_never_mix_currencies(): void
    {
        Order::query()->update(['status' => OrderStatus::Dibatalkan->value, 'payment_status' => PaymentStatus::BelumDitagihkan->value]);
        $done = ['status' => OrderStatus::Selesai, 'payment_status' => PaymentStatus::Terverifikasi, 'payment_verified_at' => now()];
        $export = $this->createOrder(ShipmentMode::Laut, '1.85', '120.50');
        $domestic = $export->replicate(['order_number', 'inquiry_id'])->forceFill(['order_number' => 'PO-TEST-IDR', 'currency' => Currency::Rupiah, 'total' => 2_000_000]);
        $export->forceFill($done)->save();
        $domestic->forceFill($done)->save();

        $report = $this->get(route('backoffice.marketing.reports.index'))->assertOk();
        foreach (['orderValue', 'paidValue'] as $key) {
            $this->assertSame([[Currency::Rupiah, 2_000_000], [Currency::Dolar, 555_000]], $report->viewData($key));
        }
        $report->assertSee('Rp 2.000.000')->assertSee('USD 5,550.00');

        $csv = $this->get(route('backoffice.marketing.reports.export', ['status' => OrderStatus::Selesai->value]))->streamedContent();
        $this->assertStringContainsString('"Mata Uang";Total;', $csv);
        $this->assertStringContainsString(';USD;5550,00;', $csv);
        $this->assertStringContainsString(';IDR;2000000;', $csv);

        $this->get(route('backoffice.marketing.members.index', ['q' => 'buyer@dml.test']))->assertSee('Rp 2.000.000')->assertSee('USD 5,550.00');
        $this->actingAs($this->buyer)->get(route('member.orders.history'))->assertSee('Rp 2.000.000 + USD 5,550.00');
    }

    private function openInquiry(): Inquiry
    {
        return Inquiry::doesntHave('order')->get()->first(fn (Inquiry $i) => $i->canCreateOrder() && ! $i->requiresIndent());
    }

    private function createOrder(ShipmentMode $mode, string $price, string $shipping): Order
    {
        $inquiry = $this->openInquiry();
        $this->actingAs($this->marketing)
            ->post(route('backoffice.marketing.orders.store', $inquiry), ['member_id' => $this->buyer->id] + $this->payload($mode, $price, $shipping))
            ->assertSessionHasNoErrors();

        return $inquiry->order()->with('items')->firstOrFail();
    }

    private function payload(ShipmentMode $mode, string $price, string $shipping): array
    {
        return [
            'items' => [['product_name' => 'Rubber Outsole', 'quantity' => 3000, 'unit' => 'Pasang', 'unit_price' => $price]],
            'shipment_mode' => $mode->value,
            'shipping_cost' => $shipping,
            'shipping_address' => 'Beispielweg 7',
        ] + ($mode->isExport() ? ['destination_country' => 'DE', 'destination_city' => 'Bremen'] : []);
    }
}
