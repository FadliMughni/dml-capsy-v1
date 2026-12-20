@extends('layouts.app')

@section('title', __('Daftar Permintaan').' - PT Duta Mitra Luhur')
@section('meta_description', __('Daftar produk yang ingin Anda pesan dari PT Duta Mitra Luhur. Kirim sekaligus via WhatsApp.'))

@section('content')
<div id="orderListApp"
     data-store-url="{{ route('order-list.store') }}"
     data-catalog-url="{{ route('catalog.index') }}"
     data-wa-number="{{ $salesWhatsApp }}"
     data-units='@json($units)'>

    <section class="border-b border-slate-800">
        <div class="container-page py-10 sm:py-12">
            <nav class="text-xs text-slate-400" aria-label="Breadcrumb">
                <a href="{{ route('home') }}" class="hover:text-white">{{ __('Beranda') }}</a>
                <span class="mx-1.5" aria-hidden="true">/</span>
                <a href="{{ route('catalog.index') }}" class="hover:text-white">{{ __('Katalog Produk') }}</a>
                <span class="mx-1.5" aria-hidden="true">/</span>
                <span class="text-slate-200" aria-current="page">{{ __('Daftar Permintaan') }}</span>
            </nav>
            <h1 class="mt-3 text-3xl font-extrabold tracking-tight text-white sm:text-4xl">{{ __('Daftar Permintaan') }}</h1>
            <p class="section-lead">
                {{ __('Periksa produk yang Anda pilih, isi jumlahnya, lalu kirim sekaligus via WhatsApp. Ukuran, warna, dan catatan boleh dikosongkan.') }}
            </p>
        </div>
    </section>

    <section class="section">
        <div class="container-page grid gap-10 lg:grid-cols-12">

            {{-- DAFTAR PRODUK --}}
            <div class="lg:col-span-8">
                {{-- Keadaan kosong --}}
                <div data-empty class="hidden py-10 text-center">
                    <h2 class="text-xl font-bold text-white">{{ __('Daftar Permintaan masih kosong') }}</h2>
                    <p class="mx-auto mt-2 max-w-md text-sm text-slate-400">
                        {!! __('Buka katalog lalu klik :button pada produk yang Anda butuhkan. Produk yang tidak ada di katalog bisa ditambahkan sebagai produk custom.', ['button' => '<strong class="text-slate-200">'.e(__('+ Tambah ke Daftar Pesanan')).'</strong>']) !!}
                    </p>
                    <div class="mt-6 flex flex-wrap justify-center gap-3">
                        <a href="{{ route('catalog.index') }}" class="btn btn-primary">{{ __('Jelajahi Katalog') }}</a>
                        <button type="button" class="btn btn-secondary" data-add-custom>{{ __('+ Tambah produk custom') }}</button>
                    </div>
                </div>

                <div data-when-filled class="hidden">
                    <div class="flex items-center justify-between gap-4 border-b border-slate-800 pb-4">
                        <h2 class="text-lg font-bold text-white">{{ __('Produk dipilih') }} <span class="font-normal text-slate-400">(<span data-summary-count>{{ __(':count produk', ['count' => 0]) }}</span>)</span></h2>
                        <a href="{{ route('catalog.index') }}" class="btn-link text-xs">← {{ __('Tambah dari katalog') }}</a>
                    </div>

                    <ul data-items class="divide-y divide-slate-800" aria-label="{{ __('Produk dalam Daftar Permintaan') }}"></ul>

                    <div id="produk-custom" class="flex flex-col gap-3 border-t border-slate-800 pt-6 sm:flex-row sm:items-center sm:justify-between">
                        <p class="text-sm text-slate-400">{{ __('Produk yang Anda cari tidak ada di katalog?') }}</p>
                        <button type="button" class="btn btn-secondary btn-sm" data-add-custom>{{ __('+ Tambah produk custom') }}</button>
                    </div>
                </div>

                <noscript>
                    <p class="py-10 text-center text-sm text-amber-300">{{ __('Daftar Permintaan memerlukan JavaScript. Silakan aktifkan JavaScript, atau hubungi kami langsung via WhatsApp.') }}</p>
                </noscript>
            </div>

            {{-- RINGKASAN & KIRIM --}}
            <aside class="lg:col-span-4">
                <div class="space-y-5 lg:sticky lg:top-28">
                    <div data-when-filled class="hidden rounded-2xl border border-slate-800 bg-slate-900 p-6">
                        <h2 class="font-bold text-white">{{ __('Ringkasan') }}</h2>
                        <p class="mt-1 text-sm text-slate-400">{!! __(':count siap dikirim ke Tim Marketing.', ['count' => '<span data-summary-count>'.e(__(':count produk', ['count' => 0])).'</span>']) !!}</p>

                        <p data-form-error class="mt-4 hidden rounded-lg border border-red-500/50 bg-red-950/60 px-3 py-2 text-sm text-red-200" role="alert"></p>

                        <button type="button" class="btn btn-wa mt-5 w-full" data-open-send>
                            <svg class="h-5 w-5" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path d="M12.04 2C6.58 2 2.13 6.45 2.13 11.91c0 1.75.46 3.45 1.32 4.95L2.05 22l5.25-1.38c1.45.79 3.08 1.21 4.74 1.21 5.46 0 9.91-4.45 9.91-9.91C21.95 6.45 17.5 2 12.04 2z"/></svg>
                            {{ __('Kirim Permintaan via WhatsApp') }}
                        </button>
                        <p class="mt-3 text-xs leading-relaxed text-slate-500">
                            {{ __('Permintaan dicatat dengan nomor LOI, lalu WhatsApp terbuka dengan pesan berisi daftar produk Anda. Belum mengikat sebagai pembelian.') }}
                        </p>

                        <div class="mt-5 flex items-center justify-between border-t border-slate-800 pt-4">
                            <a href="{{ route('catalog.index') }}" class="btn-link text-xs">← {{ __('Kembali ke katalog') }}</a>
                            <button type="button" class="btn-danger-link text-xs" data-clear>{{ __('Kosongkan daftar') }}</button>
                        </div>
                    </div>

                    <div>
                        <h2 class="font-bold text-white">{{ __('Cara memesan') }}</h2>
                        <div class="mt-2 divide-y divide-slate-800 border-y border-slate-800 text-sm">
                            @include('pages.partials.order-faq')
                        </div>
                    </div>
                </div>
            </aside>
        </div>
    </section>
