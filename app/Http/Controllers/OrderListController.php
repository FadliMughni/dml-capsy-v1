<?php

namespace App\Http\Controllers;

use App\Enums\InquiryStatus;
use App\Http\Requests\StoreOrderListRequest;
use App\Models\CompanyProfile;
use App\Models\Inquiry;
use App\Models\InquiryItem;
use App\Models\InquiryStatusHistory;
use App\Models\Product;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Daftar Permintaan (Letter of Interest) — revisi dosen: pemesanan multi-produk langsung dari katalog,
 * data kontak opsional, WhatsApp sebagai satu-satunya jalur komunikasi lanjutan.
 * Isi daftar disimpan di browser (localStorage); server hanya menerima kiriman final,
 * menyimpannya sebagai inquiry berstatus "Baru", lalu mengembalikan tautan wa.me.
 */
class OrderListController extends Controller
{
    public function index(): View
    {
        return view('pages.order-list', [
            'units' => InquiryItem::UNITS,
            // Aturan jumlah terbaru: daftar yang tersimpan lama di browser ikut disesuaikan.
            'minimums' => Product::active()->get(['id', 'min_order'])->mapWithKeys(fn (Product $p) => [$p->id => $p->minimumPayload()]),
            'salesWhatsApp' => CompanyProfile::current()->whatsappNumber(),
            // Member yang login: kolom kontak terisi otomatis dan LOI tersimpan di Member Portal.
            'member' => auth()->user()?->isMember() ? auth()->user() : null,
        ]);
    }

    public function store(StoreOrderListRequest $request): JsonResponse
    {
        $data = $request->validated();

        $products = Product::active()
            ->whereIn('id', collect($data['items'])->pluck('product_id')->filter())
            ->get(['id', 'name', 'min_order'])
            ->keyBy('id');

        // Nama produk katalog diambil dari database, bukan dari browser.
        $items = collect($data['items'])->values()->map(function (array $row, int $i) use ($products) {
            $product = isset($row['product_id']) ? $products->get($row['product_id']) : null;

            return new InquiryItem([
                'product_id' => $product?->id,
                'product_name' => $product?->name ?? trim($row['name']),
                'is_custom' => $product === null,
                'quantity' => (int) $row['quantity'],
                'unit' => $row['unit'] ?? $product?->orderUnit() ?? 'Pcs',
                'size' => $this->clean($row['size'] ?? null),
                'variant' => $this->clean($row['variant'] ?? null),
                'notes' => $this->clean($row['notes'] ?? null),
                'sort_order' => $i,
            ]);
        });

        $salesPhone = CompanyProfile::current()->whatsappNumber();

        // Member yang sedang login: LOI ditautkan ke akunnya (muncul di Member Portal),
        // dan data kontak yang dikosongkan diisi dari profil member.
        $member = $request->user()?->isMember() ? $request->user() : null;

        $inquiry = $this->saveWithUniqueNumber(function (string $number) use ($data, $items, $salesPhone, $member) {
            $inquiry = new Inquiry([
                'inquiry_number' => $number,
                'name' => $this->clean($data['name'] ?? null) ?? $member?->name,
                'company' => $this->clean($data['company'] ?? null) ?? $member?->company,
                'email' => $this->clean($data['email'] ?? null) ?? $member?->email,
                'phone' => $member?->phone,
                'user_id' => $member?->id,
                'status' => InquiryStatus::Baru,
            ]);
            $inquiry->fillSummaryFromItems($items);
            $inquiry->save();
            $inquiry->items()->saveMany($items);
            $inquiry->setRelation('items', $items);

            $inquiry->update(['whatsapp_url' => $inquiry->buildWhatsAppMessage($salesPhone)]);

            // FR-32: riwayat status sejak inquiry (LOI) dibuat.
            InquiryStatusHistory::record($inquiry, null, InquiryStatus::Baru, $member, 'Letter of Interest dikirim dari Daftar Permintaan ('.$items->count().' produk).');

            return $inquiry;
        });

        return response()->json([
            'number' => $inquiry->inquiry_number,
            'whatsapp_url' => $inquiry->whatsapp_url,
            'confirmation_url' => route('order-list.sent', $inquiry->inquiry_number),
        ], 201);
    }

    /** Halaman konfirmasi: nomor LOI + tombol buka WhatsApp lagi. */
    public function sent(string $number): View
    {
        $inquiry = Inquiry::with('items')->where('inquiry_number', $number)->firstOrFail();

        return view('pages.order-sent', compact('inquiry'));
    }

    /** Nomor LOI urut per hari; ulangi bila bentrok dengan kiriman lain di detik yang sama. */
    private function saveWithUniqueNumber(callable $save): Inquiry
    {
        for ($attempt = 1; ; $attempt++) {
            try {
                return DB::transaction(fn () => $save(Inquiry::generateLoiNumber()));
            } catch (QueryException $e) {
                if ($attempt >= 3 || ! str_contains(strtolower($e->getMessage()), 'unique')) {
                    throw $e;
                }
            }
        }
    }

    private function clean(?string $value): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }
}
