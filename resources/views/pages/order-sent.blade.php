@extends('layouts.app')

@section('title', __('Permintaan Terkirim').' · '.$inquiry->inquiry_number.' - PT Duta Mitra Luhur')

@section('content')
@php($waBlocked = request()->query('wa') === '0')

<section class="section">
    <div class="container-page max-w-2xl text-center">
        <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-emerald-600 text-2xl font-black text-onaccent" aria-hidden="true">✓</div>
        <h1 class="mt-6 text-2xl font-extrabold text-white sm:text-3xl">{{ __('Permintaan Anda sudah kami terima') }}</h1>
        <p class="mt-3 text-slate-400">{{ __('Nomor permintaan Anda:') }}</p>
        <p class="mt-1 font-mono text-2xl font-black tracking-wider text-white sm:text-3xl">{{ $inquiry->inquiry_number }}</p>

        <p class="mx-auto mt-6 max-w-lg text-sm leading-relaxed text-slate-300">
            @if ($waBlocked)
                {{ __('WhatsApp belum terbuka otomatis (kemungkinan diblokir browser). Klik tombol di bawah untuk mengirim pesan berisi daftar produk Anda ke Tim Marketing.') }}
            @else
                {!! __('WhatsApp telah dibuka di tab baru dengan pesan berisi daftar produk Anda — tinggal tekan :send di WhatsApp. Jika tab WhatsApp tidak muncul, gunakan tombol di bawah.', ['send' => '<strong>'.e(__('Kirim')).'</strong>']) !!}
            @endif
        </p>

        <div class="mt-8 flex flex-col items-center justify-center gap-3 sm:flex-row">
            <a href="{{ $inquiry->whatsapp_url }}" target="_blank" rel="noopener noreferrer" class="btn btn-wa btn-lg">
                {{ $waBlocked ? __('Buka WhatsApp') : __('Buka WhatsApp lagi') }}
            </a>
            <a href="{{ route('catalog.index') }}" class="btn-link">{{ __('Kembali ke katalog') }}</a>
        </div>
    </div>
</section>

<section class="section section-alt">
    <div class="container-page max-w-2xl">
        <h2 class="font-bold text-white">{{ __('Ringkasan permintaan') }}</h2>
        <ol class="mt-4 divide-y divide-slate-800 border-y border-slate-800 text-sm">
            @foreach ($inquiry->items as $item)
                <li class="flex flex-col gap-1 py-3 sm:flex-row sm:items-baseline sm:justify-between">
                    <span class="font-semibold text-white">{{ $loop->iteration }}. {{ $item->product_name }}@if ($item->is_custom) <span class="font-normal text-slate-400">({{ __('custom') }})</span>@endif</span>
                    <span class="text-slate-300">
                        {{ number_format($item->quantity, 0, ',', '.') }} {{ __($item->unit) }}@if ($item->size) · {{ $item->size }}@endif @if ($item->variant) · {{ $item->variant }}@endif
                    </span>
                </li>
            @endforeach
        </ol>
        <p class="mt-4 text-xs text-slate-500">{{ __('Simpan nomor permintaan ini. Tim Marketing akan membalas di WhatsApp dengan informasi ketersediaan, harga, dan estimasi produksi.') }}</p>
    </div>
</section>
@endsection