</div>

{{-- MODAL: data opsional sebelum kirim --}}
<dialog id="sendDialog" aria-labelledby="sendDialogTitle"
        class="m-auto w-[calc(100%-2rem)] max-w-lg rounded-2xl border border-slate-700 bg-slate-900 p-0 text-slate-100 backdrop:bg-black/70">
    <form method="dialog" class="p-6" novalidate>
        <div class="flex items-start justify-between gap-4">
            <div>
                <h2 id="sendDialogTitle" class="text-lg font-bold text-white">{{ __('Satu langkah lagi') }}</h2>
                <p class="mt-1 text-sm text-slate-400">{!! __('Semua kolom :optional — membantu tim kami menyapa dan membalas Anda.', ['optional' => '<strong class="text-slate-200">'.e(__('opsional')).'</strong>']) !!}</p>
            </div>
            <button type="button" class="rounded-md px-2 text-slate-400 hover:text-white" data-close-dialog aria-label="{{ __('Tutup') }}">✕</button>
        </div>

        <div class="mt-5 space-y-4">
            <div>
                <label for="loi-name" class="label">{{ __('Nama') }}</label>
                <input id="loi-name" name="name" value="{{ $member?->name }}" class="field" maxlength="150" autocomplete="name" placeholder="{{ __('Contoh: Budi Santoso') }}">
            </div>
            <div>
                <label for="loi-company" class="label">{{ __('Nama perusahaan') }}</label>
                <input id="loi-company" name="company" value="{{ $member?->company }}" class="field" maxlength="150" autocomplete="organization" placeholder="{{ __('Contoh: PT Maju Jaya') }}">
            </div>
            <div>
                <label for="loi-email" class="label">Email</label>
                <input id="loi-email" name="email" type="email" value="{{ $member?->email }}" class="field" maxlength="150" autocomplete="email" placeholder="{{ __('nama@perusahaan.co.id') }}">
            </div>
        </div>

        <div data-dialog-error class="mt-5 hidden rounded-lg border border-red-500/50 bg-red-950/60 px-4 py-3 text-sm text-red-100" role="alert"></div>

        <div class="mt-6 flex flex-col-reverse gap-3 sm:flex-row sm:items-center sm:justify-end">
            <button type="button" class="btn btn-secondary" data-send="skip" data-label-idle="{{ __('Lewati & Kirim') }}">
                <span data-label>{{ __('Lewati & Kirim') }}</span>
            </button>
            <button type="button" class="btn btn-wa" data-send="with-contact" data-label-idle="{{ __('Kirim via WhatsApp') }}">
                <svg data-spinner class="hidden h-4 w-4 animate-spin" viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" class="opacity-25"/><path fill="currentColor" class="opacity-75" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"/></svg>
                <span data-label>{{ __('Kirim via WhatsApp') }}</span>
            </button>
        </div>
    </form>
</dialog>
@endsection
