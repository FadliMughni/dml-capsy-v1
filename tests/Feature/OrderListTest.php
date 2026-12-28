<?php

namespace Tests\Feature;

use App\Enums\InquiryStatus;
use App\Models\Inquiry;
use App\Models\InquiryItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Revisi alur pemesanan: Daftar Permintaan multi-produk → LOI → WhatsApp. */
class OrderListTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_guest_can_submit_multi_product_order_list_without_contact_data(): void
    {
        $sole = Product::where('slug', 'rubber-outsole-retro-sneakers')->firstOrFail();
        $seal = Product::where('slug', 'industrial-heavy-duty-rubber-seals')->firstOrFail();

        $response = $this->postJson(route('order-list.store'), [
            'items' => [
                ['product_id' => $sole->id, 'quantity' => 500, 'unit' => 'Pasang', 'size' => 'Size 41 - 42', 'variant' => 'Brown Gum', 'notes' => 'Kirim bertahap'],
                ['product_id' => $seal->id, 'quantity' => 100, 'unit' => 'Pcs', 'name' => 'Nama palsu dari browser'],
                ['product_id' => null, 'name' => 'Karet peredam mesin 80 mm', 'quantity' => 30, 'unit' => 'Pcs'],
            ],
        ]);

        $response->assertCreated()->assertJsonStructure(['number', 'whatsapp_url', 'confirmation_url']);

        $inquiry = Inquiry::with('items')->latest('id')->first();
        $this->assertMatchesRegularExpression('/^LOI-\d{8}-0001$/', $inquiry->inquiry_number);
        $this->assertSame(InquiryStatus::Baru, $inquiry->status);
        $this->assertNull($inquiry->name);
        $this->assertNull($inquiry->phone);
        $this->assertCount(3, $inquiry->items);

        // Nama produk katalog diambil dari database, bukan dari browser.
        $this->assertSame($seal->name, $inquiry->items[1]->product_name);
        $this->assertTrue($inquiry->items[2]->is_custom);
        $this->assertSame('Karet peredam mesin 80 mm', $inquiry->items[2]->product_name);

        // Kolom ringkasan untuk backoffice Sprint 2.
        $this->assertSame(630, $inquiry->quantity);
        $this->assertStringContainsString('+ 2 produk lain', $inquiry->product_name);

        // Pesan WhatsApp berisi nomor LOI dan seluruh produk.
        $text = rawurldecode(parse_url($inquiry->whatsapp_url, PHP_URL_QUERY));
        $this->assertStringStartsWith('https://wa.me/62', $inquiry->whatsapp_url);
        $this->assertStringContainsString($inquiry->inquiry_number, $text);
        $this->assertStringContainsString('1. '.$sole->name, $text);
        $this->assertStringContainsString('Jumlah: 500 Pasang', $text);
        $this->assertStringContainsString('Ukuran: Size 41 - 42', $text);
        $this->assertStringContainsString('Karet peredam mesin 80 mm (produk custom)', $text);

        $this->get($response->json('confirmation_url'))
            ->assertOk()
            ->assertSee($inquiry->inquiry_number)
            ->assertSee('Buka WhatsApp lagi')
            ->assertSee('Karet peredam mesin 80 mm');
    }

    public function test_optional_contact_data_is_saved_and_included_in_message(): void
    {
        $product = Product::active()->first();

        $this->postJson(route('order-list.store'), [
            'name' => 'Budi Santoso',
            'company' => 'PT Maju Jaya',
            'email' => 'budi@majujaya.co.id',
            'items' => [['product_id' => $product->id, 'quantity' => $product->minOrderQuantity()]],
        ])->assertCreated();

        $inquiry = Inquiry::latest('id')->first();
        $this->assertSame('Budi Santoso', $inquiry->name);
        $this->assertSame('PT Maju Jaya', $inquiry->company);
        $this->assertSame($product->orderUnit(), $inquiry->items->first()->unit);
        $this->assertStringContainsString(rawurlencode('*Perusahaan:* PT Maju Jaya'), $inquiry->whatsapp_url);
    }

    public function test_loi_numbers_increment_per_day(): void
    {
        $product = Product::active()->first();
        $payload = ['items' => [['product_id' => $product->id, 'quantity' => $product->minOrderQuantity()]]];

        $first = $this->postJson(route('order-list.store'), $payload)->json('number');
        $second = $this->postJson(route('order-list.store'), $payload)->json('number');

        $this->assertStringEndsWith('-0001', $first);
        $this->assertStringEndsWith('-0002', $second);
    }

    public function test_validation_prevents_invalid_order_lists(): void
    {
        $product = Product::active()->first();

        $this->postJson(route('order-list.store'), ['items' => []])
            ->assertUnprocessable()->assertJsonValidationErrors('items');

        $this->postJson(route('order-list.store'), ['items' => [['product_id' => $product->id, 'quantity' => 0]]])
            ->assertUnprocessable()->assertJsonValidationErrors('items.0.quantity');

        $this->postJson(route('order-list.store'), ['items' => [['product_id' => null, 'name' => '', 'quantity' => 1]]])
            ->assertUnprocessable()->assertJsonValidationErrors('items.0.name');

        $this->postJson(route('order-list.store'), ['email' => 'bukan-email', 'items' => [['product_id' => $product->id, 'quantity' => 1]]])
            ->assertUnprocessable()->assertJsonValidationErrors('email');

        // LOI-DEMO-* = data demo Member Portal dari OrderSeeder.
        $this->assertSame(0, Inquiry::where('inquiry_number', 'like', 'LOI-%')->where('inquiry_number', 'not like', 'LOI-DEMO-%')->count());
    }

    public function test_catalog_quantity_cannot_be_below_minimum_order(): void
    {
        $mudguard = Product::where('min_order', '50 Pcs')->firstOrFail();
        $send = fn (array $item) => $this->postJson(route('order-list.store'), ['items' => [['product_id' => $mudguard->id] + $item]]);

        $send(['quantity' => 1])->assertUnprocessable()
            ->assertJsonValidationErrors(['items.0.quantity' => "Jumlah {$mudguard->name} minimal 50 Pcs."]);
        $send(['quantity' => 49, 'unit' => 'Pcs'])->assertUnprocessable()->assertJsonValidationErrors('items.0.quantity');
        // Ganti satuan tidak boleh dipakai untuk melewati minimum.
        $send(['quantity' => 50, 'unit' => 'Set'])->assertUnprocessable()->assertJsonValidationErrors('items.0.unit');
        $send(['quantity' => 50, 'unit' => 'Pcs'])->assertCreated();

        // Produk custom dan produk dengan minimum fleksibel tetap boleh mulai dari 1.
        $flexible = Product::where('min_order', 'MOQ Fleksibel Sesuai Cetakan')->firstOrFail();
        $this->postJson(route('order-list.store'), ['items' => [
            ['product_id' => $flexible->id, 'quantity' => 1, 'unit' => 'Set'],
            ['name' => 'Gasket custom', 'quantity' => 1],
        ]])->assertCreated();
    }

    public function test_minimum_order_text_is_read_correctly(): void
    {
        foreach ([
            '500 Pasang' => [500, 'Pasang'], '5.000 Kg' => [5000, 'Kg'], '1 Kontainer / 20.000 Kg' => [20000, 'Kg'],
            '1,000 Pcs' => [1000, 'Pcs'], '50 - 100 Pcs' => [50, 'Pcs'], '2,5 Kg' => [3, 'Kg'], '75' => [75, 'Pcs'],
            '1.000.000 Pcs' => [1000000, 'Pcs'], 'MOQ Fleksibel Sesuai Cetakan' => [1, 'Pcs'], '' => [1, 'Pcs'],
        ] as $text => [$quantity, $unit]) {
            $product = new Product(['min_order' => (string) $text]);
            $this->assertSame([$quantity, $unit], [$product->minOrderQuantity(), $product->orderUnit()], "Teks: $text");
        }
    }

    public function test_detail_and_list_pages_start_from_minimum_order(): void
    {
        $mudguard = Product::where('min_order', '50 Pcs')->firstOrFail();

        $this->get(route('catalog.show', $mudguard->slug))->assertOk()
            ->assertSee('min="50" step="1" value="50"', false)
            ->assertSee('Min. pemesanan katalog: 50 Pcs');
        $this->get(route('order-list.index'))->assertOk()->assertSee('data-minimums', false)->assertSee('"minQty":50', false);
    }

    /** Data contoh harus mengikuti aturan yang sama dengan pengunjung. */
    public function test_demo_data_respects_minimum_order(): void
    {
        $items = InquiryItem::with('product')->whereNotNull('product_id')->get();
        $this->assertNotEmpty($items);
        foreach ($items as $item) {
            $this->assertGreaterThanOrEqual($item->product->minOrderQuantity(), $item->quantity, $item->product_name);
        }
    }

    public function test_marketing_sees_loi_items_in_backoffice(): void
    {
        $product = Product::active()->first();
        $number = $this->postJson(route('order-list.store'), [
            'items' => [
                ['product_id' => $product->id, 'quantity' => $product->minOrderQuantity()],
                ['name' => 'Gasket custom 300 mm', 'quantity' => 5],
            ],
        ])->json('number');

        $inquiry = Inquiry::where('inquiry_number', $number)->first();
        $marketing = User::factory()->marketing()->create();

        $this->actingAs($marketing)->get(route('backoffice.marketing.inquiries.index'))
            ->assertOk()->assertSee($number)->assertSee('Tanpa nama');

        $this->actingAs($marketing)->get(route('backoffice.marketing.inquiries.show', $inquiry))
            ->assertOk()
            ->assertSee('(2 produk)')
            ->assertSee($product->name)
            ->assertSee('Gasket custom 300 mm')
            ->assertSee('Custom');
    }
}
