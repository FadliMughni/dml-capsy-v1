@extends('layouts.app')

@section('title', __('Profil Perusahaan').' - PT Duta Mitra Luhur')
@section('meta_description', __('Profil resmi PT Duta Mitra Luhur (Duta Rubber): manufaktur produk karet di Tangerang, Banten sejak 2010 — visi misi, sasaran mutu, dan fasilitas produksi.'))

{{-- Satu tujuan: membangun kepercayaan terhadap perusahaan. Konten teks dikelola Marketing (PBI 24). --}}
@section('content')

{{-- PROFIL --}}
<section class="border-b border-slate-800">
    <div class="container-page grid items-center gap-10 py-10 sm:py-14 lg:grid-cols-12">
        <div class="lg:col-span-7">
            <nav class="text-xs text-slate-400" aria-label="Breadcrumb">
                <a href="{{ route('home') }}" class="hover:text-white">{{ __('Beranda') }}</a>
                <span class="mx-1.5" aria-hidden="true">/</span>
                <span class="text-slate-200" aria-current="page">{{ __('Profil Perusahaan') }}</span>
            </nav>
            <h1 class="mt-3 text-3xl font-black uppercase tracking-tight text-white sm:text-5xl">{{ $companyProfile->company_name }}</h1>
            @if ($companyProfile->brand_name || $companyProfile->tagline)
                <p class="mt-2 font-bold text-red-400">
                    <span class="uppercase">{{ $companyProfile->brand_name }}</span>@if ($companyProfile->brand_name && $companyProfile->tagline) — @endif{{ $companyProfile->tagline }}
                </p>
            @endif
            @if ($companyProfile->founded_info)
                <p class="mt-3 text-sm text-slate-400">{{ $companyProfile->founded_info }}</p>
            @endif
            <p class="mt-5 whitespace-pre-line leading-relaxed text-slate-300">{{ $companyProfile->description }}</p>
            <p class="mt-4 text-sm text-slate-400"><span class="font-semibold text-slate-200">{{ __('Lokasi pabrik:') }}</span> {{ $companyProfile->address }}</p>
        </div>
        <div class="lg:col-span-5">
            <img src="/images/factory/machines/production-line-kmk.jpg" alt="{{ __('Lini produksi pabrik PT Duta Mitra Luhur di Sentra Bitung') }}"
                 class="aspect-[4/3] w-full rounded-2xl object-cover">
        </div>
    </div>
</section>

{{-- VISI & MISI --}}
<section class="section section-alt">
    <div class="container-page grid gap-12 lg:grid-cols-2">
        <div>
            <p class="eyebrow">{{ __('Visi') }}</p>
            <blockquote class="mt-3 border-l-2 border-red-600 pl-5 text-lg font-semibold leading-relaxed text-white sm:text-xl">
                “{{ $companyProfile->vision }}”
            </blockquote>
        </div>
        <div>
            <p class="eyebrow">{{ __('Misi') }}</p>
            <ol class="mt-3 space-y-3 text-sm leading-relaxed text-slate-300">
                @foreach ($companyProfile->missionItems() as $mission)
                    <li class="flex gap-3">
                        <span class="font-bold text-red-400" aria-hidden="true">{{ $loop->iteration }}.</span>
                        <span>{{ $mission }}</span>
                    </li>
                @endforeach
            </ol>
        </div>
    </div>
</section>

{{-- SASARAN MUTU --}}
<section class="section">
    <div class="container-page">
        <p class="eyebrow">{{ __('Sasaran mutu') }}</p>
        <h2 class="section-title">{{ __('Komitmen kami kepada pelanggan') }}</h2>
        <dl class="mt-10 grid gap-8 md:grid-cols-3">
            @foreach ([
                ['99%', __('Delivery on time'), __('Target pengiriman tepat waktu agar rantai pasok dan produksi pelanggan tidak terhenti.')],
                ['0%', __('Zero claim customer'), __('Quality control berlapis dan inspeksi metal detector untuk meminimalkan klaim pelanggan.')],
                [__('Stabil'), __('Pertumbuhan omzet'), __('Perluasan kemitraan regional dan diversifikasi lini produk karet.')],
            ] as [$value, $label, $body])
                <div class="border-t-2 border-red-600 pt-5">
                    <dt class="text-sm font-bold uppercase tracking-wide text-slate-300">{{ $label }}</dt>
                    <dd class="mt-1 text-4xl font-black text-white">{{ $value }}</dd>
                    <dd class="mt-2 text-sm leading-relaxed text-slate-400">{{ $body }}</dd>
                </div>
            @endforeach
        </dl>
    </div>
</section>

