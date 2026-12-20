@extends('layouts.app')

@section('title', __('Inquiry Terkirim').' · '.$inquiry->inquiry_number.' - PT Duta Mitra Luhur')

{{-- UC-06 — inquiry sudah tersimpan; customer diarahkan ke WhatsApp perusahaan (wa.me). --}}
@section('content')
<section class="section">
    <div class="container-page max-w-2xl text-center">
        <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-emerald-600 text-2xl font-black text-onaccent" aria-hidden="true">✓</div>
        <h1 class="mt-6 text-2xl font-extrabold text-white sm:text-3xl">{{ __('Inquiry Anda sudah tersimpan') }}</h1>
        <p class="mt-3 text-slate-400">{{ __('Nomor inquiry Anda:') }}</p>
        <p class="mt-1 font-mono text-2xl font-black tracking-wider text-white sm:text-3xl">{{ $inquiry->inquiry_number }}</p>

        <p class="mx-auto mt-6 max-w-lg text-sm leading-relaxed text-slate-300" data-wa-countdown-text>
            {{ __('Anda akan diarahkan ke WhatsApp Tim Marketing dalam beberapa detik. Tekan Kirim di WhatsApp agar pesan berisi detail inquiry Anda terkirim.') }}
        </p>

        <div class="mt-8 flex flex-col items-center justify-center gap-3 sm:flex-row">
            <a href="{{ $inquiry->whatsapp_url }}" rel="noopener noreferrer" class="btn btn-wa btn-lg" data-wa-link>{{ __('Buka WhatsApp Sekarang') }}</a>
            <button type="button" class="btn-link" data-wa-cancel>{{ __('Tetap di halaman ini') }}</button>
        </div>
    </div>
</section>

<section class="section section-alt">
    <div class="container-page max-w-2xl">
        <h2 class="font-bold text-white">{{ __('Ringkasan inquiry') }}</h2>
        <dl class="mt-4 divide-y divide-slate-800 border-y border-slate-800 text-sm">
            @foreach ($inquiry->items as $item)
                <div class="flex flex-col gap-1 py-3 sm:flex-row sm:justify-between">
                    <dt class="font-semibold text-white">{{ $item->product_name }}@if ($item->is_custom) <span class="font-normal text-slate-400">({{ __('custom') }})</span>@endif</dt>
                    <dd class="text-slate-300">{{ number_format($item->quantity, 0, ',', '.') }} {{ __($item->unit) }}@if ($item->size) · {{ $item->size }}@endif @if ($item->variant) · {{ $item->variant }}@endif</dd>
                </div>
            @endforeach
        </dl>
        <p class="mt-4 text-xs text-slate-500">
            {{ __('Tim Marketing akan mengecek ketersediaan bahan ke Gudang lalu membalas via WhatsApp. Jika Anda melanjutkan ke transaksi, pesanan dapat dikonfirmasi dan dipantau di Member Portal.') }}
            <a href="{{ route('member.register') }}" class="font-semibold text-red-400 hover:underline">{{ __('Daftar Member') }}</a>
        </p>
    </div>
</section>
@endsection

@push('scripts')
<script>
(function () {
    var link = document.querySelector('[data-wa-link]');
    var timer = setTimeout(function () { window.location.href = link.href; }, 3000);
    document.querySelector('[data-wa-cancel]').addEventListener('click', function () {
        clearTimeout(timer);
        this.hidden = true;
        document.querySelector('[data-wa-countdown-text]').textContent = @json(__('Pengalihan dibatalkan. Gunakan tombol di atas untuk membuka WhatsApp kapan saja.'));
    });
})();
</script>
@endpush
