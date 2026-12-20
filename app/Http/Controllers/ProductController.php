<?php

namespace App\Http\Controllers;

use App\Models\CompanyProfile;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Support\MaterialGuide;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    public const SORTS = [
        'latest' => 'Terbaru',
        'name_asc' => 'Nama A–Z',
        'name_desc' => 'Nama Z–A',
    ];

    /**
     * Katalog produk, pencarian & filter (PBI 02, PBI 03).
     * Filter kategori, material (bisa lebih dari satu), kata kunci, dan urutan bisa dikombinasikan.
     * Hanya produk aktif yang tampil (PBI 24).
     */
    public function index(Request $request)
    {
        $keyword = $request->string('q')->trim()->limit(100, '')->toString();
        $categorySlug = $request->string('kategori')->toString();
        $selectedMaterials = MaterialGuide::normalizeFilter($request->input('material', []));
        $sort = array_key_exists($request->input('sort'), self::SORTS) ? $request->input('sort') : 'latest';

        $query = Product::active()->with(['category', 'primaryImage', 'productVariants']);

        if ($keyword !== '') {
            $query->where(function (Builder $q) use ($keyword) {
                $q->where('name', 'like', "%{$keyword}%")
                    ->orWhere('material', 'like', "%{$keyword}%")
                    ->orWhere('short_description', 'like', "%{$keyword}%")
                    ->orWhere('standards', 'like', "%{$keyword}%");
            });
        }

        if ($categorySlug !== '') {
            $query->whereHas('category', fn (Builder $q) => $q->where('slug', $categorySlug));
        }

        if ($selectedMaterials) {
            $query->where(function (Builder $q) use ($selectedMaterials) {
                foreach ($selectedMaterials as $key) {
                    $q->orWhere(fn (Builder $sub) => $this->applyMaterialFilter($sub, $key));
                }
            });
        }

        match ($sort) {
            'name_asc' => $query->orderBy('name'),
            'name_desc' => $query->orderByDesc('name'),
            default => $query->latest()->orderByDesc('id'),
        };

        $products = $query->paginate(12)->withQueryString();
        $categories = ProductCategory::withCount(['products' => fn ($q) => $q->active()])->orderBy('name')->get();

        $materialCounts = $this->materialCounts();

        return view('pages.catalog', [
            'products' => $products,
            'categories' => $categories,
            'materialCounts' => $materialCounts,
            'selectedMaterials' => $selectedMaterials,
            'keyword' => $keyword,
            'categorySlug' => $categorySlug,
            'sort' => $sort,
            'sorts' => self::SORTS,
            'hasFilters' => $keyword !== '' || $categorySlug !== '' || $selectedMaterials !== [] || $sort !== 'latest',
        ]);
    }

    /** Halaman Spesifikasi Teknis: tabel perbandingan polimer + tombol konsultasi formula kompon (RFQ). */
    public function specs()
    {
        return view('pages.technical-specs', [
            'materials' => MaterialGuide::all(),
            'materialCounts' => $this->materialCounts(),
        ]);
    }

    /** Jumlah produk aktif per material (chip filter & tabel spesifikasi). */
    private function materialCounts(): array
    {
        $counts = array_fill_keys(MaterialGuide::filterKeys(), 0);
        foreach (Product::active()->pluck('material') as $material) {
            foreach (MaterialGuide::matchKeys($material) ?: [MaterialGuide::CUSTOM_KEY] as $key) {
                $counts[$key]++;
            }
        }

        return $counts;
    }

    /** Detail produk: spesifikasi lengkap + tombol Tanya Ketersediaan (PBI 02, PBI 04). Produk nonaktif → 404. */
    public function show($slug)
    {
        $product = Product::active()
            ->with(['category', 'images', 'productVariants'])
            ->where('slug', $slug)
            ->firstOrFail();

        $relatedProducts = Product::active()
            ->with(['category', 'primaryImage', 'productVariants'])
            ->where('category_id', $product->category_id)
            ->where('id', '!=', $product->id)
            ->take(3)
            ->get();

        $companyProfile = CompanyProfile::current();

        return view('pages.product-detail', compact('product', 'relatedProducts', 'companyProfile'));
    }

    private function applyMaterialFilter(Builder $query, string $key): void
    {
        if ($key === MaterialGuide::CUSTOM_KEY) {
            // Kompon khusus: material kosong atau tidak menyebut polimer standar mana pun.
            $query->whereNull('material')->orWhere(function (Builder $q) {
                foreach (MaterialGuide::allKeywords() as $keyword) {
                    $q->where('material', 'not like', "%{$keyword}%");
                }
            });

            return;
        }

        foreach (MaterialGuide::find($key)['keywords'] as $keyword) {
            $query->orWhere('material', 'like', "%{$keyword}%");
        }
    }
}
