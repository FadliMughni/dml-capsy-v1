{{-- Tombol "Tanya Ketersediaan" (FR-04, PBI 04): membuka formulir dengan produk terisi otomatis (FR-06). --}}
@props(['product', 'size' => 'sm', 'variant' => 'primary'])

<a href="{{ route('inquiry.create', ['produk' => $product->slug]) }}"
   {{ $attributes->class(['btn', 'btn-'.$variant, 'btn-sm' => $size === 'sm', 'btn-lg' => $size === 'lg']) }}>
    {{ __('Tanya Ketersediaan') }}<span class="sr-only"> {{ $product->name }}</span>
</a>
