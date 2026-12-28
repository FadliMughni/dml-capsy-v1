<?php

namespace App\Support;

use App\Enums\ShipmentMode;
use Illuminate\Validation\Rule;

/** Validasi alamat pengiriman, dipakai formulir Marketing (boleh belum lengkap) dan member (wajib lengkap). */
final class ShippingAddress
{
    public static function rules(?ShipmentMode $mode, bool $mustBeComplete): array
    {
        $required = $mustBeComplete ? 'required' : 'nullable';
        $rules = ['shipping_address' => [$required, 'string', 'max:500']];

        if ($mode?->isExport()) {
            $rules += [
                // Negara selalu wajib: ongkir dihitung dari negara tujuan.
                'destination_country' => ['required', Rule::in(Countries::codes())],
                'destination_city' => [$required, 'string', 'max:100'],
                'destination_postal_code' => ['nullable', 'string', 'max:20'],
                'destination_port' => ['nullable', 'string', 'max:100'],
            ];
        }

        return $rules;
    }

    public static function messages(): array
    {
        return [
            'shipping_address.required' => __('Alamat pengiriman wajib diisi.'),
            'destination_country.required' => __('Pilih negara tujuan.'),
            'destination_country.in' => __('Pilih negara tujuan dari daftar.'),
            'destination_city.required' => __('Kota tujuan wajib diisi.'),
        ];
    }
}
