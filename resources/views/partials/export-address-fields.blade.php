{{--
    Kolom alamat luar negeri, dipakai formulir Marketing dan member.
    Variabel: $values (array), $inputClass, $labelClass, $complete (wajib lengkap), $portLabel
--}}
@use('App\Support\Countries')
@php($star = '<span class="text-red-600" aria-hidden="true">*</span>')
<div>
    <label for="destination_country" class="{{ $labelClass }}">{{ __('Negara tujuan') }} {!! $star !!}</label>
    <select id="destination_country" name="destination_country" class="{{ $inputClass }}" autocomplete="shipping country" data-export-required @required($complete)>
        <option value="">— {{ __('Pilih negara') }} —</option>
        @foreach (Countries::GROUPS as $group => $countries)
            <optgroup label="{{ __($group) }}">
                @foreach ($countries as $code => $name)
                    <option value="{{ $code }}" @selected(old('destination_country', $values['destination_country'] ?? null) === $code)>{{ __($name) }}</option>
                @endforeach
            </optgroup>
        @endforeach
    </select>
    @error('destination_country') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
</div>
<div>
    <label for="destination_city" class="{{ $labelClass }}">{{ __('Kota') }} @if ($complete){!! $star !!}@endif</label>
    <input id="destination_city" name="destination_city" value="{{ old('destination_city', $values['destination_city'] ?? '') }}" maxlength="100" class="{{ $inputClass }}" autocomplete="shipping address-level2" placeholder="{{ __('Contoh: Hamburg') }}" @required($complete)>
    @error('destination_city') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
</div>
<div>
    <label for="destination_postal_code" class="{{ $labelClass }}">{{ __('Kode pos') }}</label>
    <input id="destination_postal_code" name="destination_postal_code" value="{{ old('destination_postal_code', $values['destination_postal_code'] ?? '') }}" maxlength="20" class="{{ $inputClass }}" autocomplete="shipping postal-code">
</div>
<div>
    <label for="destination_port" class="{{ $labelClass }}">{{ __($portLabel) }} <span class="font-normal opacity-75">{{ __('(jika tahu)') }}</span></label>
    <input id="destination_port" name="destination_port" value="{{ old('destination_port', $values['destination_port'] ?? '') }}" maxlength="100" class="{{ $inputClass }}">
</div>
