<?php

namespace Database\Seeders;

use App\Enums\InquiryStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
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
 * Data demo alur pesanan sesuai Tabel 2 laporan untuk akun member@dml.test:
 * satu pesanan di (hampir) setiap status + inquiry yang belum dikonversi.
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

        $address = "Kawasan Industri Jababeka II, Jl. Industri Selatan 5 Blok RR No. 3\nCikarang, Bekasi, Jawa Barat 17530";

        $scenarios = [
            // [hari lalu, status akhir, status pembayaran khusus, [[indeks produk, jumlah, harga]], ongkir, indent]
            [70, OrderStatus::Selesai, null, [[0, 800, 28500], [1, 400, 31000]], 450000, false],
            [40, OrderStatus::Selesai, null, [[2, 1500, 9500]], 275000, false],
            [26, OrderStatus::Dibatalkan, null, [[3, 60, 185000]], 350000, false],
            [18, OrderStatus::Diterima, null, [[5, 700, 12500]], 250000, false],
            [14, OrderStatus::DalamPengiriman, null, [[4, 300, 42000], [5, 300, 12500]], 300000, false],
            [11, OrderStatus::SiapDikirim, null, [[8, 120, 165000]], 400000, false],
            [9, OrderStatus::DalamProduksi, null, [[6, 1000, 11000]], 0, true],
            [6, OrderStatus::PembayaranTerkonfirmasi, null, [[9, 50, 210000]], 200000, false],
            [5, OrderStatus::MenungguPembayaran, PaymentStatus::MenungguVerifikasi, [[7, 250, 64500]], 225000, false],
            [4, OrderStatus::MenungguPembayaran, PaymentStatus::BelumDibayar, [[1, 600, 30500]], 250000, false],
            [2, OrderStatus::Terkonfirmasi, null, [[2, 800, 9500]], 150000, false],
            [1, OrderStatus::MenungguKonfirmasi, null, [[0, 1200, 27500], [2, 500, 9500], [5, 200, 12500]], 400000, false],
        ];

        foreach ($scenarios as $n => [$daysAgo, $final, $payment, $lines, $shipping, $indent]) {
            $this->makeOrder($n + 1, CarbonImmutable::now()->subDays($daysAgo)->setTime(9, 30), $final, $payment, $lines, $shipping, $indent, $address);
        }

        // Inquiry member yang sudah diverifikasi Gudang → Marketing bisa langsung "Konversi menjadi Pesanan".
        $this->makeInquiry(CarbonImmutable::now()->subHours(20), [[3, 40], [7, 120]], InquiryStatus::Ditindaklanjuti, 'INQ-DEMO-M01');
        // Bahan tidak tersedia → konversi hanya sebagai indent (FR-19).
        $this->makeInquiry(CarbonImmutable::now()->subHours(10), [[4, 900]], InquiryStatus::TidakTersedia, 'INQ-DEMO-M02', VerificationResult::TidakTersedia);
        // Inquiry baru → tampil "Inquiry Baru" di Member Portal.
        $this->makeInquiry(CarbonImmutable::now()->subHours(3), [[6, 2500]], InquiryStatus::Baru, 'INQ-DEMO-M03');
    }

    private function makeOrder(int $seq, CarbonImmutable $at, OrderStatus $final, ?PaymentStatus $payment, array $lines, int $shipping, bool $indent, string $address): void
    {
        $inquiry = $this->makeInquiry($at->subDays(2), array_map(fn ($l) => [$l[0], $l[1]], $lines), InquiryStatus::Ditindaklanjuti,
            sprintf('INQ-DEMO-%02d', $seq), $indent ? VerificationResult::TidakTersedia : VerificationResult::Tersedia);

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

        $order = Order::create([
            'order_number' => 'PO-'.$at->format('Ymd').'-'.str_pad((string) $seq, 4, '0', STR_PAD_LEFT),
            'user_id' => $this->member->id,
            'inquiry_id' => $inquiry->id,
            'created_by' => $this->marketing->id,
            'status' => OrderStatus::MenungguKonfirmasi,
            'payment_status' => PaymentStatus::BelumDitagihkan,
            'subtotal' => $subtotal,
            'shipping_cost' => $shipping,
            'total' => $subtotal + $shipping,
            'shipping_address' => $address,
            'terms' => 'Harga sudah termasuk PPN 11%. Toleransi ukuran sesuai standar pabrik.',
            'is_indent' => $indent,
            'indent_estimate' => $indent ? '2–3 minggu (menunggu kedatangan kompon)' : null,
        ]);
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
            $reason = 'Customer menunda proyek dan meminta penawaran ulang bulan depan (via WhatsApp).';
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
        $log(OrderStatus::MenungguPembayaran, $this->marketing, 'Tagihan '.Order::rupiah($order->total).' diterbitkan.', [
            'payment_status' => PaymentStatus::BelumDibayar,
            'payment_due_date' => $due,
            'payment_terms' => 'Pembayaran penuh via transfer sebelum produksi dimulai.',
            'fulfillment_terms' => $indent
                ? 'Produksi dimulai setelah bahan datang (±2–3 minggu), lalu 10 hari kerja. Dikirim dengan armada DML.'
                : 'Produksi 10–14 hari kerja setelah pembayaran terkonfirmasi. Dikirim dengan armada DML.',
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
        $log(OrderStatus::SiapDikirim, $this->gudang, 'Barang siap dikirim. Dikemas dan sudah lolos QC.', ['ready_at' => $t, 'ready_by' => $this->gudang->id]);
        if ($reached(OrderStatus::SiapDikirim)) {
            return;
        }

        $t = $t->addDay()->setTime(8, 30);
        $sj = 'SJ/DML/'.$t->format('ymd').'/'.str_pad((string) $order->id, 3, '0', STR_PAD_LEFT);
        $log(OrderStatus::DalamPengiriman, $this->marketing, "Dikirim via Armada DML, surat jalan {$sj}.", [
            'courier' => 'Armada DML', 'tracking_number' => $sj, 'shipped_at' => $t,
        ]);
        if ($reached(OrderStatus::DalamPengiriman)) {
            return;
        }

        $t = $t->addDay()->setTime(11, 20);
        $log(OrderStatus::Diterima, $this->marketing, 'Barang diterima oleh Agus Salim (Kepala Gudang).', [
            'delivered_at' => $t,
            'pod_receiver_name' => 'Agus Salim (Kepala Gudang)',
            'pod_photo_path' => 'demo/surat-jalan-demo.svg',
            'pod_notes' => 'Barang diterima lengkap dan dalam kondisi baik. Surat jalan ditandatangani & dicap perusahaan.',
        ]);
        if ($reached(OrderStatus::Diterima)) {
            return;
        }

        $t = $t->addDay()->setTime(9, 0);
        $log(OrderStatus::Selesai, $this->marketing, 'Pesanan ditutup.', ['completed_at' => $t]);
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

        InquiryStatusHistory::record($inquiry, null, InquiryStatus::Baru, $this->member, 'Inquiry dikirim melalui formulir Tanya Ketersediaan.', $at);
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