{{-- FASILITAS PRODUKSI --}}
<section class="section section-alt">
    <div class="container-page">
        <p class="eyebrow">{{ __('Fasilitas produksi') }}</p>
        <h2 class="section-title">{{ __('Mesin yang kami miliki dan operasikan sendiri') }}</h2>
        <p class="section-lead">{{ __('Seluruh proses — dari pencampuran kompon hingga inspeksi akhir — dilakukan di pabrik Sentra Bitung, Tangerang.') }}</p>

        <div class="mt-10 grid gap-x-6 gap-y-10 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ([
                ['hydrolic-press-rubber.jpg', __('Mesin Hydraulic Press Rubber'), __('Cetak & vulkanisasi sol sepatu, gasket, cincin seal, dan komponen presisi.')],
                ['press-rubber-line.jpg', __('Lini Mesin Press Paralel'), __('Stasiun cetak ganda untuk produksi ribuan pasang sol dan komponen per hari.')],
                ['mesin-kneader.jpg', __('Mesin Kneader'), __('Pencampur tertutup untuk karet mentah, karbon, sulfur, dan aditif agar kompon homogen.')],
                ['mesin-open-mill.jpg', __('Mesin Open Mill'), __('Menghaluskan kompon, meratakan tebal lembaran, dan pendinginan sebelum dicetak.')],
                ['mesin-cutting-kukdong.jpg', __('Mesin Cutting Kuk Dong'), __('Potong pola lembaran kompon, sol, dan gasket dengan akurasi dimensi tinggi.')],
                ['mesin-cutting-rubber.jpg', __('Mesin Cutting Rubber'), __('Potong balok kompon dan lembaran karet tebal sesuai bobot standar.')],
                ['trimming-line.jpg', __('Mesin Trimming'), __('Membuang sisa pinggiran cetakan (flash) agar hasil akhir rapi.')],
                ['mesin-metal-detector-panel.jpg', __('Mesin Metal Detector'), __('Memastikan produk bebas kontaminasi jarum, kawat, atau logam asing.')],
                ['production-line-kmk.jpg', __('Dedicated Line PT KMK'), __('Lini khusus untuk pesanan volume tinggi dengan alur kerja standar ekspor.')],
            ] as [$image, $title, $body])
                <figure>
                    <img src="/images/factory/machines/{{ $image }}" alt="{{ $title }}" loading="lazy" class="aspect-[4/3] w-full rounded-xl bg-slate-900 object-cover">
                    <figcaption class="mt-3">
                        <span class="block font-bold text-white">{{ $title }}</span>
                        <span class="mt-1 block text-sm leading-relaxed text-slate-400">{{ $body }}</span>
                    </figcaption>
                </figure>
            @endforeach
        </div>
    </div>
</section>

{{-- MITRA --}}
<section class="section">
    <div class="container-page">
        <p class="eyebrow">{{ __('Mitra kerja sama') }}</p>
        <h2 class="section-title">{{ __('Dipercaya perusahaan industri nasional') }}</h2>
        <ul class="mt-8 grid gap-x-8 gap-y-5 text-sm sm:grid-cols-2 lg:grid-cols-3">
            @foreach ([
                ['PT KMK Global Sports', __('Manufaktur alas kaki brand multinasional')],
                ['PT HTM Indonesia', __('Industri komponen dan fabrikasi manufaktur')],
                ['PT Karya Sukses Bersama', __('Pengadaan produk karet dan perlengkapan teknik')],
                ['PT Sinar Agung Gumilang', __('Distribusi suku cadang otomotif & industri')],
                ['CV Fikaru Rubber', __('Perdagangan & perakitan komponen karet')],
                [__('Mitra industri lainnya'), __('Pabrik, karoseri, dan distributor di Indonesia')],
            ] as [$name, $desc])
                <li class="border-l-2 border-slate-700 pl-4">
                    <span class="block font-bold text-white">{{ $name }}</span>
                    <span class="text-slate-400">{{ $desc }}</span>
                </li>
            @endforeach
        </ul>
    </div>
</section>

{{-- CTA --}}
<section class="section section-alt">
    <div class="container-page text-center">
        <h2 class="section-title">{{ __('Siap melihat produk kami?') }}</h2>
        <p class="section-lead mx-auto">{{ __('Jelajahi katalog produk atau langsung ajukan permintaan ketersediaan dan penawaran.') }}</p>
        <div class="mt-8 flex flex-col items-center justify-center gap-3 sm:flex-row">
            <a href="{{ route('catalog.index') }}" class="btn btn-primary btn-lg">{{ __('Jelajahi Katalog') }}</a>
            <a href="{{ route('inquiry.create') }}" class="btn btn-secondary btn-lg">{{ __('Ajukan Penawaran') }}</a>
        </div>
    </div>
</section>

@endsection
