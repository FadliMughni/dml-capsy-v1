@extends('layouts.app')

@section('title', 'Kontak - PT Duta Mitra Luhur')
@section('meta_description', 'Alamat pabrik, telepon, email, jam operasional, dan WhatsApp PT Duta Mitra Luhur (Duta Rubber).')

{{-- Satu tujuan: menghubungi perusahaan. Tanpa formulir — pemesanan produk lewat Daftar Permintaan. --}}
@section('content')
@php($mapQuery = rawurlencode($companyProfile->company_name.', '.$companyProfile->address))

<section class="border-b border-slate-800">
    <div class="container-page py-10 sm:py-14">
        <nav class="text-xs text-slate-400" aria-label="Breadcrumb">
            <a href="{{ route('home') }}" class="hover:text-white">Beranda</a>
            <span class="mx-1.5" aria-hidden="true">/</span>
            <span class="text-slate-200" aria-current="page">Kontak</span>
        </nav>
        <h1 class="mt-3 text-3xl font-extrabold tracking-tight text-white sm:text-4xl">Hubungi Kami</h1>
        <p class="section-lead">
            Untuk pertanyaan umum, hubungi kami via WhatsApp atau telepon. Untuk memesan produk, gunakan
            <a href="{{ route('order-list.index') }}" class="font-semibold text-red-400 hover:underline">Daftar Permintaan</a>.
        </p>
    </div>
</section>

<section class="section">
    <div class="container-page grid gap-12 lg:grid-cols-12">
        <div class="lg:col-span-5">
            <dl class="space-y-6 text-sm">
                <div>
                    <dt class="eyebrow">Alamat pabrik & kantor</dt>
                    <dd class="mt-2 leading-relaxed text-slate-200">
                        <strong class="block text-white">{{ $companyProfile->company_name }}@if ($companyProfile->brand_name) ({{ $companyProfile->brand_name }})@endif</strong>
                        {{ $companyProfile->address }}
                    </dd>
                </div>
                <div>
                    <dt class="eyebrow">Telepon</dt>
                    <dd class="mt-2 text-slate-200">
                        <a href="{{ $companyProfile->phoneHref() }}" class="hover:text-white hover:underline">{{ $companyProfile->phone }}</a>
                        @if ($companyProfile->fax)<span class="block text-slate-400">Fax: {{ $companyProfile->fax }}</span>@endif
                    </dd>
                </div>
                <div>
                    <dt class="eyebrow">WhatsApp</dt>
                    <dd class="mt-2 text-slate-200">{{ $companyProfile->whatsapp }}</dd>
                </div>
                <div>
                    <dt class="eyebrow">Email</dt>
                    <dd class="mt-2"><a href="mailto:{{ $companyProfile->email }}" class="break-all text-slate-200 hover:text-white hover:underline">{{ $companyProfile->email }}</a></dd>
                </div>
                @if ($companyProfile->operatingHourLines())
                    <div>
                        <dt class="eyebrow">Jam operasional</dt>
                        <dd class="mt-2 space-y-0.5 text-slate-200">
                            @foreach ($companyProfile->operatingHourLines() as $line)
                                <span class="block">{{ $line }}</span>
                            @endforeach
                        </dd>
                    </div>
                @endif
            </dl>

            <a href="https://wa.me/{{ $companyProfile->whatsappNumber() }}?text={{ rawurlencode('Halo Tim Marketing PT Duta Mitra Luhur (Duta Rubber), saya ingin bertanya.') }}"
               target="_blank" rel="noopener noreferrer" class="btn btn-wa mt-8 w-full sm:w-auto">
                Chat via WhatsApp
            </a>
        </div>

        <div class="lg:col-span-7">
            <h2 class="sr-only">Peta lokasi</h2>
            <iframe title="Peta lokasi {{ $companyProfile->company_name }}"
                    src="https://www.google.com/maps?q={{ $mapQuery }}&output=embed"
                    class="aspect-[4/3] w-full rounded-2xl border-0 bg-slate-900" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>
            <a href="{{ $companyProfile->maps_url ?: 'https://www.google.com/maps/search/?api=1&query='.$mapQuery }}" target="_blank" rel="noopener"
               class="btn-link mt-3">Buka di Google Maps ↗</a>
        </div>
    </div>
</section>
@endsection
