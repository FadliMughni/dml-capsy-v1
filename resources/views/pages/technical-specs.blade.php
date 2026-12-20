@extends('layouts.app')

@section('title', __('Spesifikasi Teknis').' - PT Duta Mitra Luhur')
@section('meta_description', __('Panduan karakteristik dan pemilihan kompon karet industri: perbandingan polimer, rentang suhu, ketahanan minyak, ozon, cuaca, abrasi, serta aplikasinya.'))

@use('App\Support\MaterialGuide')

{{-- Halaman Spesifikasi Teknis (laporan Gambar IV.52): tabel perbandingan polimer + konsultasi formula kompon (RFQ). --}}
@section('content')
<section class="border-b border-slate-800">
    <div class="container-page py-10 sm:py-14">
        <nav class="text-xs text-slate-400" aria-label="Breadcrumb">
            <a href="{{ route('home') }}" class="hover:text-white">{{ __('Beranda') }}</a>
            <span class="mx-1.5" aria-hidden="true">/</span>
            <span class="text-slate-200" aria-current="page">{{ __('Spesifikasi Teknis') }}</span>
        </nav>
        <p class="eyebrow mt-4">{{ __('Panduan teknis') }}</p>
        <h1 class="mt-2 text-3xl font-extrabold tracking-tight text-white sm:text-4xl">{{ __('Panduan Karakteristik & Pemilihan Kompon Karet Industri') }}</h1>
        <p class="section-lead">
            {{ __('Bandingkan jenis polimer berdasarkan rentang suhu dan ketahanannya terhadap minyak, ozon, cuaca, dan abrasi untuk memilih material yang sesuai kebutuhan operasional Anda.') }}
        </p>
    </div>
</section>

<section class="section">
    <div class="container-page">
        <h2 class="text-xl font-bold text-white">{{ __('Matriks Perbandingan Karakteristik Polimer') }}</h2>
        <div class="mt-6 overflow-x-auto">
            <table class="w-full min-w-[720px] text-left text-sm">
                <caption class="sr-only">{{ __('Perbandingan karakteristik material karet') }}</caption>
                <thead class="border-b border-slate-700 text-xs uppercase tracking-wider text-slate-400">
                    <tr>
                        <th scope="col" class="py-3 pr-4">{{ __('Polimer / tipe') }}</th>
                        <th scope="col" class="px-4 py-3">{{ __('Rentang suhu') }}</th>
                        <th scope="col" class="px-4 py-3">{{ __('Tahan minyak / oli') }}</th>
                        <th scope="col" class="px-4 py-3">{{ __('Tahan ozon & cuaca') }}</th>
                        <th scope="col" class="px-4 py-3">{{ __('Tahan abrasi') }}</th>
                        <th scope="col" class="py-3 pl-4">{{ __('Aplikasi utama') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-800">
                    @foreach ($materials as $key => $m)
                        <tr>
                            <th scope="row" class="py-3.5 pr-4">
                                <a href="{{ route('catalog.index', ['material' => [$key]]) }}#produk" class="font-bold text-red-400 underline-offset-4 hover:text-red-300 hover:underline">{{ $m['label'] }}</a>
                                <span class="block text-[11px] font-normal text-slate-500">{{ __(':count produk', ['count' => $materialCounts[$key] ?? 0]) }}</span>
                            </th>
                            <td class="whitespace-nowrap px-4 py-3.5 text-slate-200">{{ MaterialGuide::temperatureLabel($m['temperature']) }}</td>
                            @foreach (['oil', 'weather', 'abrasion'] as $prop)
                                <td class="px-4 py-3.5 font-semibold {{ $m[$prop] >= 4 ? 'text-emerald-400' : ($m[$prop] === 3 ? 'text-slate-200' : ($m[$prop] === 2 ? 'text-amber-300' : 'text-red-300')) }}">
                                    {{ MaterialGuide::levelLabel($m[$prop]) }}
                                </td>
                            @endforeach
                            <td class="py-3.5 pl-4 text-slate-300">{{ __($m['applications']) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <p class="mt-4 text-xs text-slate-500">
            {{ __('Nilai bersifat umum untuk kompon standar. Kebutuhan khusus (bahan kimia, tekanan, sertifikasi) bisa ditulis di kolom catatan formulir Tanya Ketersediaan.') }}
        </p>
    </div>
</section>

<section class="section section-alt">
    <div class="container-page max-w-3xl text-center">
        <h2 class="section-title">{{ __('Butuh rekomendasi khusus sesuai kondisi operasional?') }}</h2>
        <p class="section-lead mx-auto">{{ __('Ceritakan media kontak, suhu, tekanan, dan standar yang dibutuhkan. Tim kami akan merekomendasikan formula kompon yang tepat beserta penawarannya.') }}</p>
        <div class="mt-8 flex flex-col items-center justify-center gap-3 sm:flex-row">
            <a href="{{ route('inquiry.create', ['produk_custom' => __('Konsultasi formula kompon')]) }}" class="btn btn-primary btn-lg">{{ __('Konsultasikan Formula Kompon (RFQ)') }}</a>
            <a href="{{ route('catalog.index') }}" class="btn-link">{{ __('Lihat katalog produk') }}</a>
        </div>
    </div>
</section>
@endsection
