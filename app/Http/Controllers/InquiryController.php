<?php

namespace App\Http\Controllers;

use App\Enums\InquiryStatus;
use App\Http\Requests\StoreInquiryRequest;
use App\Models\CompanyProfile;
use App\Models\Inquiry;
use App\Models\InquiryItem;
use App\Models\InquiryStatusHistory;
use App\Models\Product;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * UC-04 Mengisi Form Tanya Ketersediaan · UC-05 Memvalidasi & Menyimpan Inquiry · UC-06 Mengalihkan ke WhatsApp (wa.me).
 * FR-06, FR-07, FR-08 — inquiry tersimpan di basis data (status "Inquiry Baru") SEBELUM customer diarahkan ke WhatsApp.
 */
class InquiryController extends Controller
{
    /** Formulir Tanya Ketersediaan. Produk terisi otomatis bila dibuka dari katalog / detail produk. */
    public function create(Request $request): View
    {
        $selected = $request->filled('produk')
            ? Product::active()->with('productVariants')->where('slug', $request->query('produk'))->first()
            : null;

        $member = $request->user()?->isMember() ? $request->user() : null;

        return view('pages.inquiry-form', [
            'products' => Product::active()->with('category:id,name')->orderBy('name')->get(['id', 'name', 'slug', 'category_id', 'min_order']),
            'selected' => $selected,
            'prefill' => [
                'size' => $request->string('ukuran')->limit(150, '')->toString(),
                'quantity' => max(1, (int) $request->query('jumlah', 1)),
                'custom' => $request->string('produk_custom')->limit(200, '')->toString(),
            ],
            'units' => InquiryItem::UNITS,
            'member' => $member,
        ]);
    }

    public function store(StoreInquiryRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $product = isset($data['product_id']) ? Product::active()->find($data['product_id']) : null;
        $member = $request->user()?->isMember() ? $request->user() : null;
        $salesPhone = CompanyProfile::current()->whatsappNumber();

        $inquiry = $this->saveWithUniqueNumber(function (string $number) use ($data, $product, $member, $salesPhone) {
            $item = new InquiryItem([
                'product_id' => $product?->id,
                'product_name' => $product?->name ?? trim($data['product_name']),
                'is_custom' => $product === null,
                'quantity' => (int) $data['quantity'],
                'unit' => $data['unit'],
                'size' => $this->clean($data['size'] ?? null),
                'variant' => $this->clean($data['variant'] ?? null),
                'notes' => $this->clean($data['notes'] ?? null),
                'sort_order' => 0,
            ]);

            $inquiry = new Inquiry([
                'inquiry_number' => $number,
                'name' => trim($data['name']),
                'company' => $this->clean($data['company'] ?? null),
                'phone' => $data['phone'],
                'email' => $this->clean($data['email'] ?? null),
                'user_id' => $member?->id,
                'status' => InquiryStatus::Baru,
            ]);
            $inquiry->fillSummaryFromItems([$item]);
            $inquiry->save();
            $inquiry->items()->save($item);
            $inquiry->setRelation('items', collect([$item]));
            $inquiry->update(['whatsapp_url' => $inquiry->buildWhatsAppMessage($salesPhone)]);

            InquiryStatusHistory::record($inquiry, null, InquiryStatus::Baru, $member, 'Inquiry dikirim melalui formulir Tanya Ketersediaan.');

            return $inquiry;
        });

        return redirect()->route('inquiry.sent', $inquiry->inquiry_number);
    }

    /** Konfirmasi + pengalihan otomatis ke WhatsApp perusahaan (wa.me). */
    public function sent(string $number): View
    {
        $inquiry = Inquiry::with('items')->where('inquiry_number', $number)->firstOrFail();

        return view('pages.inquiry-sent', compact('inquiry'));
    }

    /** Nomor inquiry urut per hari; ulangi bila bentrok dengan kiriman lain di detik yang sama. */
    private function saveWithUniqueNumber(callable $save): Inquiry
    {
        for ($attempt = 1; ; $attempt++) {
            try {
                return DB::transaction(fn () => $save(Inquiry::generateInquiryNumber()));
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
