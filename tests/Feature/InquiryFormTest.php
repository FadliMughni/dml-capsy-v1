<?php

namespace Tests\Feature;

use App\Enums\InquiryStatus;
use App\Models\Inquiry;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** UC-04, UC-05, UC-06 — Form Tanya Ketersediaan, validasi & penyimpanan inquiry, pengalihan wa.me. */
class InquiryFormTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_form_opens_without_login_with_product_prefilled(): void
    {
        $product = Product::active()->firstOrFail();

        $this->get(route('inquiry.create', ['produk' => $product->slug, 'jumlah' => 25]))
            ->assertOk()
            ->assertSee('Formulir Tanya Ketersediaan &amp; Penawaran', false)
            ->assertSee('<option value="'.$product->id.'" selected', false)
            ->assertSee('value="25"', false)
            ->assertSee('Pemberitahuan penggunaan data.');
    }

    public function test_valid_inquiry_is_saved_before_whatsapp_redirect(): void
    {
        $product = Product::active()->firstOrFail();

        $response = $this->post(route('inquiry.store'), [
            'name' => 'Budi Santoso', 'company' => 'PT Maju', 'phone' => '0812-3456-7890', 'email' => 'budi@maju.co.id',
            'product_id' => $product->id, 'size' => '41-42', 'quantity' => 500, 'unit' => 'Pasang', 'variant' => 'Hitam', 'notes' => 'Kirim bertahap',
        ]);

        $inquiry = Inquiry::with('items')->latest('id')->firstOrFail();
        $response->assertRedirect(route('inquiry.sent', $inquiry->inquiry_number));

        $this->assertMatchesRegularExpression('/^INQ-\d{8}-0001$/', $inquiry->inquiry_number);
        $this->assertSame(InquiryStatus::Baru, $inquiry->status);
        $this->assertSame('081234567890', $inquiry->phone);
        $this->assertSame($product->name, $inquiry->product_name);
        $this->assertSame(500, $inquiry->quantity);
        $this->assertCount(1, $inquiry->items);
        $this->assertSame(InquiryStatus::Baru, $inquiry->statusHistories()->firstOrFail()->to_status);

        $wa = urldecode($inquiry->whatsapp_url);
        $this->assertStringStartsWith('https://wa.me/', $inquiry->whatsapp_url);
        $this->assertStringContainsString($inquiry->inquiry_number, $wa);
        $this->assertStringContainsString('Budi Santoso', $wa);

        $this->get(route('inquiry.sent', $inquiry->inquiry_number))->assertOk()
            ->assertSee($inquiry->inquiry_number)
            ->assertSee('Buka WhatsApp Sekarang');

        // Tampil di dashboard Marketing sebagai Inquiry Baru.
        $marketing = \App\Models\User::where('email', 'marketing@dml.test')->firstOrFail();
        $this->actingAs($marketing)->get(route('backoffice.marketing.inquiries.index'))->assertSee($inquiry->inquiry_number);
    }

    public function test_custom_product_and_sequential_numbers(): void
    {
        $payload = ['name' => 'Siti', 'phone' => '6281234567890', 'product_name' => 'Karet peredam 80 mm', 'quantity' => 30, 'unit' => 'Pcs'];

        $this->post(route('inquiry.store'), $payload)->assertRedirect();
        $this->post(route('inquiry.store'), $payload)->assertRedirect();

        $numbers = Inquiry::where('inquiry_number', 'like', 'INQ-'.now()->format('Ymd').'-%')->orderBy('id')->pluck('inquiry_number');
        $this->assertSame(['0001', '0002'], $numbers->map(fn ($n) => substr($n, -4))->all());
        $this->assertTrue(Inquiry::latest('id')->first()->items->first()->is_custom);
    }

    public function test_validation_rejects_invalid_input(): void
    {
        $this->post(route('inquiry.store'), ['phone' => '12345', 'email' => 'bukan-email', 'quantity' => 0, 'unit' => 'Pcs'])
            ->assertSessionHasErrors(['name', 'phone', 'email', 'quantity', 'product_name']);

        $this->assertSame(0, Inquiry::where('inquiry_number', 'like', 'INQ-'.now()->format('Ymd').'-%')->count());
    }
}
