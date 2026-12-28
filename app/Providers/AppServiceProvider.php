<?php

namespace App\Providers;

use App\Models\CompanyProfile;
use App\Models\ProductCategory;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Vercel selalu melayani lewat HTTPS (variabel VERCEL=1 diset otomatis oleh Vercel).
        if (env('VERCEL')) {
            URL::forceScheme('https');
        }

        // Member Portal baru diterjemahkan ke Inggris: teks yang belum ada di zh/ru memakai versi Inggris, bukan Indonesia.
        Lang::handleMissingKeysUsing(fn (string $key, array $replace, ?string $locale) => in_array($locale ?? app()->getLocale(), ['zh', 'ru'], true)
            ? Lang::get($key, [], 'en')
            : $key);

        // Layout publik membaca kontak & kategori dari database (PBI 24).
        // Halaman yang sudah mengirim $companyProfile tidak memicu query tambahan.
        View::composer('layouts.app', function ($view) {
            if (! $view->offsetExists('companyProfile')) {
                $view->with('companyProfile', CompanyProfile::current());
            }

            $view->with('footerCategories', ProductCategory::query()
                ->whereHas('products', fn ($q) => $q->active())
                ->orderBy('name')
                ->get(['name', 'slug']));
        });
    }
}
