<?php

namespace Database\Seeders;

use App\Enums\InquiryStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\ShipmentMode;
use App\Enums\UserRole;
use App\Enums\VerificationResult;
use App\Models\Inquiry;
use App\Models\InquiryItem;
use App\Models\InquiryStatusHistory;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;

/**
 * Data demo alur pesanan sesuai Tabel 2 laporan untuk akun member@dml.test (pembeli di Vietnam):
 * satu pesanan di (hampir) setiap status + inquiry yang belum dikonversi. Akun buyer@dml.test: tujuan Jerman dan Jepang.
 * Semua pesanan ekspor FOB/FCA dalam USD; harga ditulis dalam sen dan ongkir tidak ditagihkan.
 */
class OrderSeeder extends Seeder
{
    private User $member;

    private User $marketing;

    private User $gudang;

    /** @var Collection<int, Product> */
    private Collection $products;

    public function run(): void
    {
        $this->member = User::where('email', 'member@dml.test')->firstOrFail();

        if ($this->member->orders()->exists()) {
            return; // sudah pernah di-seed
        }

        $this->marketing = User::where('email', 'marketing@dml.test')->firstOrFail();
        $this->gudang = User::role(UserRole::Gudang)->where('email', 'gudang@dml.test')->firstOrFail();
        $this->products = Product::active()->orderBy('id')->get();

        $sea = ['shipment_mode' => ShipmentMode::Laut, 'shipping_address' => 'Contoh Industrial Park, Lot 7, Road No. 3', 'destination_country' => 'VN',
            'destination_city' => 'Binh Duong', 'destination_postal_code' => '75000', 'destination_port' => 'Cat Lai Port, Ho Chi Minh City'];
        $air = ['shipment_mode' => ShipmentMode::Udara, 'destination_port' => 'Tan Son Nhat (SGN)'] + $sea;

        $scenarios = [
            // [hari lalu, status akhir, status pembayaran khusus, [[indeks produk, jumlah, harga]], tujuan, indent]
            [70, OrderStatus::Selesai, null, [[0, 800, 178], [1, 500, 195]], $sea, false],
            [40, OrderStatus::Selesai, null, [[2, 1500, 60]], $air, false],
            [26, OrderStatus::Dibatalkan, null, [[3, 100, 1160]], $sea, false],
            [18, OrderStatus::Diterima, null, [[5, 700, 78]], $sea, false],
            [14, OrderStatus::DalamPengiriman, null, [[4, 300, 263], [5, 300, 78]], $sea, false],
            [11, OrderStatus::SiapDikirim, null, [[8, 300, 240]], $sea, false],
            [9, OrderStatus::DalamProduksi, null, [[6, 1000, 330]], $sea, true],
            [6, OrderStatus::PembayaranTerkonfirmasi, null, [[9, 50, 1310]], $air, false],
            [5, OrderStatus::MenungguPembayaran, PaymentStatus::MenungguVerifikasi, [[7, 250, 403]], $sea, false],
            [4, OrderStatus::MenungguPembayaran, PaymentStatus::BelumDibayar, [[1, 600, 191]], $sea, false],
            [2, OrderStatus::Terkonfirmasi, null, [[2, 800, 60]], $air, false],
            [1, OrderStatus::MenungguKonfirmasi, null, [[0, 1200, 172], [2, 500, 60], [5, 200, 78]], $sea, false],
            [1, OrderStatus::MenungguKonfirmasi, null, [[1, 1000, 195], [2, 2000, 60]], $sea, false],
        ];

        foreach ($scenarios as $n => [$daysAgo, $final, $payment, $lines, $destination, $indent]) {
            $this->makeOrder($n + 1, CarbonImmutable::now()->subDays($daysAgo)->setTime(9, 30), $final, $payment, $lines, $destination, $indent);
        }

        // Inquiry member yang sudah diverifikasi Gudang → Marketing bisa langsung "Konversi menjadi Pesanan".
        $this->makeInquiry(CarbonImmutable::now()->subHours(20), [[3, 100], [7, 120]], InquiryStatus::Ditindaklanjuti, 'LOI-DEMO-M01');
        // Bahan tidak tersedia → konversi hanya sebagai indent (FR-19).
        $this->makeInquiry(CarbonImmutable::now()->subHours(10), [[4, 900]], InquiryStatus::TidakTersedia, 'LOI-DEMO-M02', VerificationResult::TidakTersedia);
        // Inquiry baru → tampil "Inquiry Baru" di Member Portal.
        $this->makeInquiry(CarbonImmutable::now()->subHours(3), [[6, 2500]], InquiryStatus::Baru, 'LOI-DEMO-M03');

        $this->seedBuyerOrders();
    }

