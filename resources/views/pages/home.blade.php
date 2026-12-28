@extends('layouts.app')

@section('title', 'PT Duta Mitra Luhur (Duta Rubber) - '.__('Solusi Material Karet Industri & Manufaktur'))

{{--
    Beranda = pengantar. Satu tujuan: mengarahkan pengunjung ke Katalog.
    Section: Hero → Keunggulan → Produk Unggulan → Cara Memesan + CTA ke Katalog.
--}}
@section('content')

{{-- HERO --}}
<section class="relative isolate overflow-hidden border-b border-slate-800">
    {{-- Latar: foto gedung pabrik, diburamkan & semi-transparan agar teks tetap terbaca --}}
    <img src="{{ asset('images/factory/gedung-pabrik.jpg') }}" alt="" aria-hidden="true"
         width="735" height="650" fetchpriority="high"
         class="absolute inset-0 -z-20 h-full w-full scale-110 object-cover object-[center_40%] opacity-60 blur-[3px]">
    <div class="absolute inset-0 -z-10 bg-gradient-to-b from-page/55 via-page/70 to-page" aria-hidden="true"></div>

    <div class="container-page py-20 text-center sm:py-28">
        <p class="eyebrow">{{ __('Produsen produk karet industri sejak 2010') }}</p>
        <h1 class="mx-auto mt-4 max-w-4xl text-3xl font-extrabold leading-tight tracking-tight text-white sm:text-5xl lg:text-6xl">
            {{ __('MATERIAL KARET BERKUALITAS UNTUK') }}
            <span class="block text-red-500">{{ __('SEGALA KEBUTUHAN INDUSTRI') }}</span>
        </h1>
        <p class="mx-auto mt-6 max-w-2xl text-base leading-relaxed text-slate-300 sm:text-lg">
            {{ __('Rubber soles, seal, plug rubber, mudguard, cover stir mobil, hingga bahan baku SiO2 dan calcium carbonate — diproduksi dan disalurkan dari pabrik kami di Tangerang.') }}
        </p>
        <div class="mt-10 flex justify-center">
            <a href="{{ route('catalog.index') }}" class="btn btn-primary btn-lg">
                {{ __('Jelajahi Katalog Lengkap') }}
                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
            </a>
        </div>

        @if (count($stats))
            {{-- Angka statistik dikelola Marketing di backoffice (PBI 24) --}}
            <dl class="mx-auto mt-16 grid max-w-4xl grid-cols-2 gap-y-8 border-t border-slate-800 pt-10 md:grid-cols-4">
                @foreach ($stats as $stat)
                    <div>
                        <dd class="text-3xl font-black text-white sm:text-4xl">{{ $stat['value'] }}</dd>
                        <dt class="mt-1 text-[11px] font-bold uppercase tracking-wider text-slate-400 sm:text-xs">{{ __($stat['label']) }}</dt>
                    </div>
                @endforeach
            </dl>
        @endif
    </div>
</section>

{{-- KEUNGGULAN --}}
<section class="section section-alt">
    <div class="container-page">
        <p class="eyebrow">{{ __('Mengapa Duta Rubber') }}</p>
        <h2 class="section-title">{{ __('Pabrik sendiri, mutu terkontrol dari kompon sampai pengiriman') }}</h2>

        <ul class="mt-10 grid gap-x-10 gap-y-8 sm:grid-cols-2 lg:grid-cols-4">
            @foreach ([
                [__('Produksi mandiri'), __('Mesin kneader, open mill, hydraulic press, dan trimming di satu lokasi — lead time lebih terkendali.')],
                [__('Lab uji mutu'), __('Uji kekerasan Shore A, tarik, abrasi, dan ozon untuk setiap formula kompon.')],
                [__('Bisa custom'), __('Menerima gambar teknik, sampel fisik, atau reverse engineering komponen karet aus.')],
                [__('Pesan mudah'), __('Pilih produk, isi jumlah, kirim lewat WhatsApp. Tim Marketing membalas dengan ketersediaan & harga.')],
            ] as [$title, $body])
                <li class="border-l-2 border-red-600 pl-4">
                    <h3 class="font-bold text-white">{{ $title }}</h3>
                    <p class="mt-1.5 text-sm leading-relaxed text-slate-400">{{ $body }}</p>
                </li>
            @endforeach
        </ul>

        <div class="mt-12 flex flex-col gap-3 border-t border-slate-800 pt-8 sm:flex-row sm:items-center">
            <p class="text-xs font-bold uppercase tracking-wider text-slate-500">{{ __('Dipercaya oleh') }}</p>
            <p class="text-sm font-semibold text-slate-300">PT KMK Global Sports · PT HTM Indonesia · PT Karya Sukses Bersama · PT Sinar Agung Gumilang · CV Fikaru Rubber</p>
        </div>
    </div>
</section>

{{-- PRODUK UNGGULAN --}}
@if ($featuredProducts->isNotEmpty())
<section class="section">
    <div class="container-page">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="eyebrow">{{ __('Produk unggulan') }}</p>
                <h2 class="section-title">{{ __('Paling banyak dipesan pelanggan industri') }}</h2>
            </div>
            <a href="{{ route('catalog.index') }}" class="btn-link">{{ __('Lihat semua :count produk', ['count' => $activeProductCount]) }} →</a>
        </div>

        <div class="mt-10 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($featuredProducts as $product)
                <x-product-card :product="$product" />
            @endforeach
        </div>
    </div>
</section>
@endif

{{-- CARA MEMESAN + CTA KE KATALOG --}}
<section class="section section-alt">
    <div class="container-page">
        <div class="mx-auto max-w-3xl text-center">
            <p class="eyebrow">{{ __('Cara memesan') }}</p>
            <h2 class="section-title">{{ __('Tiga langkah, tanpa perlu daftar akun') }}</h2>
        </div>

        <ol class="mx-auto mt-10 grid max-w-5xl gap-8 md:grid-cols-3">
            @foreach ([
                [__('Jelajahi produk'), __('Cari di katalog berdasarkan kategori atau material yang Anda butuhkan.')],
                [__('Pilih produk'), __('Klik "+ Tambah ke Daftar Permintaan", lalu isi jumlah, ukuran, dan warna di Daftar Permintaan.')],
                [__('Ajukan via WhatsApp'), __('Klik "Ajukan Permintaan via WhatsApp". Tim Marketing kami membalas dengan ketersediaan & harga.')],
            ] as $i => [$title, $body])
                <li class="text-center">
                    <span class="mx-auto flex h-10 w-10 items-center justify-center rounded-full bg-red-600 text-sm font-black text-onaccent">{{ $i + 1 }}</span>
                    <h3 class="mt-4 font-bold text-white">{{ $title }}</h3>
                    <p class="mt-1.5 text-sm leading-relaxed text-slate-400">{{ $body }}</p>
                </li>
            @endforeach
        </ol>

        <div class="mt-12 flex justify-center">
            <a href="{{ route('catalog.index') }}" class="btn btn-primary btn-lg">{{ __('Mulai dari Katalog') }}</a>
        </div>
    </div>
</section>

@endsection
