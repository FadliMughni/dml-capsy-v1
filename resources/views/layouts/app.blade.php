@use('App\Support\Locales')
@php $locale = app()->getLocale(); @endphp
<!DOCTYPE html>
<html lang="{{ Locales::htmlLang($locale) }}" class="dark scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', __('PT Duta Mitra Luhur - Solusi Karet Industri'))</title>
    <meta name="description" content="@yield('meta_description', __('PT Duta Mitra Luhur (Duta Rubber) adalah produsen manufaktur produk karet: rubber soles (sol sepatu), seals, plug rubber, mudguard, cover stir mobil, dan custom molded rubber.'))">

    {{-- Tema: terapkan sebelum halaman digambar agar tidak berkedip. Pilihan tersimpan di browser; bawaan mengikuti perangkat. --}}
    <script>
        (function () {
            try {
                var theme = localStorage.getItem('dml-theme');
                if (theme !== 'light' && theme !== 'dark') {
                    theme = window.matchMedia('(prefers-color-scheme: light)').matches ? 'light' : 'dark';
                }
                if (theme === 'light') {
                    document.documentElement.classList.remove('dark');
                    document.documentElement.classList.add('theme-light');
                }
            } catch (e) {}
        })();
    </script>

    <link rel="icon" type="image/png" href="{{ asset('images/brand/favicon-dml.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/brand/logo-dml.png') }}">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    {{-- Teks untuk JavaScript (toast, Daftar Permintaan) sesuai bahasa aktif --}}
    <script>window.DML_LANG = @json(\App\Support\JsTranslations::all());</script>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen flex flex-col bg-page text-slate-100 font-sans antialiased selection:bg-red-600 selection:text-onaccent"
      data-order-list-url="{{ route('order-list.index') }}">

    <a href="#konten" class="sr-only focus:not-sr-only focus:fixed focus:top-2 focus:left-2 focus:z-[60] btn btn-sm btn-primary">{{ __('Lewati ke konten') }}</a>

    @php
        $navItems = [
            ['route' => 'home', 'active' => 'home', 'label' => __('Beranda')],
            ['route' => 'catalog.index', 'active' => 'catalog.*', 'label' => __('Katalog Produk')],
            ['route' => 'about', 'active' => 'about', 'label' => __('Profil Perusahaan')],
            ['route' => 'contact', 'active' => 'contact', 'label' => __('Kontak')],
        ];
    @endphp

    {{-- NAVIGASI UTAMA --}}
    <header class="sticky top-0 z-50 border-b border-slate-800 bg-page/95 backdrop-blur">
        <div class="container-page flex h-16 items-center justify-between gap-3 lg:h-20">

            <a href="{{ route('home') }}" class="flex shrink-0 items-center gap-3" aria-label="{{ __('Duta Rubber — Beranda') }}">
                <img src="{{ asset('images/brand/logo-dml.png') }}" alt="" width="48" height="48" class="h-10 w-10 shrink-0 lg:h-12 lg:w-12">

                <span class="hidden leading-tight min-[400px]:block">
                    <span class="block text-base font-black tracking-wider text-white sm:text-lg">DUTA RUBBER</span>
                    <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 sm:text-[11px]">PT DUTA MITRA LUHUR</span>
                </span>
            </a>

            <nav class="hidden items-center gap-1 xl:flex" aria-label="{{ __('Navigasi utama') }}">
                @foreach ($navItems as $item)
                    @php($isActive = request()->routeIs($item['active']))
                    <a href="{{ route($item['route']) }}" @if($isActive) aria-current="page" @endif
                       class="whitespace-nowrap rounded-lg px-2.5 py-2 text-sm font-semibold transition-colors 2xl:px-3.5 {{ $isActive ? 'bg-slate-800 text-white' : 'text-slate-300 hover:bg-slate-800/60 hover:text-white' }}">
                        {{ $item['label'] }}
                    </a>
                @endforeach
            </nav>

            <div class="flex items-center gap-1 sm:gap-2">
                <!-- Login Staf (Backoffice Marketing & Gudang) -->
                <a href="{{ route('backoffice.login') }}" rel="nofollow" class="hidden lg:inline-flex items-center gap-1.5 whitespace-nowrap rounded-lg px-3 py-2 text-sm font-semibold text-slate-300 hover:bg-slate-800/60 hover:text-white transition-colors">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 16l-4-4m0 0l4-4m-4 4h14m-5 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h7a3 3 0 013 3v1"></path>
                    </svg>
                    {{ __('Login Staf') }}
                </a>

                <a href="{{ route('member.portal') }}"
                   class="hidden whitespace-nowrap rounded-lg px-3 py-2 text-sm font-semibold transition-colors lg:inline-flex {{ request()->routeIs('member.portal') ? 'bg-slate-800 text-white' : 'text-slate-300 hover:bg-slate-800/60 hover:text-white' }}">
                    {{ __('Member Portal') }}
                </a>

                {{-- Pengaturan: mode tampilan + bahasa dalam satu tombol (di HP tampil sebagai panel selebar layar) --}}
                <details class="relative" data-dropdown>
                    <summary class="flex h-10 w-10 cursor-pointer list-none items-center justify-center rounded-lg text-slate-300 hover:bg-slate-800/60 hover:text-white [&::-webkit-details-marker]:hidden"
                             aria-label="{{ __('Pengaturan') }}" title="{{ __('Pengaturan') }}">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9.59 3.94c.09-.54.56-.94 1.11-.94h2.6c.55 0 1.02.4 1.11.94l.21 1.28c.06.37.31.68.65.87.08.04.15.09.23.13.33.2.73.26 1.09.12l1.22-.46a1.13 1.13 0 011.37.49l1.3 2.25c.27.48.16 1.08-.26 1.43l-1.01.83c-.29.24-.43.6-.42.97v.26c-.01.37.13.73.42.97l1.01.83c.42.35.53.95.26 1.43l-1.3 2.25a1.13 1.13 0 01-1.37.49l-1.22-.46c-.36-.14-.76-.08-1.09.12l-.23.13c-.34.19-.59.5-.65.87l-.21 1.28c-.09.54-.56.94-1.11.94h-2.6c-.55 0-1.02-.4-1.11-.94l-.21-1.28c-.06-.37-.31-.68-.65-.87l-.23-.13c-.33-.2-.73-.26-1.09-.12l-1.22.46a1.13 1.13 0 01-1.37-.49l-1.3-2.25a1.13 1.13 0 01.26-1.43l1.01-.83c.29-.24.43-.6.42-.97v-.26c.01-.37-.13-.73-.42-.97l-1.01-.83a1.13 1.13 0 01-.26-1.43l1.3-2.25c.27-.48.85-.69 1.37-.49l1.22.46c.36.14.76.08 1.09-.12.08-.04.15-.09.23-.13.34-.19.59-.5.65-.87l.21-1.28z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                    </summary>
                    <div class="absolute right-0 z-50 mt-2 w-80 rounded-2xl border border-slate-700 bg-slate-900 p-4 text-sm shadow-xl shadow-black/40 max-sm:fixed max-sm:inset-x-3 max-sm:top-[4.5rem] max-sm:mt-0 max-sm:w-auto"
                         role="group" aria-label="{{ __('Pengaturan') }}">
                        <p class="text-xs font-bold uppercase tracking-wider text-slate-500">{{ __('Mode tampilan') }}</p>
                        <div class="mt-2 grid grid-cols-2 gap-2">
                            <button type="button" data-theme-choice="dark" aria-pressed="false"
                                    class="flex min-h-11 items-center justify-center gap-2 rounded-xl border border-slate-700 px-3 py-2 font-semibold text-slate-300 hover:border-slate-500 hover:text-white aria-pressed:border-red-500 aria-pressed:bg-red-600 aria-pressed:text-onaccent">
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M21.75 15A9.72 9.72 0 0118 15.75 9.75 9.75 0 018.25 6c0-1.33.27-2.6.75-3.75A9.75 9.75 0 1012 21.75 9.75 9.75 0 0021.75 15z"/></svg>
                                {{ __('Gelap') }}
                            </button>
                            <button type="button" data-theme-choice="light" aria-pressed="false"
                                    class="flex min-h-11 items-center justify-center gap-2 rounded-xl border border-slate-700 px-3 py-2 font-semibold text-slate-300 hover:border-slate-500 hover:text-white aria-pressed:border-red-500 aria-pressed:bg-red-600 aria-pressed:text-onaccent">
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3v1.5m0 15V21m9-9h-1.5M4.5 12H3m15.36 6.36-1.06-1.06M6.7 6.7 5.64 5.64m12.72 0L17.3 6.7M6.7 17.3l-1.06 1.06M16.5 12a4.5 4.5 0 11-9 0 4.5 4.5 0 019 0z"/></svg>
                                {{ __('Terang') }}
                            </button>
                        </div>

                        <p class="mt-5 text-xs font-bold uppercase tracking-wider text-slate-500">{{ __('Bahasa') }}</p>
                        <ul class="mt-2 grid grid-cols-2 gap-2">
                            @foreach (Locales::SUPPORTED as $code => [$short, $name])
                                <li>
                                    <a href="{{ route('locale.switch', $code) }}" lang="{{ Locales::htmlLang($code) }}" hreflang="{{ Locales::htmlLang($code) }}"
                                       @if($code === $locale) aria-current="true" @endif
                                       class="flex min-h-11 items-center justify-between gap-2 rounded-xl border px-3 py-2 font-semibold {{ $code === $locale ? 'border-red-500 bg-red-600 text-onaccent' : 'border-slate-700 text-slate-300 hover:border-slate-500 hover:text-white' }}">
                                        <span>{{ $name }}</span>
                                        <span class="text-[11px] font-bold opacity-70">{{ $short }}</span>
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                </details>

                {{-- Daftar Permintaan + badge jumlah item (visibility of system status) --}}
                <a href="{{ route('order-list.index') }}"
                   class="relative inline-flex items-center gap-2 rounded-xl border px-3 py-2 text-sm font-bold transition-colors {{ request()->routeIs('order-list.*') ? 'border-red-500 bg-red-600 text-onaccent' : 'border-slate-700 text-slate-100 hover:border-slate-500 hover:bg-slate-800' }}"
                   aria-label="{{ __('Daftar Permintaan') }}">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/>
                    </svg>
                    <span class="hidden whitespace-nowrap sm:inline">{{ __('Daftar Permintaan') }}</span>
                    <span data-order-count
                          class="min-w-[1.375rem] rounded-full bg-onaccent px-1.5 text-center text-xs font-black leading-[1.375rem] text-red-700 {{ request()->routeIs('order-list.*') ? '' : 'light:bg-red-600 light:text-onaccent' }}"
                          aria-live="polite">0</span>
                </a>

                <button id="mobileMenuBtn" type="button" class="rounded-lg p-2 text-slate-300 hover:bg-slate-800 hover:text-white xl:hidden"
                        aria-controls="mobileMenu" aria-expanded="false" aria-label="{{ __('Buka menu navigasi') }}">
                    <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path data-icon-open stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/>
                        <path data-icon-close class="hidden" stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>
        </div>

        <nav id="mobileMenu" class="hidden border-t border-slate-800 bg-page px-4 pb-5 pt-3 xl:hidden" aria-label="{{ __('Navigasi utama (seluler)') }}">
            @foreach ($navItems as $item)
                @php($isActive = request()->routeIs($item['active']))
                <a href="{{ route($item['route']) }}" @if($isActive) aria-current="page" @endif
                   class="block rounded-lg px-3 py-2.5 text-base font-semibold {{ $isActive ? 'bg-slate-800 text-white' : 'text-slate-300 hover:bg-slate-800' }}">
                    {{ $item['label'] }}
                </a>
            @endforeach
            <a href="{{ route('member.portal') }}" class="block rounded-lg px-3 py-2.5 text-base font-semibold text-slate-300 hover:bg-slate-800 lg:hidden">{{ __('Member Portal') }}</a>

            <div class="pt-4 mt-4 border-t border-slate-800 lg:hidden">
                <a href="{{ route('backoffice.login') }}" rel="nofollow" class="block w-full text-center py-2.5 px-4 text-sm font-semibold text-slate-200 bg-slate-800 hover:bg-slate-700 rounded-xl border border-slate-700">
                    {{ __('Login Staf') }}
                </a>
            </div>
        </nav>
    </header>

    <main id="konten" class="flex-grow">
        @yield('content')
    </main>

    {{-- Tombol WhatsApp umum: untuk pertanyaan umum. Pesan ke tim Marketing tetap berbahasa Indonesia. --}}
    @php($generalWaUrl = 'https://wa.me/'.$companyProfile->whatsappNumber().'?text='.rawurlencode('Halo Tim Marketing PT Duta Mitra Luhur (Duta Rubber), saya ingin bertanya.'))
    <a href="{{ $generalWaUrl }}" target="_blank" rel="noopener noreferrer"
       class="fixed bottom-5 right-5 z-40 flex h-14 w-14 items-center justify-center rounded-full bg-emerald-600 text-onaccent shadow-xl shadow-black/40 transition-transform hover:scale-105 hover:bg-emerald-500 focus-visible:outline-none focus-visible:ring-4 focus-visible:ring-emerald-400/50"
       title="{{ __('Tanya umum via WhatsApp') }}" aria-label="{{ __('Tanya umum via WhatsApp') }}">
        <svg class="h-7 w-7" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path d="M12.04 2C6.58 2 2.13 6.45 2.13 11.91c0 1.75.46 3.45 1.32 4.95L2.05 22l5.25-1.38c1.45.79 3.08 1.21 4.74 1.21 5.46 0 9.91-4.45 9.91-9.91C21.95 6.45 17.5 2 12.04 2zm5.8 14.1c-.24.68-1.42 1.3-1.95 1.34-.5.05-.97.23-3.27-.68-2.77-1.09-4.52-3.94-4.66-4.12-.13-.18-1.11-1.48-1.11-2.83s.71-2.01.96-2.28c.25-.28.55-.35.73-.35l.52.01c.17.01.39-.06.61.47.24.56.79 1.92.86 2.06.07.14.11.3.02.49-.09.18-.14.3-.27.46-.14.16-.29.36-.41.48-.14.14-.28.29-.12.56.16.28.71 1.17 1.53 1.9 1.05.94 1.94 1.23 2.21 1.37.28.14.44.12.6-.07.16-.19.69-.8.88-1.08.18-.28.37-.23.62-.14.25.09 1.6.76 1.87.9.28.14.46.2.53.32.07.12.07.68-.17 1.36z"/></svg>
    </a>

    {{-- Toast konfirmasi (diisi oleh resources/js/toast.js) --}}
    <div id="toastRegion" class="pointer-events-none fixed inset-x-0 bottom-24 z-[55] flex flex-col items-center gap-2 px-4 sm:bottom-6 sm:left-auto sm:right-24 sm:items-end"
         role="status" aria-live="polite"></div>

    {{-- FOOTER --}}
    <footer class="border-t border-slate-800 bg-page-deep text-sm text-slate-400">
        <div class="container-page grid gap-10 py-14 md:grid-cols-2 lg:grid-cols-4">
            <div class="space-y-3 lg:col-span-2">
                <p class="text-lg font-black tracking-wide text-white">DUTA RUBBER <span class="text-xs font-bold text-slate-400">· PT DUTA MITRA LUHUR</span></p>
                <p class="max-w-md leading-relaxed">{{ $companyProfile->short_description }}</p>
                <p class="max-w-md text-xs leading-relaxed text-slate-500">{{ $companyProfile->address }}</p>
            </div>

            <div>
                <h2 class="mb-4 text-xs font-bold uppercase tracking-wider text-white">{{ __('Jelajahi') }}</h2>
                <ul class="space-y-2.5">
                    @foreach ($navItems as $item)
                        <li><a href="{{ route($item['route']) }}" class="hover:text-white">{{ $item['label'] }}</a></li>
                    @endforeach
                    <li><a href="{{ route('catalog.index') }}#panduan-material" class="hover:text-white">{{ __('Panduan Memilih Material') }}</a></li>
                    <li><a href="{{ route('order-list.index') }}" class="hover:text-white">{{ __('Daftar Permintaan') }}</a></li>
                </ul>
            </div>

            <div>
                <h2 class="mb-4 text-xs font-bold uppercase tracking-wider text-white">{{ __('Lini Produk') }}</h2>
                <ul class="space-y-2.5">
                    @foreach ($footerCategories as $footerCategory)
                        <li><a href="{{ route('catalog.index', ['kategori' => $footerCategory->slug]) }}#produk" class="hover:text-white">{{ $footerCategory->name }}</a></li>
                    @endforeach
                </ul>
            </div>
        </div>

        <div class="border-t border-slate-800">
            <div class="container-page flex flex-col gap-3 py-6 text-xs text-slate-500 md:flex-row md:items-center md:justify-between">
                <p>&copy; {{ date('Y') }} PT Duta Mitra Luhur (Duta Rubber). {{ __('Seluruh hak cipta dilindungi.') }}</p>
                <p class="flex flex-wrap gap-x-5 gap-y-2">
                    <span>{{ $companyProfile->phone }}</span>
                    <a href="mailto:{{ $companyProfile->email }}" class="hover:text-slate-300">{{ $companyProfile->email }}</a>
                    <a href="{{ route('backoffice.login') }}" class="hover:text-slate-300" rel="nofollow">{{ __('Login Staf') }}</a>
                </p>
            </div>
        </div>
    </footer>

    @stack('scripts')
</body>
</html>
