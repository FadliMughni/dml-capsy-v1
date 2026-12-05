@extends('layouts.app')

@section('title', 'Katalog Produk & Panduan Material Karet - PT Duta Mitra Luhur')
@section('meta_description', 'Katalog produk karet PT Duta Mitra Luhur lengkap dengan tag material (NBR, EPDM, Silicone, Neoprene, Natural Rubber, Viton) dan panduan memilih material.')

@use('App\Support\MaterialGuide')

@section('content')

{{-- JUDUL HALAMAN --}}
<section class="border-b border-slate-800">
    <div class="container-page py-10 sm:py-14">
        <nav class="text-xs text-slate-400" aria-label="Breadcrumb">
            <a href="{{ route('home') }}" class="hover:text-white">Beranda</a>
            <span class="mx-1.5" aria-hidden="true">/</span>
            <span class="text-slate-200" aria-current="page">Katalog Produk</span>
        </nav>
        <h1 class="mt-3 text-3xl font-extrabold tracking-tight text-white sm:text-4xl">Katalog Produk Karet Industri</h1>
        <p class="section-lead">
            Pilih produk berdasarkan kategori atau material, lalu tambahkan ke Daftar Pesanan. Semua produk bisa dipesan dengan ukuran dan warna sesuai kebutuhan.
        </p>
        <a href="#panduan-material" class="btn-link mt-4">Bingung memilih material? Lihat Panduan Memilih Material ↓</a>
    </div>
</section>

