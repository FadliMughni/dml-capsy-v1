<!DOCTYPE html>
<html lang="id" class="dark scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'PT Duta Mitra Luhur - Industrial Rubber Solutions')</title>
    <meta name="description" content="@yield('meta_description', 'PT Duta Mitra Luhur (Duta Rubber) adalah produsen manufaktur produk karet: rubber soles (sol sepatu), seals, plug rubber, mudguard, cover stir mobil, dan custom molded rubber.')">

    <link rel="icon" type="image/png" href="{{ asset('images/brand/favicon-dml.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/brand/logo-dml.png') }}">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen flex flex-col bg-page text-slate-100 font-sans antialiased selection:bg-red-600 selection:text-white"
      data-order-list-url="{{ route('order-list.index') }}">

    <a href="#konten" class="sr-only focus:not-sr-only focus:fixed focus:top-2 focus:left-2 focus:z-[60] btn btn-sm btn-primary">Lewati ke konten</a>

    @php
        $navItems = [
            ['route' => 'home', 'active' => 'home', 'label' => 'Beranda'],
            ['route' => 'catalog.index', 'active' => 'catalog.*', 'label' => 'Katalog Produk'],
            ['route' => 'about', 'active' => 'about', 'label' => 'Profil Perusahaan'],
            ['route' => 'contact', 'active' => 'contact', 'label' => 'Kontak'],
        ];
    @endphp

    {{-- NAVIGASI UTAMA --}}
    <header class="sticky top-0 z-50 border-b border-slate-800 bg-page/95 backdrop-blur">
        <div class="container-page flex h-16 items-center justify-between gap-4 lg:h-20">

            <a href="{{ route('home') }}" class="flex shrink-0 items-center gap-3" aria-label="Duta Rubber — Beranda">
                <img src="{{ asset('images/brand/logo-dml.png') }}" alt="" width="48" height="48" class="h-10 w-10 shrink-0 lg:h-12 lg:w-12">

                <span class="leading-tight">
                    <span class="block text-base font-black tracking-wider text-white sm:text-lg">DUTA RUBBER</span>
                    <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 sm:text-[11px]">PT DUTA MITRA LUHUR</span>
                </span>
            </a>

            <nav class="hidden items-center gap-1 lg:flex" aria-label="Navigasi utama">
                @foreach ($navItems as $item)
                    @php($isActive = request()->routeIs($item['active']))
                    <a href="{{ route($item['route']) }}" @if($isActive) aria-current="page" @endif
                       class="rounded-lg px-3.5 py-2 text-sm font-semibold transition-colors {{ $isActive ? 'bg-slate-800 text-white' : 'text-slate-300 hover:bg-slate-800/60 hover:text-white' }}">
                        {{ $item['label'] }}
                    </a>
                @endforeach
            </nav>

            <div class="flex items-center gap-1 sm:gap-2">
                <!-- Login Staf (Backoffice Marketing & Gudang) -->
                <a href="{{ route('backoffice.login') }}" rel="nofollow" class="hidden md:inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-slate-300 hover:text-white transition-colors">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 16l-4-4m0 0l4-4m-4 4h14m-5 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h7a3 3 0 013 3v1"></path>
                    </svg>
                    Login Staf
                </a>

                <a href="{{ route('member.portal') }}"
                   class="hidden rounded-lg px-3 py-2 text-sm font-semibold transition-colors md:inline-flex {{ request()->routeIs('member.portal') ? 'bg-slate-800 text-white' : 'text-slate-300 hover:bg-slate-800/60 hover:text-white' }}">
                    Member Portal
                </a>

                {{-- Daftar Permintaan + badge jumlah item (visibility of system status) --}}
                <a href="{{ route('order-list.index') }}"
                   class="relative inline-flex items-center gap-2 rounded-xl border px-3 py-2 text-sm font-bold transition-colors {{ request()->routeIs('order-list.*') ? 'border-red-500 bg-red-600 text-white' : 'border-slate-700 text-slate-100 hover:border-slate-500 hover:bg-slate-800' }}"
                   aria-label="Daftar Permintaan">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/>
                    </svg>
                    <span class="hidden sm:inline">Daftar Permintaan</span>
                    <span data-order-count
                          class="min-w-[1.375rem] rounded-full bg-white px-1.5 text-center text-xs font-black leading-[1.375rem] text-red-700"
                          aria-live="polite">0</span>
                </a>

                <button id="mobileMenuBtn" type="button" class="rounded-lg p-2 text-slate-300 hover:bg-slate-800 hover:text-white lg:hidden"
                        aria-controls="mobileMenu" aria-expanded="false" aria-label="Buka menu navigasi">
                    <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path data-icon-open stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/>
                        <path data-icon-close class="hidden" stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>
        </div>

        <nav id="mobileMenu" class="hidden border-t border-slate-800 bg-page px-4 pb-5 pt-3 lg:hidden" aria-label="Navigasi utama (seluler)">
            @foreach ($navItems as $item)
                @php($isActive = request()->routeIs($item['active']))
                <a href="{{ route($item['route']) }}" @if($isActive) aria-current="page" @endif
                   class="block rounded-lg px-3 py-2.5 text-base font-semibold {{ $isActive ? 'bg-slate-800 text-white' : 'text-slate-300 hover:bg-slate-800' }}">
                    {{ $item['label'] }}
                </a>
            @endforeach
            <a href="{{ route('member.portal') }}" class="block rounded-lg px-3 py-2.5 text-base font-semibold text-slate-300 hover:bg-slate-800">Member Portal</a>
            <div class="pt-4 mt-2 border-t border-slate-800">
                <a href="{{ route('backoffice.login') }}" rel="nofollow" class="block w-full text-center py-2.5 px-4 text-sm font-semibold text-slate-200 bg-slate-800 hover:bg-slate-700 rounded-xl border border-slate-700">
                    Login Staf
                </a>
            </div>
        </nav>
    </header>

    <main id="konten" class="flex-grow">
        @yield('content')
    </main>

    {{-- Tombol WhatsApp umum: untuk pertanyaan umum. Pemesanan produk tetap lewat Daftar Permintaan. --}}
    @php($generalWaUrl = 'https://wa.me/'.$companyProfile->whatsappNumber().'?text='.rawurlencode('Halo Tim Marketing PT Duta Mitra Luhur (Duta Rubber), saya ingin bertanya.'))
    <a href="{{ $generalWaUrl }}" target="_blank" rel="noopener noreferrer"
       class="fixed bottom-5 right-5 z-40 flex h-14 w-14 items-center justify-center rounded-full bg-emerald-600 text-white shadow-xl shadow-black/40 transition-transform hover:scale-105 hover:bg-emerald-500 focus-visible:outline-none focus-visible:ring-4 focus-visible:ring-emerald-400/50"
       title="Tanya umum via WhatsApp" aria-label="Tanya umum via WhatsApp">
        <svg class="h-7 w-7" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path d="M12.04 2C6.58 2 2.13 6.45 2.13 11.91c0 1.75.46 3.45 1.32 4.95L2.05 22l5.25-1.38c1.45.79 3.08 1.21 4.74 1.21 5.46 0 9.91-4.45 9.91-9.91C21.95 6.45 17.5 2 12.04 2zm5.8 14.1c-.24.68-1.42 1.3-1.95 1.34-.5.05-.97.23-3.27-.68-2.77-1.09-4.52-3.94-4.66-4.12-.13-.18-1.11-1.48-1.11-2.83s.71-2.01.96-2.28c.25-.28.55-.35.73-.35l.52.01c.17.01.39-.06.61.47.24.56.79 1.92.86 2.06.07.14.11.3.02.49-.09.18-.14.3-.27.46-.14.16-.29.36-.41.48-.14.14-.28.29-.12.56.16.28.71 1.17 1.53 1.9 1.05.94 1.94 1.23 2.21 1.37.28.14.44.12.6-.07.16-.19.69-.8.88-1.08.18-.28.37-.23.62-.14.25.09 1.6.76 1.87.9.28.14.46.2.53.32.07.12.07.68-.17 1.36z"/></svg>
    </a>

    {{-- Toast konfirmasi (diisi oleh resources/js/order-list.js) --}}
    <div id="toastRegion" class="pointer-events-none fixed inset-x-0 bottom-24 z-[55] flex flex-col items-center gap-2 px-4 sm:bottom-6 sm:left-auto sm:right-24 sm:items-end"
         role="status" aria-live="polite"></div>

    {{-- FOOTER --}}
    <footer class="border-t border-slate-800 bg-[#070a11] text-sm text-slate-400">
        <div class="container-page grid gap-10 py-14 md:grid-cols-2 lg:grid-cols-4">
            <div class="space-y-3 lg:col-span-2">
                <p class="text-lg font-black tracking-wide text-white">DUTA RUBBER <span class="text-xs font-bold text-slate-400">· PT DUTA MITRA LUHUR</span></p>
                <p class="max-w-md leading-relaxed">{{ $companyProfile->short_description }}</p>
                <p class="max-w-md text-xs leading-relaxed text-slate-500">{{ $companyProfile->address }}</p>
            </div>

            <div>
                <h2 class="mb-4 text-xs font-bold uppercase tracking-wider text-white">Jelajahi</h2>
                <ul class="space-y-2.5">
                    @foreach ($navItems as $item)
                        <li><a href="{{ route($item['route']) }}" class="hover:text-white">{{ $item['label'] }}</a></li>
                    @endforeach
                    <li><a href="{{ route('catalog.index') }}#panduan-material" class="hover:text-white">Panduan Memilih Material</a></li>
                    <li><a href="{{ route('order-list.index') }}" class="hover:text-white">Daftar Permintaan</a></li>
                </ul>
            </div>

            <div>
                <h2 class="mb-4 text-xs font-bold uppercase tracking-wider text-white">Lini Produk</h2>
                <ul class="space-y-2.5">
                    @foreach ($footerCategories as $footerCategory)
                        <li><a href="{{ route('catalog.index', ['kategori' => $footerCategory->slug]) }}#produk" class="hover:text-white">{{ $footerCategory->name }}</a></li>
                    @endforeach
                </ul>
            </div>
        </div>

        <div class="border-t border-slate-800">
            <div class="container-page flex flex-col gap-3 py-6 text-xs text-slate-500 md:flex-row md:items-center md:justify-between">
                <p>&copy; {{ date('Y') }} PT Duta Mitra Luhur (Duta Rubber). Seluruh hak cipta dilindungi.</p>
                <p class="flex flex-wrap gap-x-5 gap-y-2">
                    <span>{{ $companyProfile->phone }}</span>
                    <a href="mailto:{{ $companyProfile->email }}" class="hover:text-slate-300">{{ $companyProfile->email }}</a>
                    <a href="{{ route('backoffice.login') }}" class="hover:text-slate-300" rel="nofollow">Login Staf</a>
                </p>
            </div>
        </div>
    </footer>

    @stack('scripts')
</body>
</html>
