<?php

namespace Tests\Feature;

use App\Enums\InquiryStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\ShipmentMode;
use App\Enums\ShipmentStage;
use App\Models\Inquiry;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use App\Services\OrderService;
use App\Support\Countries;
use App\Support\Locales;
use App\Support\MemberText;
use App\Support\WhatsAppNumber;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Member Portal berbahasa Inggris; Backoffice dan data tersimpan tetap Bahasa Indonesia. */
class MemberPortalLanguageTest extends TestCase
{
    use RefreshDatabase;

    /** Kata yang hanya muncul bila ada teks Indonesia yang belum diterjemahkan. */
    private const INDONESIAN = 'yang|dan|atau|untuk|dengan|dari|sudah|belum|sedang|pesanan|pembayaran|pengiriman|alamat|tawaran|harga|produk|barang|tagihan|bukti|menunggu|dikirim|diterima|dibuat|langkah|riwayat|tanggal|catatan|nomor|nama|unggah|silakan|negara|kota|ongkos|gudang|pelabuhan|bandara|perjalanan|selesai|dibatalkan|ditolak|disetujui|masuk|keluar|lihat|kirim|tidak|jika|oleh|sebelum|setelah|jerman|jepang|januari|agu|okt|des|senin|selasa|rabu|kamis|jumat|sabtu|minggu|yg|pasang|lembar|lain';

    /** Ketikan staf & member pada data contoh; tampil apa adanya di semua bahasa. */
    private const TYPED = ['(Kepala Gudang)', 'Dikemas dan sudah lolos QC.', 'Customer menunda proyek dan meminta penawaran ulang bulan depan (via WhatsApp).',
        'Kami rutin memesan setiap bulan, mohon harga khusus untuk jumlah ini.'];

    private User $member;

    private User $buyer;

    private User $marketing;

