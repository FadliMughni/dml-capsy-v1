@extends('layouts.app')

@section('title', __('Tanya Ketersediaan & Penawaran').' - PT Duta Mitra Luhur')
@section('meta_description', __('Formulir Tanya Ketersediaan PT Duta Mitra Luhur: tanyakan stok, ukuran, dan penawaran harga produk karet tanpa perlu login.'))

{{--
    Halaman Penawaran / Form Tanya Ketersediaan (FR-06, laporan Gambar IV.51).
    Data pemohon + rincian spesifikasi produk → disimpan sebagai "Inquiry Baru" → diarahkan ke WhatsApp (wa.me).
--}}
@section('content')
@php
    $oldProduct = old('product_id', $selected?->id);
    $isCustom = old('product_id') === '' || (! $selected && ($prefill['custom'] !== '' || old('product_name')));
    $sizes = $selected?->productVariants->where('type', 'ukuran') ?? collect();
@endphp

<section class="border-b border-slate-800">
    <div class="container-page py-10 sm:py-12">
        <nav class="text-xs text-slate-400" aria-label="Breadcrumb">
            <a href="{{ route('home') }}" class="hover:text-white">{{ __('Beranda') }}</a>
            <span class="mx-1.5" aria-hidden="true">/</span>
            <a href="{{ route('contact') }}" class="hover:text-white">{{ __('Kontak & Penawaran') }}</a>
            <span class="mx-1.5" aria-hidden="true">/</span>
            <span class="text-slate-200" aria-current="page">{{ __('Tanya Ketersediaan') }}</span>
        </nav>
        <p class="eyebrow mt-4">{{ __('Layanan permintaan penawaran B2B') }}</p>
        <h1 class="mt-2 text-3xl font-extrabold tracking-tight text-white sm:text-4xl">{{ __('Formulir Tanya Ketersediaan & Penawaran') }}</h1>
        <p class="section-lead">
            {{ __('Isi kebutuhan produk Anda tanpa perlu login. Sistem menerbitkan nomor inquiry resmi, lalu WhatsApp Tim Marketing terbuka otomatis dengan pesan yang sudah terisi.') }}
        </p>
    </div>
</section>

