<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\ProductCategory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CompanyWebsiteTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    /** PBI 04 - Akses Company Profile Tanpa Login */
    public function test_guest_can_access_home_and_company_profile_without_login(): void
    {
        $response = $this->get('/');
        $response->assertOk();
        $response->assertSee('DUTA RUBBER');
        $response->assertSee('PT DUTA MITRA LUHUR');
        $response->assertSee('MATERIAL KARET BERKUALITAS UNTUK');
        $response->assertSee('SEGALA KEBUTUHAN INDUSTRI');
        $response->assertSee('500+');
        $response->assertSee('15+ Thn');

        $this->get(route('about'))->assertOk()->assertSee('PT Duta Mitra Luhur');
        $this->get(route('contact'))->assertOk()->assertSee('Hubungi PT Duta Mitra Luhur')->assertSee('Buka Formulir Inquiry Online Resmi');
        $this->get(route('member.portal'))->assertOk()->assertSee('Member Portal');
    }

    /** Navigasi utama sesuai laporan: Beranda, Katalog, Spesifikasi Teknis, Profil, Kontak & Penawaran + CTA Tanya Ketersediaan. */
    public function test_main_navigation_matches_report(): void
    {
        $response = $this->get('/');
        $response->assertSeeInOrder(['Beranda', 'Katalog Produk', 'Spesifikasi Teknis', 'Profil Perusahaan', 'Kontak &amp; Penawaran'], false);
        $response->assertSee(route('inquiry.create'), false);
        $response->assertSee('Member Portal');
        $response->assertDontSee('Daftar Permintaan');
    }

    /** FR-01 - Beranda: CTA Tanya Ketersediaan (Tanya Stok/RFQ) dan Hubungi Kami. */
    public function test_home_has_inquiry_and_contact_cta(): void
    {
        $this->get('/')->assertOk()
            ->assertSee('Jelajahi Katalog Lengkap')
            ->assertSee('Tanya Stok / RFQ')
            ->assertSee('Hubungi Kami')
            ->assertSee('Tanya Ketersediaan');
    }

    /** FR-03, FR-04 - Katalog (termasuk SIR & bahan baku) dan detail produk dengan tombol Tanya Ketersediaan */
    public function test_guest_can_view_catalog_and_detail_with_inquiry_button(): void
    {
        $response = $this->get('/katalog');
        $response->assertOk();
        $response->assertSee('Katalog Produk Karet Industri');
        $response->assertSee('Standard Indonesian Rubber (SIR)');
        $response->assertSee('Bahan Baku &amp; Kimia Karet', false);
        $response->assertSee('Tanya Ketersediaan');

        $product = Product::first();
        $detail = $this->get('/katalog/'.$product->slug);
        $detail->assertOk();
        $detail->assertSee($product->name);
        $detail->assertSee('Spesifikasi teknis');
        $detail->assertSee('Ukuran & varian tersedia');
        $detail->assertSee('action="'.route('inquiry.create').'"', false);
    }

    /** Halaman Spesifikasi Teknis: tabel perbandingan polimer + konsultasi formula kompon (RFQ). */
    public function test_technical_specs_page(): void
    {
        $this->get(route('specs'))->assertOk()
            ->assertSee('Matriks Perbandingan Karakteristik Polimer')
            ->assertSee('NBR (Nitrile)')
            ->assertSee('Konsultasikan Formula Kompon (RFQ)');
    }

    /** PBI 06 - Pencarian, kategori, dan filter material yang bisa dikombinasikan */
    public function test_product_search_category_and_material_filters_combine(): void
    {
        $this->get('/katalog?q=Retro')->assertOk()->assertSee('Rubber Outsole Retro Sneakers');

        $category = ProductCategory::where('slug', 'rubber-soles')->first();
        $this->get('/katalog?kategori='.$category->slug.'#produk')
            ->assertSee('Vulcanized Sneaker Rubber Outsole White')
            ->assertDontSee('Heavy-Duty Rubber Mudguard (Karpet Lumpur');

        // EPDM saja: seal (NBR/EPDM/Neoprene) & plug (EPDM/SBR) tampil, sol sepatu tidak.
        $epdm = $this->get('/katalog?material[]=epdm');
        $epdm->assertSee('Molded Industrial Plug Rubber &amp; Stopper', false);
        $epdm->assertDontSee('Vulcanized Sneaker Rubber Outsole White');

        // Kombinasi kategori + material.
        $this->get('/katalog?kategori=rubber-soles&material[]=nr')
            ->assertSee('Rubber Outsole Retro Sneakers')
            ->assertDontSee('Vulcanized Sneaker Rubber Outsole White');

        // Filter lama (?material=NBR) tetap diterima.
        $this->get('/katalog?material=NBR')->assertOk()->assertSee('Industrial Heavy-Duty Rubber Seals');

        // Kompon khusus = material tanpa polimer standar.
        $this->get('/katalog?material[]=khusus')
            ->assertSee('Cylindrical Rubber Hole Plug')
            ->assertDontSee('Industrial Heavy-Duty Rubber Seals');
    }

    /** Tautan lama tetap berfungsi. */
    public function test_legacy_links_redirect(): void
    {
        $this->get('/daftar-permintaan')->assertStatus(301)->assertRedirect('/tanya-ketersediaan');
        $this->get('/penawaran')->assertStatus(301)->assertRedirect('/tanya-ketersediaan');
        $this->get('/tentang-pabrik')->assertStatus(301)->assertRedirect('/profil-perusahaan');
        $this->get('/inquiry/sukses/INQ-1')->assertStatus(301)->assertRedirect(route('inquiry.sent', 'INQ-1'));
    }
}
