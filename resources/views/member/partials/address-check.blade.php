{{-- Alamat pengiriman pada langkah konfirmasi: diperiksa, dilengkapi, atau diperbaiki member. --}}
@php
    $complete = $order->hasCompleteAddress();
    $export = $order->shipment_mode->isExport();
    $addressErrors = $errors->hasAny(['shipping_address', 'destination_country', 'destination_city', 'destination_postal_code', 'destination_port']);
@endphp
<div id="alamat" class="mt-5 border-t border-slate-800 pt-5">
    <h3 class="font-bold text-white">{{ __('Alamat pengiriman') }}</h3>
    @if ($order->address_needs_review)
        <p class="mt-2 text-sm text-amber-300" role="status">{{ __('Alamat ini sedang dicek Tim Marketing untuk memastikan ongkos kirimnya. Pesanan bisa dikonfirmasi setelah itu.') }}</p>
    @elseif (! $complete)
        <p class="mt-2 text-sm text-amber-300">{{ __('Alamat belum lengkap. Isi alamat tujuan agar pesanan bisa dikonfirmasi.') }}</p>
    @endif
    @if ($order->fullAddress() !== '')
        <p class="mt-2 whitespace-pre-line text-sm text-slate-200">{{ $order->fullAddress() }}</p>
        @if ($order->destination_port)<p class="mt-1 text-sm text-slate-400">{{ __($order->shipment_mode->portLabel()) }}: {{ $order->destination_port }}</p>@endif
    @endif

    <details class="mt-3" @if (! $complete || $addressErrors) open @endif>
        <summary class="cursor-pointer text-sm font-bold text-red-400 hover:underline">{{ $complete ? __('Ubah alamat') : __('Isi alamat pengiriman') }}</summary>
        <form method="POST" action="{{ route('member.orders.address', $order) }}" class="mt-4 grid gap-4 sm:grid-cols-2">
            @csrf
            @method('PUT')
            <div class="sm:col-span-2">
                <label for="shipping_address" class="label">{{ $export ? __('Nama jalan, nomor, dan gedung') : __('Alamat lengkap') }} <span class="text-red-600" aria-hidden="true">*</span></label>
                <textarea id="shipping_address" name="shipping_address" rows="2" maxlength="500" required class="field" autocomplete="shipping street-address">{{ old('shipping_address', $order->shipping_address) }}</textarea>
                @error('shipping_address') <p class="mt-1 text-sm text-red-400">{{ $message }}</p> @enderror
            </div>
            @if ($export)
                @include('partials.export-address-fields', ['values' => $order->getAttributes(), 'inputClass' => 'field', 'labelClass' => 'label', 'complete' => true, 'portLabel' => $order->shipment_mode->portLabel()])
            @endif
            <div class="sm:col-span-2">
                <button type="submit" class="btn btn-secondary w-full sm:w-auto">{{ __('Simpan Alamat') }}</button>
                <p class="mt-2 text-xs text-slate-500">{{ $export ? __('Alamat ini dipakai untuk dokumen pengiriman.') : __('Tim Marketing mengecek ongkos kirim untuk alamat baru sebelum Anda mengonfirmasi.') }}</p>
            </div>
        </form>
    </details>
</div>
