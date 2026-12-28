{{-- Harga awal produk ("Mulai dari USD … / Pcs"). Belum diisi Marketing → ajakan bertanya, bukan angka kosong. --}}
@props(['product', 'large' => false])

@if ($product->start_price)
    <p {{ $attributes }}>
        <span class="block text-xs text-slate-400">{{ __('Mulai dari') }}</span>
        <span @class(['font-extrabold text-white', 'text-2xl' => $large, 'text-lg' => ! $large])>{{ $product->startPriceLabel() }}</span>
        <span class="text-sm text-slate-400">/ {{ __($product->orderUnit()) }}</span>
    </p>
@else
    <p {{ $attributes }}>
        <span class="block text-xs text-slate-400">{{ __('Harga') }}</span>
        <span @class(['font-bold text-slate-200', 'text-lg' => $large, 'text-sm' => ! $large])>{{ __('Hubungi Marketing') }}</span>
    </p>
@endif