<section class="section">
    <div class="container-page grid gap-10 lg:grid-cols-12">
        <form method="POST" action="{{ route('inquiry.store') }}" class="space-y-8 lg:col-span-8" novalidate>
            @csrf

            @if ($errors->any())
                <div class="rounded-xl border border-red-400/40 bg-red-400/10 px-4 py-3 text-sm text-red-300" role="alert">
                    <p class="font-bold">{{ __('Periksa kembali isian berikut:') }}</p>
                    <ul class="mt-1 list-disc space-y-0.5 pl-5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            {{-- 1. Data pemohon --}}
            <fieldset class="rounded-2xl border border-slate-800 bg-slate-900/60 p-5 sm:p-6">
                <legend class="px-1 text-base font-bold text-white">1. {{ __('Data Pemohon / Kontak PIC') }}</legend>
                @if ($member)
                    <p class="mt-1 text-xs text-slate-400">{{ __('Terisi otomatis dari akun Member Anda. Inquiry ini juga tersimpan di Member Portal.') }}</p>
                @endif
                <div class="mt-4 grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="name" class="label">{{ __('Nama lengkap / PIC') }} <span class="text-red-400">*</span></label>
                        <input id="name" name="name" value="{{ old('name', $member?->name) }}" required maxlength="150" autocomplete="name" class="field"
                               placeholder="{{ __('Contoh: Budi Santoso') }}" @error('name') aria-invalid="true" @enderror>
                    </div>
                    <div>
                        <label for="company" class="label">{{ __('Nama perusahaan') }} <span class="font-normal text-slate-500">{{ __('(opsional)') }}</span></label>
                        <input id="company" name="company" value="{{ old('company', $member?->company) }}" maxlength="150" autocomplete="organization" class="field"
                               placeholder="{{ __('Contoh: PT Maju Jaya') }}">
                    </div>
                    <div>
                        <label for="phone" class="label">{{ __('Nomor WhatsApp') }} <span class="text-red-400">*</span></label>
                        <input id="phone" name="phone" type="tel" inputmode="tel" value="{{ old('phone', $member?->phone) }}" required maxlength="25" autocomplete="tel" class="field"
                               placeholder="081234567890" aria-describedby="phone-help" @error('phone') aria-invalid="true" @enderror>
                        <p id="phone-help" class="mt-1 text-xs text-slate-500">{{ __('Dipakai Tim Marketing untuk mengirim hasil pengecekan & penawaran.') }}</p>
                    </div>
                    <div>
                        <label for="email" class="label">Email <span class="font-normal text-slate-500">{{ __('(opsional)') }}</span></label>
                        <input id="email" name="email" type="email" value="{{ old('email', $member?->email) }}" maxlength="150" autocomplete="email" class="field"
                               placeholder="{{ __('nama@perusahaan.co.id') }}" @error('email') aria-invalid="true" @enderror>
                    </div>
                </div>
            </fieldset>

            {{-- 2. Rincian spesifikasi produk --}}
            <fieldset class="rounded-2xl border border-slate-800 bg-slate-900/60 p-5 sm:p-6">
                <legend class="px-1 text-base font-bold text-white">2. {{ __('Rincian Spesifikasi Produk') }}</legend>
                <div class="mt-4 grid gap-4 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <label for="product_id" class="label">{{ __('Produk') }} <span class="text-red-400">*</span></label>
                        <select id="product_id" name="product_id" class="field" data-product-select @error('product_id') aria-invalid="true" @enderror>
                            <option value="" @selected($isCustom || ! $oldProduct)>{{ __('— Produk custom / tidak ada di katalog —') }}</option>
                            @foreach ($products->groupBy(fn ($p) => $p->category?->name) as $category => $items)
                                <optgroup label="{{ $category }}">
                                    @foreach ($items as $product)
                                        <option value="{{ $product->id }}" @selected(! $isCustom && (int) $oldProduct === $product->id)>{{ $product->name }}</option>
                                    @endforeach
                                </optgroup>
                            @endforeach
                        </select>
                    </div>
                    <div class="sm:col-span-2" data-custom-name>
                        <label for="product_name" class="label">{{ __('Nama produk custom') }} <span class="text-red-400">*</span></label>
                        <input id="product_name" name="product_name" value="{{ old('product_name', $prefill['custom']) }}" maxlength="200" class="field"
                               placeholder="{{ __('Contoh: Karet peredam mesin diameter 80 mm') }}" @error('product_name') aria-invalid="true" @enderror>
                    </div>
                    <div>
                        <label for="size" class="label">{{ __('Ukuran / dimensi') }} <span class="font-normal text-slate-500">{{ __('(opsional)') }}</span></label>
                        <input id="size" name="size" value="{{ old('size', $prefill['size']) }}" maxlength="150" class="field" list="size-options"
                               placeholder="{{ __('Contoh: ID 50 mm, tebal 6 mm') }}">
                        @if ($sizes->isNotEmpty())
                            <datalist id="size-options">
                                @foreach ($sizes as $size)<option value="{{ $size->value }}">@endforeach
                            </datalist>
                        @endif
                    </div>
                    <div>
                        <label for="variant" class="label">{{ __('Warna / varian / material') }} <span class="font-normal text-slate-500">{{ __('(opsional)') }}</span></label>
                        <input id="variant" name="variant" value="{{ old('variant') }}" maxlength="150" class="field" placeholder="{{ __('Contoh: hitam, NBR Shore A 70') }}">
                    </div>
                    <div>
                        <label for="quantity" class="label">{{ __('Jumlah') }} <span class="text-red-400">*</span></label>
                        <input id="quantity" name="quantity" type="number" inputmode="numeric" min="1" step="1" required value="{{ old('quantity', $prefill['quantity']) }}" class="field" @error('quantity') aria-invalid="true" @enderror>
                    </div>
                    <div>
                        <label for="unit" class="label">{{ __('Satuan') }} <span class="text-red-400">*</span></label>
                        <select id="unit" name="unit" class="field">
                            @foreach ($units as $unit)
                                <option value="{{ $unit }}" @selected(old('unit', $selected?->orderUnit() ?? 'Pcs') === $unit)>{{ __($unit) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="sm:col-span-2">
                        <label for="notes" class="label">{{ __('Catatan kebutuhan') }} <span class="font-normal text-slate-500">{{ __('(opsional)') }}</span></label>
                        <textarea id="notes" name="notes" rows="3" maxlength="1500" class="field"
                                  placeholder="{{ __('Contoh: butuh sertifikat uji, kirim bertahap, sesuai sampel/gambar teknik') }}">{{ old('notes') }}</textarea>
                    </div>
                </div>
            </fieldset>

            <div class="rounded-xl border border-slate-800 px-4 py-3 text-xs leading-relaxed text-slate-400">
                <p><strong class="text-slate-200">{{ __('Pemberitahuan penggunaan data.') }}</strong>
                    {{ __('Data yang Anda isi hanya digunakan PT Duta Mitra Luhur untuk memproses inquiry dan menghubungi Anda, serta hanya dapat diakses oleh tim internal yang berwenang.') }}</p>
                <p class="mt-2"><strong class="text-slate-200">{{ __('Pengalihan ke WhatsApp.') }}</strong>
                    {{ __('Setelah dikirim, inquiry tersimpan di sistem kami terlebih dahulu, kemudian WhatsApp Tim Marketing terbuka dengan pesan yang sudah terisi.') }}</p>
            </div>

            <button type="submit" class="btn btn-primary btn-lg w-full sm:w-auto">{{ __('Kirim Inquiry & Buka WhatsApp') }} →</button>
        </form>

        <aside class="lg:col-span-4">
            <div class="rounded-2xl border border-slate-800 p-5 lg:sticky lg:top-24">
                <h2 class="font-bold text-white">{{ __('Pertanyaan umum') }}</h2>
                <div class="mt-2 divide-y divide-slate-800">
                    @include('pages.partials.inquiry-faq')
                </div>
            </div>
        </aside>
    </div>
</section>
@endsection

@push('scripts')
<script>
(function () {
    var select = document.querySelector('[data-product-select]');
    var custom = document.querySelector('[data-custom-name]');
    if (!select || !custom) return;
    function sync() { custom.hidden = select.value !== ''; }
    select.addEventListener('change', sync);
    sync();
})();
</script>
@endpush
