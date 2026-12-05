<?php

namespace App\Http\Controllers;

use App\Models\CompanyProfile;
use App\Models\Product;

class CompanyController extends Controller
{
    /**
     * Beranda: pengantar singkat (hero, keunggulan, produk unggulan, CTA ke katalog).
     * Konten dibaca dari database (PBI 24).
     */
    public function index()
    {
        $featuredProducts = Product::active()
            ->with(['category', 'primaryImage', 'productVariants'])
            ->where('is_featured', true)
            ->take(6)
            ->get();

        $companyProfile = CompanyProfile::current();
        $stats = $companyProfile->statItems();
        $activeProductCount = Product::active()->count();

        return view('pages.home', compact('featuredProducts', 'stats', 'companyProfile', 'activeProductCount'));
    }

    /** Profil Perusahaan & fasilitas produksi (PBI 04). */
    public function about()
    {
        return view('pages.about', ['companyProfile' => CompanyProfile::current()]);
    }

    /** Kontak: info perusahaan + peta + WhatsApp. Tanpa formulir. */
    public function contact()
    {
        return view('pages.contact', ['companyProfile' => CompanyProfile::current()]);
    }

    /** Member Portal (pelacakan pesanan) belum tersedia; halaman informasi sementara. */
    public function memberPortal()
    {
        return view('pages.member-portal');
    }
}
