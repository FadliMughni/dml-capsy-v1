{{-- Kartu produk (Beranda, Katalog, Produk terkait). Satu tingkat kartu — tanpa kotak di dalam kotak. --}}
@props(['product', 'headingLevel' => 'h3'])

@php($primary = $product->primaryMaterial())

<article class="group flex flex-col overflow-hidden rounded-2xl border border-slate-800 bg-slate-900 transition-colors hover:border-slate-600">
    <a href="{{ route('catalog.show', $product->slug) }}" class="relative block aspect-[4/3] overflow-hidden bg-slate-950" tabindex="-1">
        <img src="{{ $product->displayImageUrl() }}" alt="{{ $product->displayImageAlt() }}" loading="lazy"
             class="h-full w-full object-cover transition-transform duration-500 group-hover:scale-105">
        @if ($product->badge)
            <span class="absolute left-3 top-3 rounded-md bg-red-600 px-2 py-0.5 text-[11px] font-bold text-onaccent">{{ $product->badge }}</span>
        @endif
    </a>

    <div class="flex flex-1 flex-col p-5">
        <p class="text-xs font-semibold text-slate-400">{{ $product->category->name }}</p>
        <{{ $headingLevel }} class="mt-1 text-base font-bold leading-snug text-white">
            <a href="{{ route('catalog.show', $product->slug) }}" class="hover:text-red-400">{{ $product->name }}</a>
        </{{ $headingLevel }}>

        <x-material-tags :product="$product" class="mt-3" />

        <dl class="mt-4 space-y-1.5 border-t border-slate-800 pt-4 text-xs">
            <div class="flex items-center justify-between gap-2">
                <dt class="text-slate-400">{{ __('Suhu kerja') }}</dt>
                <dd class="font-semibold text-slate-200">{{ $product->temperature_range ?? '—' }}</dd>
            </div>
            @if ($primary)
                <x-resistance-meter :label="__('Tahan minyak')" :level="$primary['oil']" />
                <x-resistance-meter :label="__('Tahan ozon & cuaca')" :level="$primary['weather']" />
                <x-resistance-meter :label="__('Tahan abrasi')" :level="$primary['abrasion']" />
            @endif
        </dl>
        @if (! $primary)
            <p class="mt-2 text-xs text-slate-400">{{ __('Sifat ketahanan disesuaikan formula kompon — lihat detail.') }}</p>
        @elseif (count($product->materialKeys()) > 1)
            <p class="mt-2 text-[11px] text-slate-500">{{ __('Ketahanan untuk :material; material lain tersedia sesuai kebutuhan.', ['material' => $primary['short']]) }}</p>
        @endif

        <x-product-price :product="$product" class="mt-auto pt-4" />
        <div class="flex flex-wrap items-center gap-3 pt-4">
            <x-add-to-order-button :product="$product" class="flex-1" />
            <a href="{{ route('catalog.show', $product->slug) }}" class="btn-link text-xs">{{ __('Detail') }}<span class="sr-only"> {{ $product->name }}</span></a>
        </div>
    </div>
</article>
