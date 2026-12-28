@extends('layouts.app')

@section('title', $product->name . ' - ' . __('Spesifikasi & Pemesanan') . ' | PT Duta Mitra Luhur')
@section('meta_description', $product->short_description)

@section('content')

@php
    $mainImage = $product->images->first();
    $sizes = $product->productVariants->where('type', 'ukuran');
    $otherVariants = $product->productVariants->where('type', '!=', 'ukuran');
    $materialKeys = $product->materialKeys();
@endphp

{{-- RINGKASAN + PEMESANAN --}}
<section class="border-b border-slate-800">
    <div class="container-page py-8 sm:py-12">
        <nav class="text-xs text-slate-400" aria-label="Breadcrumb">
            <a href="{{ route('home') }}" class="hover:text-white">{{ __('Beranda') }}</a>
            <span class="mx-1.5" aria-hidden="true">/</span>
            <a href="{{ route('catalog.index') }}" class="hover:text-white">{{ __('Katalog Produk') }}</a>
            <span class="mx-1.5" aria-hidden="true">/</span>
            <a href="{{ route('catalog.index', ['kategori' => $product->category->slug]) }}#produk" class="hover:text-white">{{ $product->category->name }}</a>
        </nav>

        <div class="mt-6 grid gap-10 lg:grid-cols-12">
            {{-- Galeri --}}
            <div class="lg:col-span-5">
                <div class="relative aspect-square overflow-hidden rounded-2xl bg-slate-900">
                    <img id="product-main-image"
                         src="{{ $mainImage?->url() ?? $product->image_url ?? \App\Models\Product::PLACEHOLDER_IMAGE }}"
                         alt="{{ $mainImage?->alt_text ?? $product->name }}"
                         class="h-full w-full object-cover">
                    @if ($product->badge)
                        <span class="absolute left-4 top-4 rounded-md bg-red-600 px-2.5 py-1 text-xs font-bold text-onaccent">{{ $product->badge }}</span>
                    @endif
                </div>

                @if ($product->images->count() > 1)
                    <ul class="mt-3 grid grid-cols-4 gap-2" aria-label="{{ __('Galeri foto produk') }}">
                        @foreach ($product->images as $image)
                            <li>
                                <button type="button" class="block aspect-square w-full overflow-hidden rounded-lg ring-1 ring-slate-700 hover:ring-red-500 focus:outline-none focus-visible:ring-2 focus-visible:ring-red-500"
                                        data-gallery-src="{{ $image->url() }}" data-gallery-alt="{{ $image->alt_text }}" aria-label="{{ __('Tampilkan foto: :name', ['name' => $image->alt_text]) }}">
                                    <img src="{{ $image->url() }}" alt="" class="h-full w-full object-cover" loading="lazy">
                                </button>
                            </li>
                        @endforeach
                    </ul>
                    @push('scripts')
                        <script>
                            document.querySelectorAll('[data-gallery-src]').forEach(function (btn) {
                                btn.addEventListener('click', function () {
                                    var main = document.getElementById('product-main-image');
                                    main.src = btn.dataset.gallerySrc;
                                    main.alt = btn.dataset.galleryAlt;
                                });
                            });
                        </script>
                    @endpush
                @endif
            </div>

            {{-- Info + pemesanan --}}
            <div class="lg:col-span-7">
                <p class="text-sm font-semibold text-slate-400">{{ $product->category->name }}</p>
                <h1 class="mt-1 text-2xl font-extrabold leading-snug tracking-tight text-white sm:text-4xl">{{ $product->name }}</h1>
                <x-material-tags :product="$product" class="mt-4" />
                <x-product-price :product="$product" large class="mt-5" />
                <p class="mt-1 text-xs text-slate-400">{{ $product->start_price
                    ? __('Harga awal untuk ekspor (FOB/FCA), belum termasuk ongkos kirim. Harga akhir disepakati bersama Tim Marketing sesuai jumlah dan spesifikasi.')
                    : __('Harga menyesuaikan jumlah dan spesifikasi. Kirim Daftar Permintaan untuk mendapat penawaran dari Tim Marketing.') }}</p>
                <p class="mt-5 leading-relaxed text-slate-300">{{ $product->description ?: $product->short_description }}</p>

                <dl class="mt-6 grid grid-cols-2 gap-x-6 gap-y-4 border-y border-slate-800 py-5 text-sm sm:grid-cols-4">
                    <div><dt class="text-xs text-slate-400">{{ __('Suhu kerja') }}</dt><dd class="mt-0.5 font-bold text-white">{{ $product->temperature_range ?? '—' }}</dd></div>
                    <div><dt class="text-xs text-slate-400">{{ __('Kekerasan') }}</dt><dd class="mt-0.5 font-bold text-white">{{ $product->hardness ?? '—' }}</dd></div>
                    <div><dt class="text-xs text-slate-400">{{ __('Min. pemesanan') }}</dt><dd class="mt-0.5 font-bold text-white">{{ $product->min_order ?? '—' }}</dd></div>
                    <div><dt class="text-xs text-slate-400">{{ __('Standar uji') }}</dt><dd class="mt-0.5 font-bold text-white">{{ $product->standards ?? '—' }}</dd></div>
                </dl>

                {{-- Pilihan sebelum menambah (opsional; bisa diubah lagi di Daftar Permintaan) --}}
                <div class="mt-6 grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="order-qty" class="label">{{ __('Jumlah') }} ({{ __($product->orderUnit()) }})</label>
                        <input id="order-qty" type="number" inputmode="numeric" min="{{ $product->minOrderQuantity() }}" step="1" value="{{ $product->minOrderQuantity() }}" class="field"
                               data-min-label="{{ $product->hasFixedMinimum() ? $product->minOrderLabel() : 1 }}" aria-describedby="order-qty-hint">
                        <p id="order-qty-hint" class="mt-1 text-xs text-slate-500" aria-live="polite">{{ $product->min_order ? __('Min. pemesanan katalog: :value', ['value' => $product->min_order]) : __('Minimal 1') }}</p>
                    </div>
                    @if ($sizes->isNotEmpty())
                        <div>
                            <label for="order-size" class="label">{{ __('Ukuran') }} <span class="font-normal text-slate-500">{{ __('(opsional)') }}</span></label>
                            <select id="order-size" class="field">
                                <option value="">{{ __('Pilih nanti / ukuran lain') }}</option>
                                @foreach ($sizes as $size)
                                    <option value="{{ $size->value }}">{{ $size->value }}</option>
                                @endforeach
                            </select>
                        </div>
                    @endif
                </div>

                <div class="mt-6 flex flex-col gap-3 sm:flex-row sm:items-center">
                    <x-add-to-order-button :product="$product" size="lg" quantity-input="#order-qty" :size-input="$sizes->isNotEmpty() ? '#order-size' : null" class="sm:flex-1" />
                    <a href="{{ route('order-list.index') }}" data-add-to-order data-then="go"
                       data-product='@json($product->orderListPayload())' data-quantity-input="#order-qty"
                       @if($sizes->isNotEmpty()) data-size-input="#order-size" @endif
                       data-label-add="{{ __('Ajukan Pemesanan Sekarang') }} →" data-label-added="{{ __('Ajukan Pemesanan Sekarang') }} →"
                       class="btn-link justify-center">
                        <span data-label>{{ __('Ajukan Pemesanan Sekarang') }} →</span>
                    </a>
                </div>
                <p class="mt-3 text-xs text-slate-500">{{ __('Jumlah, ukuran, warna, dan catatan masih bisa diubah di Daftar Permintaan sebelum dikirim.') }}</p>
            </div>
        </div>
    </div>