{{-- FILTER + DAFTAR PRODUK --}}
<section id="produk" class="section scroll-mt-20">
    <div class="container-page">
        <form action="{{ route('catalog.index') }}#produk" method="GET" data-autosubmit role="search" aria-label="Cari dan filter produk">
            <div class="grid gap-3 md:grid-cols-12">
                <div class="md:col-span-6">
                    <label for="q" class="label">Cari produk</label>
                    <div class="flex gap-2">
                        <input id="q" type="search" name="q" value="{{ $keyword }}" class="field" maxlength="100"
                               placeholder="Nama produk, material, atau standar (mis. seal, EPDM, SNI)">
                        <button type="submit" class="btn btn-secondary shrink-0">Cari</button>
                    </div>
                </div>
                <div class="md:col-span-3">
                    <label for="kategori" class="label">Kategori</label>
                    <select id="kategori" name="kategori" class="field">
                        <option value="">Semua kategori ({{ $categories->sum('products_count') }})</option>
                        @foreach ($categories as $cat)
                            <option value="{{ $cat->slug }}" @selected($categorySlug === $cat->slug)>{{ $cat->name }} ({{ $cat->products_count }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="md:col-span-3">
                    <label for="sort" class="label">Urutkan</label>
                    <select id="sort" name="sort" class="field">
                        @foreach ($sorts as $value => $label)
                            <option value="{{ $value }}" @selected($sort === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <fieldset class="mt-5">
                <legend class="label">Material <span class="font-normal text-slate-500">(bisa pilih lebih dari satu)</span></legend>
                <div class="mt-1 flex flex-wrap gap-2">
                    @foreach (MaterialGuide::filterKeys() as $key)
                        <label>
                            <input type="checkbox" name="material[]" value="{{ $key }}" class="peer sr-only" @checked(in_array($key, $selectedMaterials, true))>
                            <span class="chip">
                                {{ MaterialGuide::filterLabel($key) }}
                                <span class="text-[10px] opacity-70">{{ $materialCounts[$key] }}</span>
                            </span>
                        </label>
                    @endforeach
                </div>
            </fieldset>

            <noscript><button type="submit" class="btn btn-primary btn-sm mt-4">Terapkan filter</button></noscript>

            <div class="mt-6 flex flex-wrap items-center gap-x-4 gap-y-2 border-t border-slate-800 pt-5 text-sm">
                <p class="text-slate-300" aria-live="polite">
                    Menampilkan <strong class="text-white">{{ $products->total() }}</strong> produk
                    <span data-filter-status class="hidden text-slate-500">· memperbarui…</span>
                </p>
                @if ($hasFilters)
                    <a href="{{ route('catalog.index') }}#produk" class="btn-danger-link">Reset semua filter</a>
                @endif
            </div>
        </form>

        @if ($products->count() > 0)
            <div class="mt-8 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($products as $product)
                    <x-product-card :product="$product" heading-level="h2" />
                @endforeach
            </div>

            <div class="mt-10">{{ $products->links() }}</div>
        @else
            <div class="mx-auto mt-12 max-w-xl text-center">
                <h2 class="text-lg font-bold text-white">Belum ada produk standar yang cocok</h2>
                <p class="mt-2 text-sm text-slate-400">
                    Coba kata kunci atau material lain. Kami juga memproduksi sesuai pesanan — tambahkan sebagai <strong class="text-slate-200">produk custom</strong> di Daftar Permintaan.
                </p>
                <div class="mt-6 flex flex-wrap justify-center gap-3">
                    <a href="{{ route('catalog.index') }}#produk" class="btn btn-secondary">Reset filter</a>
                    <a href="{{ route('order-list.index') }}#produk-custom" class="btn btn-primary">Ajukan Pemesanan Produk Custom</a>
                </div>
            </div>
        @endif
    </div>
</section>

{{-- PANDUAN MEMILIH MATERIAL (dulu halaman "Spesifikasi Teknis") --}}
<section id="panduan-material" class="section section-alt scroll-mt-20">
    <div class="container-page">
        <p class="eyebrow">Panduan memilih material</p>
        <h2 class="section-title">Material mana yang cocok untuk kebutuhan Anda?</h2>
        <p class="section-lead">
            Bandingkan suhu kerja dan ketahanan tiap jenis karet. Klik nama material untuk langsung melihat produk dengan material tersebut.
        </p>

        <div class="mt-8 overflow-x-auto">
            <table class="w-full min-w-[720px] text-left text-sm">
                <caption class="sr-only">Perbandingan karakteristik material karet</caption>
                <thead class="border-b border-slate-700 text-xs uppercase tracking-wider text-slate-400">
                    <tr>
                        <th scope="col" class="py-3 pr-4">Material</th>
                        <th scope="col" class="px-4 py-3">Suhu kerja</th>
                        <th scope="col" class="px-4 py-3">Tahan minyak / oli</th>
                        <th scope="col" class="px-4 py-3">Tahan ozon & cuaca</th>
                        <th scope="col" class="px-4 py-3">Tahan abrasi</th>
                        <th scope="col" class="py-3 pl-4">Cocok untuk</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-800">
                    @foreach ($materials as $key => $m)
                        <tr class="{{ in_array($key, $selectedMaterials, true) ? 'bg-red-950/30' : '' }}">
                            <th scope="row" class="py-3.5 pr-4">
                                <a href="{{ route('catalog.index', ['material' => [$key]]) }}#produk" class="font-bold text-red-400 underline-offset-4 hover:text-red-300 hover:underline">
                                    {{ $m['label'] }}
                                </a>
                                <span class="block text-[11px] font-normal text-slate-500">{{ $materialCounts[$key] }} produk</span>
                            </th>
                            <td class="whitespace-nowrap px-4 py-3.5 text-slate-200">{{ $m['temperature'] }}</td>
                            @foreach (['oil', 'weather', 'abrasion'] as $prop)
                                <td class="px-4 py-3.5 font-semibold {{ $m[$prop] >= 4 ? 'text-emerald-400' : ($m[$prop] === 3 ? 'text-slate-200' : ($m[$prop] === 2 ? 'text-amber-300' : 'text-red-300')) }}">
                                    {{ MaterialGuide::levelLabel($m[$prop]) }}
                                </td>
                            @endforeach
                            <td class="py-3.5 pl-4 text-slate-300">{{ $m['applications'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <p class="mt-4 text-xs text-slate-500">
            Nilai bersifat umum untuk kompon standar. Kebutuhan khusus (bahan kimia, tekanan, sertifikasi) bisa ditulis di kolom catatan saat memesan.
        </p>
    </div>
</section>

{{-- FAQ CARA MEMESAN --}}
<section class="section">
    <div class="container-page grid gap-10 lg:grid-cols-3">
        <div>
            <p class="eyebrow">Bantuan</p>
            <h2 class="section-title">Pertanyaan seputar pemesanan</h2>
        </div>
        <div class="divide-y divide-slate-800 border-y border-slate-800 lg:col-span-2">
            @include('pages.partials.order-faq')
        </div>
    </div>
</section>

@endsection