    /** Akun buyer@dml.test: kapal, pesawat, dan pesanan yang alamatnya belum diisi. */
    private function seedBuyerOrders(): void
    {
        $this->member = User::where('email', 'buyer@dml.test')->firstOrFail();
        $sea = ['shipment_mode' => ShipmentMode::Laut, 'destination_country' => 'DE'];

        $this->makeOrder(14, CarbonImmutable::now()->subDays(24)->setTime(9, 30), OrderStatus::DalamPengiriman, null, [[1, 5000, 195]],
            $sea + ['shipping_address' => 'Beispielstraße 12, Lagerhalle 3', 'destination_city' => 'Hamburg', 'destination_postal_code' => '20095', 'destination_port' => 'Port of Hamburg']);
        $this->makeOrder(15, CarbonImmutable::now()->subDays(12)->setTime(9, 30), OrderStatus::DalamPengiriman, null, [[2, 900, 62]],
            ['shipment_mode' => ShipmentMode::Udara, 'shipping_address' => '1-2-3 Contoh-cho, Minato-ku', 'destination_country' => 'JP', 'destination_city' => 'Tokyo', 'destination_postal_code' => '105-0000', 'destination_port' => 'Narita (NRT)']);
        $this->makeOrder(16, CarbonImmutable::now()->subDay()->setTime(9, 30), OrderStatus::MenungguKonfirmasi, null, [[0, 3000, 175]], $sea);
    }