</section>

{{-- SPESIFIKASI LENGKAP --}}
<section class="section section-alt">
    <div class="container-page grid gap-12 lg:grid-cols-12">
        <div class="lg:col-span-7">
            <h2 class="text-xl font-bold text-white">{{ __('Spesifikasi teknis') }}</h2>
            <table class="mt-5 w-full text-left text-sm">
                <tbody class="divide-y divide-slate-800">
                    @foreach ([
                        __('Material / kompon') => $product->material,
                        __('Kekerasan') => $product->hardness,
                        __('Rentang suhu kerja') => $product->temperature_range,
                        __('Kuat tarik (tensile)') => $product->tensile_strength,
                        __('Elongasi putus') => $product->elongation,
                        __('Standar acuan uji') => $product->standards,
                        __('Minimum pemesanan') => $product->min_order,
                    ] + (is_array($product->specifications) ? $product->specifications : []) as $label => $value)
                        @continue(blank($value))
                        <tr>
                            <th scope="row" class="w-2/5 py-3 pr-4 font-medium text-slate-400">{{ $label }}</th>
                            <td class="py-3 font-semibold text-white">{{ $value }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

            @if ($materialKeys)
                <h3 class="mt-10 font-bold text-white">{{ __('Karakter material') }}</h3>
                <p class="mt-1 text-xs text-slate-500">{!! __('Ringkasan dari :link.', ['link' => '<a href="'.e(route('catalog.index')).'#panduan-material" class="text-red-400 hover:underline">'.e(__('Panduan Memilih Material')).'</a>']) !!}</p>
                <div class="mt-4 grid gap-6 sm:grid-cols-2">
                    @foreach ($materialKeys as $key)
                        @php($m = \App\Support\MaterialGuide::find($key))
                        <div>
                            <p class="text-sm font-bold text-red-300">{{ $m['label'] }} <span class="font-normal text-slate-400">· {{ \App\Support\MaterialGuide::temperatureLabel($m['temperature']) }}</span></p>
                            <dl class="mt-2 space-y-1.5 text-xs">
                                <x-resistance-meter :label="__('Tahan minyak')" :level="$m['oil']" />
                                <x-resistance-meter :label="__('Tahan ozon & cuaca')" :level="$m['weather']" />
                                <x-resistance-meter :label="__('Tahan abrasi')" :level="$m['abrasion']" />
                            </dl>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        <div class="lg:col-span-5">
            <h2 class="text-xl font-bold text-white">{{ __('Ukuran & varian tersedia') }}</h2>
            @if ($product->productVariants->isNotEmpty())
                <ul class="mt-5 divide-y divide-slate-800 border-y border-slate-800 text-sm">
                    @foreach ($product->productVariants as $variant)
                        <li class="flex items-baseline justify-between gap-4 py-3">
                            <span class="text-slate-200">{{ $variant->value }}</span>
                            <span class="shrink-0 text-xs text-slate-500">{{ $variant->typeLabel() }}</span>
                        </li>
                    @endforeach
                </ul>
            @endif
            <p class="mt-4 text-sm text-slate-400">
                {{ __('Butuh ukuran di luar daftar? Tambahkan produk ini, lalu tulis ukuran atau lampirkan keterangan gambar teknik di kolom catatan Daftar Permintaan.') }}
            </p>
        </div>
    </div>
</section>

{{-- PRODUK TERKAIT --}}
@if ($relatedProducts->isNotEmpty())
<section class="section">
    <div class="container-page">
        <h2 class="text-xl font-bold text-white">{{ __('Produk lain di kategori :category', ['category' => $product->category->name]) }}</h2>
        <div class="mt-6 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($relatedProducts as $related)
                <x-product-card :product="$related" />
            @endforeach
        </div>
    </div>
</section>
@endif

@endsection
