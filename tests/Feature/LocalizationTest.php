<?php

namespace Tests\Feature;

use App\Http\Controllers\ProductController;
use App\Models\InquiryItem;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use App\Support\JsTranslations;
use App\Support\Locales;
use App\Support\MaterialGuide;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Pilihan bahasa website publik (ID / EN / 中文 / RU) dan kelengkapan terjemahan. */
class LocalizationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_default_language_is_indonesian(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('<html lang="id"', false)
            ->assertSee('Jelajahi Katalog Lengkap')
            ->assertSee('Pengaturan')
            ->assertSee('data-theme-choice="light"', false)
            ->assertSee('Mode tampilan');
    }

    public function test_switching_language_stores_choice_and_redirects_back(): void
    {
        $this->from(route('catalog.index'))
            ->get(route('locale.switch', 'en'))
            ->assertRedirect(route('catalog.index'))
            ->assertSessionHas(Locales::SESSION_KEY, 'en')
            ->assertCookie(Locales::COOKIE, 'en');

        $this->get(route('catalog.index'))
            ->assertOk()
            ->assertSee('<html lang="en"', false)
            ->assertSee('Industrial Rubber Product Catalog')
            ->assertSee('Product Catalog')
            ->assertDontSee('Katalog Produk Karet Industri');
    }

    public function test_switch_ignores_external_referrer(): void
    {
        $this->from('https://contoh-luar.test/halaman')
            ->get(route('locale.switch', 'ru'))
            ->assertRedirect(route('home'));
    }

    public function test_unsupported_language_returns_404(): void
    {
        $this->get('/bahasa/fr')->assertNotFound();
    }

    public function test_language_cookie_is_remembered_without_session(): void
    {
        $this->withCookie(Locales::COOKIE, 'zh')
            ->get(route('home'))
            ->assertOk()
            ->assertSee('<html lang="zh-CN"', false)
            ->assertSee('浏览完整产品目录');
    }

    public function test_every_public_page_renders_in_every_language(): void
    {
        $product = Product::active()->firstOrFail();

        foreach (array_keys(Locales::SUPPORTED) as $locale) {
            $this->withSession([Locales::SESSION_KEY => $locale]);

            foreach ([
                route('home'),
                route('catalog.index'),
                route('catalog.show', $product->slug),
                route('about'),
                route('contact'),
                route('order-list.index'),
                route('login'),
            ] as $url) {
                $this->get($url)->assertOk()->assertSee('lang="'.Locales::htmlLang($locale).'"', false);
            }
        }
    }

    public function test_javascript_texts_follow_active_language(): void
    {
        $this->withSession([Locales::SESSION_KEY => 'ru'])
            ->get(route('order-list.index'))
            ->assertOk()
            ->assertSee('window.DML_LANG', false)
            ->assertSee(json_encode('Список запроса очищен.', JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT), false);
    }

    public function test_order_validation_messages_follow_active_language(): void
    {
        $this->withSession([Locales::SESSION_KEY => 'en'])
            ->postJson(route('order-list.store'), ['items' => []])
            ->assertUnprocessable()
            ->assertJsonFragment(['The Request List is empty. Add at least one product.']);
    }

    public function test_backoffice_stays_in_indonesian(): void
    {
        $this->withSession([Locales::SESSION_KEY => 'en'])
            ->actingAs(User::factory()->marketing()->create())
            ->get(route('backoffice.marketing.dashboard'))
            ->assertOk();

        $this->assertSame('id', app()->getLocale());
    }

    public function test_every_translation_key_exists_in_every_language(): void
    {
        $keys = $this->usedKeys();
        $this->assertGreaterThan(200, count($keys));

        foreach (['en', 'zh', 'ru'] as $locale) {
            $dictionary = json_decode(file_get_contents(lang_path("$locale.json")), true, flags: JSON_THROW_ON_ERROR);

            $missing = array_values(array_diff($keys, array_keys($dictionary)));
            $this->assertSame([], $missing, "Terjemahan $locale belum lengkap.");

            foreach ($keys as $key) {
                preg_match_all('/:[a-z]+/', $key, $placeholders);
                foreach ($placeholders[0] as $placeholder) {
                    $this->assertStringContainsString($placeholder, $dictionary[$key], "Placeholder $placeholder hilang di $locale: $key");
                }
            }
        }
    }

    /** @return list<string> semua kunci __('…') di halaman publik + teks dinamis yang diterjemahkan. */
    private function usedKeys(): array
    {
        $files = array_merge(
            glob(resource_path('views/pages/*.blade.php')),
            glob(resource_path('views/pages/partials/*.blade.php')),
            glob(resource_path('views/components/*.blade.php')),
            [resource_path('views/layouts/app.blade.php'), app_path('Support/MaterialGuide.php'), app_path('Http/Requests/StoreOrderListRequest.php'),
                app_path('Http/Requests/Auth/LoginRequest.php'), app_path('Http/Controllers/Auth/LoginController.php')],
        );

        $keys = [];
        foreach ($files as $file) {
            preg_match_all("/__\\('((?:[^'\\\\]|\\\\.)*)'/u", file_get_contents($file), $matches);
            foreach ($matches[1] as $key) {
                $keys[] = str_replace(["\\'", '\\\\'], ["'", '\\'], $key);
            }
        }

        return array_values(array_unique(array_merge(
            $keys,
            JsTranslations::KEYS,
            array_values(ProductController::SORTS),
            array_values(MaterialGuide::LEVELS),
            array_values(ProductVariant::TYPES),
            InquiryItem::UNITS,
            array_column(MaterialGuide::all(), 'applications'),
        )));
    }
}