    private function makeOrder(int $seq, CarbonImmutable $at, OrderStatus $final, ?PaymentStatus $payment, array $lines, array $destination, bool $indent = false): void
    {
        $inquiry = $this->makeInquiry($at->subDays(2), array_map(fn ($l) => [$l[0], $l[1]], $lines), InquiryStatus::Ditindaklanjuti,
            sprintf('LOI-DEMO-%02d', $seq), $indent ? VerificationResult::TidakTersedia : VerificationResult::Tersedia);

        $items = collect($lines)->values()->map(function (array $line, int $i) {
            $product = $this->product($line[0]);

            return [
                'product_id' => $product->id,
                'product_name' => $product->name,
                'size' => $product->productVariants->first()?->value,
                'variant' => $product->productVariants->get(1)?->value,
                'quantity' => $line[1],
                'unit' => $product->orderUnit(),
                'unit_price' => $line[2],
                'line_total' => $line[1] * $line[2],
                'sort_order' => $i,
            ];
        });
        $subtotal = (int) $items->sum('line_total');

        // Teks yang diketik Marketing untuk pembeli memakai bahasa Inggris.
        $order = Order::create([
            'order_number' => 'PO-'.$at->format('Ymd').'-'.str_pad((string) $seq, 4, '0', STR_PAD_LEFT),
            'user_id' => $this->member->id,
            'inquiry_id' => $inquiry->id,
            'created_by' => $this->marketing->id,
            'status' => OrderStatus::MenungguKonfirmasi,
            'payment_status' => PaymentStatus::BelumDitagihkan,
            'subtotal' => $subtotal,
            'shipping_cost' => 0, // FOB/FCA: ditanggung pembeli
            'total' => $subtotal,
            'terms' => 'Size tolerance follows factory standards. Goods are packed on export pallets.',
            'is_indent' => $indent,
            'indent_estimate' => $indent ? '2–3 weeks (waiting for rubber compound)' : null,
        ] + $destination);
        $order->trade_term = $order->shipment_mode->tradeTerm();
        $order->currency = $order->shipment_mode->currency();
        $order->items()->createMany($items->all());
        $order->forceFill(['created_at' => $at, 'updated_at' => $at])->save();

        $inquiry->forceFill(['status' => InquiryStatus::Dikonversi])->save();
        InquiryStatusHistory::record($inquiry, InquiryStatus::Ditindaklanjuti, InquiryStatus::Dikonversi, $this->marketing, 'Dikonversi menjadi pesanan '.$order->order_number.'.', $at);

        $t = $at;
        $current = null;
        $log = function (OrderStatus $to, ?User $by, string $note, array $attrs = []) use ($order, &$t, &$current) {
            $order->forceFill($attrs + ['status' => $to, 'updated_at' => $t])->save();
            $order->histories()->create(['from_status' => $current, 'status' => $to, 'note' => $note, 'user_id' => $by?->id, 'created_at' => $t]);
            $current = $to;
        };
        $reached = fn (OrderStatus $s) => $final === $s;

        $log(OrderStatus::MenungguKonfirmasi, $this->marketing, 'Pesanan dibuat dari inquiry '.$inquiry->inquiry_number.($indent ? ' (indent).' : '.'));
        if ($reached(OrderStatus::MenungguKonfirmasi)) {
            return;
        }

        if ($reached(OrderStatus::Dibatalkan)) {
            $t = $t->addDay();
            $reason = 'The customer postponed the project and will ask for a new quote next month (via WhatsApp).';
            $log(OrderStatus::Dibatalkan, $this->marketing, 'Dibatalkan: '.$reason, ['cancelled_at' => $t, 'cancel_reason' => $reason, 'cancelled_by' => $this->marketing->id]);

            return;
        }

        $t = $t->addHours(5);
        $log(OrderStatus::Terkonfirmasi, $this->member, 'Pesanan dikonfirmasi member.', ['confirmed_at' => $t]);
        if ($reached(OrderStatus::Terkonfirmasi)) {
            return;
        }

        $t = $t->addHours(2);
        $due = $t->addDays(7)->toDateString();
        $log(OrderStatus::MenungguPembayaran, $this->marketing, 'Tagihan '.$order->money($order->total).' diterbitkan.', [
            'payment_status' => PaymentStatus::BelumDibayar,
            'payment_due_date' => $due,
            'payment_terms' => 'Full payment by bank transfer before production starts.',
            'fulfillment_terms' => $indent
                ? 'Production starts once the material arrives (about 2–3 weeks), then takes 10 business days.'
                : 'Production takes 10–14 business days after payment is confirmed.',
            'invoice_issued_at' => $t,
        ]);
        if ($payment === PaymentStatus::BelumDibayar) {
            return;
        }

        $t = $t->addDay()->setTime(10, 15);
        $order->forceFill([
            'payment_proof_path' => 'demo/bukti-transfer-demo.svg',
            'payment_sender_name' => $this->member->company,
            'payment_transfer_date' => $t->toDateString(),
            'payment_uploaded_at' => $t,
            'payment_status' => PaymentStatus::MenungguVerifikasi,
        ])->save();
        $order->histories()->create(['from_status' => $current, 'status' => $current, 'note' => 'Bukti pembayaran diunggah member — menunggu verifikasi.', 'user_id' => $this->member->id, 'created_at' => $t]);
        if ($payment === PaymentStatus::MenungguVerifikasi) {
            return;
        }

        $t = $t->addHours(3);
        $log(OrderStatus::PembayaranTerkonfirmasi, $this->marketing, 'Bukti pembayaran diverifikasi.', [
            'payment_status' => PaymentStatus::Terverifikasi,
            'payment_verified_at' => $t,
            'payment_verified_by' => $this->marketing->id,
        ]);
        if ($reached(OrderStatus::PembayaranTerkonfirmasi)) {
            return;
        }

        $t = $t->addDay()->setTime(8, 0);
        $log(OrderStatus::DalamProduksi, $this->gudang, 'Pesanan masuk produksi / persiapan barang.', ['production_started_at' => $t]);
        if ($reached(OrderStatus::DalamProduksi)) {
            return;
        }

        $t = $t->addDays(5)->setTime(15, 0);
        $log(OrderStatus::SiapDikirim, $this->gudang, 'Barang siap dikirim. Packed and passed QC.', ['ready_at' => $t, 'ready_by' => $this->gudang->id]);
        if ($reached(OrderStatus::SiapDikirim)) {
            return;
        }

        $t = $t->addDay()->setTime(8, 30);
        $sea = $order->shipment_mode === ShipmentMode::Laut;
        [$carrier, $document, $number] = $sea
            ? ['Sample Shipping Line — MV Demo V.012', 'B/L', sprintf('DEMO-BL-%04d', $seq)]
            : ['Sample Airlines — DM 874', 'AWB', sprintf('000-DEMO-%04d', $seq)];
        [$days, $stops] = $this->journey($order);
        $log(OrderStatus::DalamPengiriman, $this->marketing, "Dikirim via {$carrier}, {$document} {$number}.", [
            'courier' => $carrier, 'tracking_number' => $number, 'shipped_at' => $t,
            'container_number' => $sea ? 'DEMO 123456-7' : null,
            'estimated_arrival' => $t->addDays($days)->toDateString(),
        ]);
        // Pesanan yang masih di jalan baru sampai kapal / pesawat; yang sudah diterima melewati seluruh titik.
        $order->shipmentUpdates()->createMany(collect($stops)->take($reached(OrderStatus::DalamPengiriman) ? 2 : 4)->map(fn (array $stop, int $i) => [
            'stage' => $order->shipment_mode->updatableStages()[$i], 'location' => $stop[0], 'happened_at' => $t->addHours($stop[1]), 'user_id' => $this->marketing->id,
        ])->all());
        if ($reached(OrderStatus::DalamPengiriman)) {
            return;
        }

        $t = $t->addDays($days)->setTime(11, 20);
        $log(OrderStatus::Diterima, $this->marketing, 'Barang diterima oleh Nguyen Van An (Warehouse).', [
            'delivered_at' => $t,
            'pod_receiver_name' => 'Nguyen Van An (Warehouse)',
            'pod_photo_path' => 'demo/surat-jalan-demo.svg',
            'pod_notes' => 'All goods received complete and in good condition. Delivery receipt signed and stamped.',
        ]);
        if ($reached(OrderStatus::Diterima)) {
            return;
        }

        $t = $t->addDay()->setTime(9, 0);
        $log(OrderStatus::Selesai, $this->marketing, 'Pesanan ditutup.', ['completed_at' => $t]);
    }

