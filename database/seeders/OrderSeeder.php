<?php

namespace Database\Seeders;

use App\Enums\InquiryStatus;
use App\Enums\OrderStatus;
use App\Enums\UserRole;
use App\Enums\VerificationResult;
use App\Models\Inquiry;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;

/**
 * Data demo Member Portal (UC-07 s/d UC-12) untuk akun member@dml.test:
 * satu pesanan di setiap status + LOI yang belum menjadi pesanan.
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
            // [hari lalu, status akhir, indeks produk, [jumlah, harga], ongkir]
            [62, OrderStatus::Selesai, [[0, 800, 28500], [1, 400, 31000]], 450000],
            [34, OrderStatus::Selesai, [[2, 1500, 9500]], 275000],
            [21, OrderStatus::Dibatalkan, [[3, 60, 185000]], 350000],
            [12, OrderStatus::Dikirim, [[4, 300, 42000], [5, 300, 12500]], 300000],
            [8, OrderStatus::Diproses, [[6, 1000, 11000]], 0],
            [4, OrderStatus::VerifikasiPembayaran, [[7, 250, 64500]], 225000],
            [3, OrderStatus::MenungguPembayaran, [[1, 600, 30500]], 250000],
            [1, OrderStatus::MenungguKonfirmasi, [[0, 1200, 27500], [2, 500, 9500], [5, 200, 12500]], 400000],
        ];

        foreach ($scenarios as $n => [$daysAgo, $finalStatus, $lines, $shipping]) {
            $this->makeOrder($n + 1, CarbonImmutable::now()->subDays($daysAgo)->setTime(9, 30), $finalStatus, $lines, $shipping, $address);
        }

        // LOI member yang bahannya sudah dicek Gudang → Marketing bisa langsung "Buat Pesanan".
        $this->makeInquiry(CarbonImmutable::now()->subHours(20), [[3, 40], [7, 120]], InquiryStatus::Tersedia, 'LOI-DEMO-M01');
        // LOI baru dari member → tampil "Menunggu penawaran" di Member Portal.
        $this->makeInquiry(CarbonImmutable::now()->subHours(3), [[6, 2500]], InquiryStatus::Baru, 'LOI-DEMO-M02');
    }

    /**
     * @param  list<array{0:int,1:int,2:int}>  $lines  [indeks produk, jumlah, harga satuan]
     */
    private function makeOrder(int $seq, CarbonImmutable $at, OrderStatus $final, array $lines, int $shipping, string $address): void
    {
        $inquiry = $this->makeInquiry($at->subDays(2), array_map(fn ($l) => [$l[0], $l[1]], $lines), InquiryStatus::Ditindaklanjuti, sprintf('LOI-DEMO-%02d', $seq));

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
            'subtotal' => $subtotal,
            'shipping_cost' => $shipping,
            'total' => $subtotal + $shipping,
            'shipping_address' => $address,
            'terms' => "Harga sudah termasuk PPN 11%.\nLead time produksi 10–14 hari kerja setelah pembayaran diverifikasi.",
            'payment_due_date' => $at->addDays(7)->toDateString(),
        ]);
        $order->items()->createMany($items->all());
        $order->forceFill(['created_at' => $at, 'updated_at' => $at])->save();

        $t = $at;
        $log = function (OrderStatus $status, ?User $by, string $note, array $attrs = []) use ($order, &$t) {
            $order->forceFill($attrs + ['status' => $status, 'updated_at' => $t])->save();
            $order->histories()->create(['status' => $status, 'note' => $note, 'user_id' => $by?->id, 'created_at' => $t]);
        };

        $log(OrderStatus::MenungguKonfirmasi, $this->marketing, 'Penawaran harga dibuat dari permintaan '.$inquiry->inquiry_number.'.');
        if ($final === OrderStatus::MenungguKonfirmasi) {
            return;
        }

        $t = $t->addHours(5);
        if ($final === OrderStatus::Dibatalkan) {
            $reason = 'Proyek ditunda oleh klien kami, mohon penawaran ulang bulan depan.';
            $log(OrderStatus::Dibatalkan, $this->member, 'Dibatalkan member: '.$reason, ['cancelled_at' => $t, 'cancel_reason' => $reason]);

            return;
        }
        $log(OrderStatus::MenungguPembayaran, $this->member, 'Pesanan dikonfirmasi member.', ['confirmed_at' => $t]);
        if ($final === OrderStatus::MenungguPembayaran) {
            return;
        }

        $t = $t->addDay()->setTime(10, 15);
        $log(OrderStatus::VerifikasiPembayaran, $this->member, 'Bukti pembayaran diunggah member.', [
            'payment_proof_path' => 'demo/bukti-transfer-demo.svg',
            'payment_sender_name' => $this->member->company,
            'payment_transfer_date' => $t->toDateString(),
            'payment_uploaded_at' => $t,
        ]);
        if ($final === OrderStatus::VerifikasiPembayaran) {
            return;
        }

        $t = $t->addHours(3);
        $log(OrderStatus::Diproses, $this->marketing, 'Pembayaran terverifikasi. Pesanan masuk proses produksi.', [
            'payment_verified_at' => $t,
            'payment_verified_by' => $this->marketing->id,
        ]);
        if ($final === OrderStatus::Diproses) {
            return;
        }

        $t = $t->addDays(6)->setTime(14, 0);
        $tracking = 'SJ/DML/'.$t->format('ymd').'/'.str_pad((string) $order->id, 3, '0', STR_PAD_LEFT);
        $log(OrderStatus::Dikirim, $this->marketing, "Dikirim via Armada DML (resi {$tracking}).", [
            'courier' => 'Armada DML', 'tracking_number' => $tracking, 'shipped_at' => $t,
        ]);
        if ($final === OrderStatus::Dikirim) {
            return;
        }

        $t = $t->addDay()->setTime(11, 20);
        $log(OrderStatus::Selesai, $this->marketing, 'Barang diterima oleh Agus Salim (Kepala Gudang).', [
            'delivered_at' => $t,
            'pod_receiver_name' => 'Agus Salim (Kepala Gudang)',
            'pod_photo_path' => 'demo/surat-jalan-demo.svg',
            'pod_notes' => 'Barang diterima lengkap dan dalam kondisi baik. Surat jalan ditandatangani & dicap perusahaan.',
        ]);
    }

    /**
     * @param  list<array{0:int,1:int}>  $lines  [indeks produk, jumlah]
     */
    private function makeInquiry(CarbonImmutable $at, array $lines, InquiryStatus $status, string $number): Inquiry
    {
        $items = collect($lines)->values()->map(function (array $line, int $i) {
            $product = $this->product($line[0]);

            return new \App\Models\InquiryItem([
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

        if ($status === InquiryStatus::Baru) {
            return $inquiry;
        }

        $vr = $inquiry->verificationRequests()->create([
            'requested_by' => $this->marketing->id,
            'requested_at' => $at->addHour(),
            'request_notes' => 'Customer member, mohon cek stok kompon.',
        ]);
        $vr->update([
            'result' => VerificationResult::Tersedia,
            'available_quantity' => $inquiry->quantity,
            'verification_notes' => 'Bahan tersedia di gudang.',
            'verified_by' => $this->gudang->id,
            'verified_at' => $at->addHours(4),
        ]);

        if ($status === InquiryStatus::Ditindaklanjuti) {
            $inquiry->followUps()->create([
                'user_id' => $this->marketing->id,
                'contacted_at' => $at->addHours(5),
                'channel' => 'WhatsApp',
                'notes' => 'Penawaran harga dikirim lewat Member Portal.',
            ]);
        }

        return $inquiry;
    }

    private function product(int $index): Product
    {
        return $this->products->get($index % $this->products->count())->loadMissing('productVariants');
    }
}
