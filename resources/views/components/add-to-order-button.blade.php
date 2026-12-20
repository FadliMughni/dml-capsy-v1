{{--
    Tombol "+ Tambah ke Daftar Permintaan" — satu-satunya label tambah produk di seluruh website.
    Berubah menjadi "✓ Ditambahkan" (resources/js/site.js). Tanpa JS tetap berupa tautan ke Daftar Permintaan.
--}}
@props(['product', 'size' => 'sm', 'quantityInput' => null, 'sizeInput' => null, 'then' => null, 'variant' => 'primary', 'label' => null])

<a href="{{ route('order-list.index') }}"
   role="button"
   data-add-to-order
   data-product='@json($product->orderListPayload())'
   @if($quantityInput) data-quantity-input="{{ $quantityInput }}" @endif
   @if($sizeInput) data-size-input="{{ $sizeInput }}" @endif
   @if($then) data-then="{{ $then }}" @endif
   @if($label) data-label-add="{{ $label }}" data-label-added="{{ $label }}" @endif
   {{ $attributes->class(['btn', 'btn-'.$variant, 'btn-sm' => $size === 'sm', 'btn-lg' => $size === 'lg']) }}>
    <span data-label>{{ $label ?? __('+ Tambah ke Daftar Permintaan') }}</span>
</a>