    /** @return array{0: int, 1: list<array{0: string, 1: int}>} lama perjalanan (hari) dan [lokasi, jam sejak berangkat] tiap titik */
    private function journey(Order $order): array
    {
        [$port, $airport] = ['Tanjung Priok Port, Jakarta', 'Soekarno-Hatta Airport, Tangerang'];

        return match ([$order->destination_country, $order->shipment_mode]) {
            ['VN', ShipmentMode::Laut] => [8, [[$port, 5], ['South China Sea, bound for Ho Chi Minh City', 60], ['Cat Lai Port, Ho Chi Minh City', 150], ['On the way to Binh Duong', 191]]],
            ['VN', ShipmentMode::Udara] => [4, [[$airport, 3], ['Bound for Ho Chi Minh City', 20], ['Tan Son Nhat Airport, Ho Chi Minh City', 24], ['On the way to Binh Duong', 95]]],
            ['DE', ShipmentMode::Laut] => [35, [[$port, 5], ['Malacca Strait, bound for Hamburg', 96]]],
            ['JP', ShipmentMode::Udara] => [6, [[$airport, 3], ['Bound for Narita, Tokyo', 20]]],
        };
    }

    /**
     * @param  list<array{0:int,1:int}>  $lines  [indeks produk, jumlah]
     */
    private function makeInquiry(CarbonImmutable $at, array $lines, InquiryStatus $status, string $number, VerificationResult $result = VerificationResult::Tersedia): Inquiry
    {
        $items = collect($lines)->values()->map(function (array $line, int $i) {
            $product = $this->product($line[0]);

            return new InquiryItem([
                'product_id' => $product->id,
                'product_name' => $product->name,
                'is_custom' => false,
                'quantity' => $line[1],
                'unit' => $product->orderUnit(),
                'size' => $product->productVariants->first()?->value,
                'variant' => $product->productVariants->get(1)?->value,
                'sort_order' => $i,
            ]);
        });

        $inquiry = new Inquiry([
            'inquiry_number' => $number,
            'name' => $this->member->name,
            'company' => $this->member->company,
            'phone' => $this->member->phone,
            'email' => $this->member->email,
            'user_id' => $this->member->id,
            'status' => $status,
        ]);
        $inquiry->fillSummaryFromItems($items);
        $inquiry->save();
        $inquiry->items()->saveMany($items);
        $inquiry->setRelation('items', $items);
        $inquiry->forceFill(['created_at' => $at, 'updated_at' => $at, 'whatsapp_url' => $inquiry->buildWhatsAppMessage()])->save();

        InquiryStatusHistory::record($inquiry, null, InquiryStatus::Baru, $this->member, 'Letter of Interest dikirim dari Daftar Permintaan.', $at);
        if ($status === InquiryStatus::Baru) {
            return $inquiry;
        }

        $vr = $inquiry->verificationRequests()->create([
            'requested_by' => $this->marketing->id,
            'requested_at' => $at->addHour(),
            'request_notes' => 'Customer member, mohon cek stok kompon.',
        ]);
        InquiryStatusHistory::record($inquiry, InquiryStatus::Baru, InquiryStatus::MenungguVerifikasi, $this->marketing, null, $at->addHour());

        $vr->update([
            'result' => $result,
            'available_quantity' => $result === VerificationResult::Tersedia ? $inquiry->quantity : 0,
            'estimated_duration' => $result === VerificationResult::TidakTersedia ? '2–3 minggu (menunggu kedatangan kompon)' : null,
            'estimated_date' => $result === VerificationResult::TidakTersedia ? $at->addDays(18)->toDateString() : null,
            'verification_notes' => $result === VerificationResult::Tersedia ? 'Bahan tersedia di gudang.' : 'Kompon sedang kosong, sudah dipesan ke pemasok.',
            'verified_by' => $this->gudang->id,
            'verified_at' => $at->addHours(4),
        ]);
        InquiryStatusHistory::record($inquiry, InquiryStatus::MenungguVerifikasi, $result->toInquiryStatus(), $this->gudang, null, $at->addHours(4));

        if ($status === InquiryStatus::Ditindaklanjuti) {
            $inquiry->followUps()->create([
                'user_id' => $this->marketing->id,
                'contacted_at' => $at->addHours(5),
                'channel' => 'WhatsApp',
                'notes' => 'Hasil verifikasi dan harga disampaikan; customer setuju melanjutkan pesanan.',
            ]);
            InquiryStatusHistory::record($inquiry, $result->toInquiryStatus(), InquiryStatus::Ditindaklanjuti, $this->marketing, null, $at->addHours(5));
        }

        $inquiry->forceFill(['status' => $status])->save();

        return $inquiry;
    }

    private function product(int $index): Product
    {
        return $this->products->get($index % $this->products->count())->loadMissing('productVariants');
    }
}
