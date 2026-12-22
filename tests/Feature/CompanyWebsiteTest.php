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
        $this->get(route('contact'))->assertOk()->assertSee('Hubungi Kami')->assertDontSee('<form', false)
            // Peta menandai titik resmi perusahaan (Pergudangan Sentra Bitung C7).
            ->assertSee('maps?q='.rawurlencode('-6.2190922,106.5669976').'&amp;z=17&amp;output=embed', false)
            ->assertSee('href="https://maps.app.goo.gl/4jdvmgR6J7x3YQPj9"', false);
        $this->get(route('login'))->assertOk()->assertSee('Login');
    }

    /** Navigasi utama sesuai revisi: Beranda, Katalog, Profil, Kontak, Daftar Permintaan, Login. */
    public function test_main_navigation_has_revised_items(): void
    {
        $response = $this->get('/');
        $response->assertSeeInOrder(['Beranda', 'Katalog Produk', 'Profil Perusahaan', 'Kontak']);
        $response->assertSee('Daftar Permintaan');
        $response->assertSee('data-order-count', false);
        $response->assertSee('Login');
        $response->assertDontSee('Login Staf');
        $response->assertDontSee('Spesifikasi Teknis');
    }

    /** Beranda hanya punya satu CTA utama (ke katalog); wording lama RFQ/Tanya Stok hilang. */
    public function test_home_has_single_primary_cta_and_no_legacy_wording(): void
    {
        $response = $this->get('/');
        $response->assertSee('Jelajahi Katalog Lengkap');
        $response->assertSee('+ Tambah ke Daftar Permintaan');

        foreach (['Tanya Ketersediaan', 'Tanya Stok', 'RFQ', 'Formulir Inquiry', 'Konsultasikan Formula Kompon'] as $legacy) {
            $response->assertDontSee($legacy);
        }
    }

    /** PBI 05 - Katalog + panduan material, dan detail produk */
    public function test_guest_can_view_catalog_with_material_guide_and_detail(): void
    {
        $response = $this->get('/katalog');
        $response->assertOk();
        $response->assertSee('Katalog Produk Karet Industri');
        $response->assertSee('id="panduan-material"', false);
        $response->assertSee('NBR (Nitrile)');
        $response->assertSee('+ Tambah ke Daftar Permintaan');
        $response->assertDontSee('Tanya Ketersediaan');

        $product = Product::first();
        $detail = $this->get('/katalog/'.$product->slug);
        $detail->assertOk();
        $detail->assertSee($product->name);
        $detail->assertSee('Spesifikasi teknis');
        $detail->assertSee('Ukuran & varian tersedia');
        $detail->assertSee('+ Tambah ke Daftar Permintaan');
        $detail->assertSee('Ajukan Pemesanan Sekarang');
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

    /** Halaman yang digabung/dihapus diarahkan ke penggantinya — tidak ada tautan mati. */
    public function test_removed_pages_redirect_to_their_replacements(): void
    {
        $this->get('/spesifikasi-teknis')->assertStatus(301)->assertRedirect('/katalog#panduan-material');
        $this->get('/tanya-ketersediaan')->assertStatus(301)->assertRedirect('/daftar-permintaan');
        $this->get('/tanya-ketersediaan?product_id=1')->assertStatus(301);
        $this->get('/penawaran')->assertStatus(301)->assertRedirect('/daftar-permintaan');
        $this->get('/tentang-pabrik')->assertStatus(301)->assertRedirect('/profil-perusahaan');
        $this->get('/inquiry/sukses/INQ-1')->assertStatus(301)->assertRedirect(route('order-list.sent', 'INQ-1'));
    }

    public function test_order_list_page_renders_without_login(): void
    {
        $this->get(route('order-list.index'))
            ->assertOk()
            ->assertSee('Daftar Permintaan')
            ->assertSee('Ajukan Permintaan via WhatsApp')
            ->assertSee('Sertakan nama &amp; perusahaan', false)
            ->assertDontSee('sendDialog', false)
            ->assertSee('+ Tambah produk custom');
    }
}