    private User $gudang;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        Storage::fake(Order::DISK);
        [$this->member, $this->buyer, $this->marketing, $this->gudang] = array_map(
            fn (string $name) => User::where('email', "$name@dml.test")->firstOrFail(),
            ['member', 'buyer', 'marketing', 'gudang'],
        );
    }

    public function test_every_member_text_has_an_english_translation(): void
    {
        $dictionary = json_decode(File::get(lang_path('en.json')), true, flags: JSON_THROW_ON_ERROR);
        $files = array_merge(
            File::allFiles(resource_path('views/member')),
            File::allFiles(resource_path('views/partials')),
            File::files(app_path('Http/Controllers/Member')),
            File::files(app_path('Http/Requests/Member')),
        );
        $source = implode("\n", array_map(fn ($file) => File::get((string) $file), $files));
        foreach (['Support/ShippingAddress.php', 'Services/OrderService.php', 'Models/Order.php'] as $path) {
            $source .= File::get(app_path($path));
        }
        preg_match_all("/__\\('((?:[^'\\\\]|\\\\.)*)'/u", $source, $matches);

        $labels = fn (array $cases, string ...$methods) => array_merge(...array_map(fn ($case) => array_map(fn ($method) => $case->$method(), $methods), $cases));
        $keys = array_unique(array_merge(
            $matches[1],
            MemberText::TEMPLATES,
            [WhatsAppNumber::MESSAGE],
            $labels(OrderStatus::cases(), 'label', 'shortLabel', 'memberDescription'),
            $labels(PaymentStatus::cases(), 'label'),
            $labels(InquiryStatus::cases(), 'label'),
            $labels(ShipmentMode::cases(), 'carrierLabel', 'documentLabel', 'portLabel'),
            $labels(ShipmentStage::cases(), 'shortLabel'),
            array_column(ShipmentStage::cases(), 'value'),
            array_keys(Countries::GROUPS),
            ...array_map('array_values', array_values(Countries::GROUPS)),
        ));

        $this->assertGreaterThan(300, count($keys));
        $this->assertSame([], array_values(array_diff($keys, array_keys($dictionary))), 'Terjemahan Inggris belum lengkap.');

        foreach ($keys as $key) {
            preg_match_all('/:[a-z]+/', $key, $placeholders);
            foreach ($placeholders[0] as $placeholder) {
                $this->assertStringContainsString($placeholder, $dictionary[$key], "Placeholder $placeholder hilang: $key");
            }
        }
    }

    public function test_member_pages_contain_no_indonesian_when_english_is_chosen(): void
    {
        $this->clearTypedTexts();
        $this->withSession([Locales::SESSION_KEY => 'en']);
        $this->assertEnglish(route('member.register'));

        foreach ([$this->member, $this->buyer] as $user) {
            $this->actingAs($user);
            $this->assertEnglish(route('member.orders.index'));
            $this->assertEnglish(route('member.orders.history'));
            $this->assertEnglish(route('member.notifications'));
            $user->orders->each(fn (Order $order) => $this->assertEnglish(route('member.orders.show', $order)));
        }
    }

    public function test_every_stored_order_text_is_recognised_and_shown_in_english(): void
    {
        $orders = app(OrderService::class);
        $yesterday = now()->subDay()->format('Y-m-d H:i');
        $address = ['shipping_address' => 'Beispielweg 7', 'destination_country' => 'DE', 'destination_city' => 'Bremen', 'destination_postal_code' => '28195'];

        // Pesanan rupiah lama (masih harus terbaca): buat dari LOI, ubah detail, lalu batalkan.
        $inquiry = Inquiry::doesntHave('order')->get()->first(fn (Inquiry $i) => $i->canCreateOrder());
        $row = ['product_name' => 'Rubber Seal', 'quantity' => 100, 'unit' => 'Pasang', 'unit_price' => 50000];
        $data = ['member_id' => $this->buyer->id, 'items' => [$row], 'shipment_mode' => ShipmentMode::Domestik->value, 'shipping_cost' => 100000, 'shipping_address' => 'Jl. Contoh 1', 'is_indent' => true];
        $first = $orders->createFromInquiry($inquiry, $this->marketing, $data);
        $orders->update($first->fresh(), $this->marketing, $data);
        $orders->cancel($first->fresh(), $this->marketing, 'Customer request: changed plan — see mail.');

        // Pesanan ekspor sampai selesai, untuk setiap jenis dokumen pengiriman.
        foreach (ShipmentMode::cases() as $mode) {
            $order = $this->buyer->orders()->where('status', OrderStatus::MenungguKonfirmasi->value)->firstOrFail()->replicate(['order_number', 'inquiry_id']);
            $order->fill(['order_number' => 'PO-TEST-'.$mode->name, 'shipment_mode' => $mode, 'currency' => $mode->currency(), 'shipping_address' => 'Old street 1'])->save();
            $order->items()->create($row + ['line_total' => 5_000_000]);

            $orders->updateAddress($order->fresh(), $this->buyer, $address);
            if (! $mode->isExport()) {
                $orders->approveAddress($order->fresh(), $this->marketing);
            }
            $orders->confirm($order->fresh(), $this->buyer);
            $orders->issueInvoice($order->fresh(), $this->marketing, ['payment_due_date' => '2027-08-05']);
            $upload = fn () => $orders->uploadPaymentProof($order->fresh(), $this->buyer, UploadedFile::fake()->create('proof.pdf', 10, 'application/pdf'),
                ['payment_sender_name' => 'Buyer', 'payment_transfer_date' => now()->toDateString()]);
            $upload();
            $orders->rejectPayment($order->fresh(), $this->marketing, 'Amount too low');
            $upload();
            $orders->approvePayment($order->fresh(), $this->marketing);
            $orders->startProduction($order->fresh(), $this->gudang);
            $orders->markReady($order->fresh(), $this->gudang, $mode === ShipmentMode::Laut ? '12 pallets' : null);
            $orders->ship($order->fresh(), $this->marketing, ['courier' => 'Carrier, One', 'tracking_number' => 'DOC-1', 'shipped_at' => $yesterday]);
            foreach ($mode->updatableStages() as $stage) {
                $orders->recordShipmentUpdate($order->fresh(), $this->marketing, ['stage' => $stage->value, 'location' => 'Hamburg', 'happened_at' => now()->subHour()->format('Y-m-d H:i')]);
            }
            $orders->markDelivered($order->fresh(), $this->marketing, UploadedFile::fake()->create('pod.png', 10, 'image/png'), ['pod_receiver_name' => 'Ms Weber', 'delivered_at' => now()->format('Y-m-d H:i')]);
            $orders->complete($order->fresh(), $this->marketing);
        }

        $texts = $this->buyer->notifications->flatMap(fn ($n) => [$n->data['title'], $n->data['message']])
            ->merge(Order::with('histories')->get()->flatMap(fn (Order $o) => $o->histories->pluck('note')))->filter()->unique();
        $this->assertGreaterThan(50, $texts->count());

        app()->setLocale('en');
        $english = $texts->map(function (string $text) {
            $this->assertNotNull(MemberText::match($text), "Kalimat belum ada di MemberText::TEMPLATES: $text");

            return $this->assertNoIndonesian(MemberText::localize($text));
        });

        $this->assertContains('Order PO-TEST-Laut: At Sea — Hamburg.', $english);
        $this->assertContains('Shipped via Carrier, One, B/L DOC-1.', $english);
        $this->assertContains("Order {$first->order_number} was cancelled. Reason: Customer request: changed plan — see mail.", $english);
        $this->assertNotEmpty($english->filter(fn ($text) => str_ends_with($text, 'issued, due 05 Aug 2027.')));

        // Data yang tersimpan (dibaca Backoffice) tidak ikut berubah.
        $this->assertContains('Pesanan PO-TEST-Laut: Di Laut — Hamburg.', $texts);
    }

    public function test_messages_after_member_actions_are_in_english(): void
    {
        $order = $this->buyer->orders()->where('status', OrderStatus::MenungguKonfirmasi->value)->firstOrFail();
        $this->withSession([Locales::SESSION_KEY => 'en'])->actingAs($this->buyer);

        $this->post(route('member.orders.confirm', $order), ['agree' => '1'])
            ->assertSessionHas('error', 'Complete the delivery address before confirming the order.');
        $this->put(route('member.orders.address', $order), ['destination_country' => 'DE'])
            ->assertSessionHasErrors(['shipping_address' => 'The delivery address is required.', 'destination_city' => 'The destination city is required.']);

        $item = $order->items->first();
        $page = $this->get(route('member.orders.show', $order))->assertSee('USD '.number_format($order->total / 100, 2))->assertSee(number_format($item->quantity).' Pairs');
        $this->assertDoesNotMatchRegularExpression('/Rp \d/', $page->getContent());

        // Catatan yang tersimpan tetap berbahasa Indonesia untuk Backoffice.
        $address = ['shipping_address' => 'Beispielweg 7', 'destination_country' => 'DE', 'destination_city' => 'Bremen', 'destination_postal_code' => '28195'];
        $this->put(route('member.orders.address', $order), $address)->assertSessionHas('success', 'Address saved.');
        $this->assertSame('Member memperbarui alamat pengiriman.', $order->histories()->get()->last()->note);

        // Pesan yang sama tetap Indonesia untuk member yang memilih Bahasa Indonesia.
        $this->withSession([Locales::SESSION_KEY => 'id'])->put(route('member.orders.address', $order), $address)
            ->assertSessionHasErrors(['shipping_address' => 'Alamat masih sama. Ubah dulu bagian yang perlu diperbaiki.']);
    }

    public function test_languages_without_member_translation_fall_back_to_english(): void
    {
        foreach (['zh', 'ru'] as $locale) {
            $this->withSession([Locales::SESSION_KEY => $locale])->actingAs($this->buyer)
                ->get(route('member.orders.index'))->assertOk()
                ->assertSee('Active Orders')->assertSee('Step 1 of 9')->assertDontSee('Pesanan Aktif');
        }
    }

    public function test_backoffice_order_page_stays_indonesian(): void
    {
        $order = $this->buyer->orders()->where('status', OrderStatus::DalamPengiriman->value)->firstOrFail();

        $this->withSession([Locales::SESSION_KEY => 'en'])->actingAs($this->marketing)
            ->get(route('backoffice.marketing.orders.show', $order))->assertOk()
            ->assertSee('Dalam Pengiriman')->assertDontSee('In Transit')->assertDontSee('Germany');
    }

    private function assertEnglish(string $url): void
    {
        $html = $this->get($url)->assertOk()->getContent();
        $main = preg_match('/<main\b.*<\/main>/s', $html, $m) ? $m[0] : $this->fail('Elemen <main> tidak ditemukan.');
        preg_match_all('/(?:placeholder|aria-label|alt|label)="([^"]*)"/', $main, $attributes);
        $text = strip_tags(preg_replace('/<(script|style)\b.*?<\/\1>/s', '', str_replace('<', ' <', $main)));

        $this->assertNoIndonesian(html_entity_decode($text.' '.implode(' ', $attributes[1])), $url);
    }

    private function assertNoIndonesian(string $text, string $where = ''): string
    {
        $text = str_replace(self::TYPED, '', $text);
        $found = preg_match('/.{0,40}\b(?:'.self::INDONESIAN.')\b.{0,40}/iu', $text, $m) ? trim(preg_replace('/\s+/', ' ', $m[0])) : '';
        $this->assertSame('', $found, "Masih ada teks Indonesia. $where");

        return $text;
    }

    /** Teks yang diketik orang atau berasal dari katalog memang tidak diterjemahkan, jadi tidak ikut diperiksa. */
    private function clearTypedTexts(): void
    {
        Order::query()->update(['terms' => null, 'payment_terms' => null, 'fulfillment_terms' => null, 'indent_estimate' => null, 'pod_notes' => null, 'payment_rejection_note' => null]);
        OrderItem::query()->update(['product_name' => 'Item', 'variant' => null, 'size' => null]);
        Inquiry::query()->update(['product_name' => 'Item']);
    }
}
