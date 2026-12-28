<?php

namespace App\Support;

/** Negara tujuan ekspor (kode ISO 3166-1 alpha-2 → nama Indonesia). */
final class Countries
{
    public const GROUPS = [
        'Asia' => [
            'SA' => 'Arab Saudi', 'BD' => 'Bangladesh', 'BN' => 'Brunei Darussalam', 'PH' => 'Filipina', 'HK' => 'Hong Kong',
            'IN' => 'India', 'JP' => 'Jepang', 'KH' => 'Kamboja', 'KR' => 'Korea Selatan', 'MY' => 'Malaysia', 'MM' => 'Myanmar',
            'PK' => 'Pakistan', 'SG' => 'Singapura', 'LK' => 'Sri Lanka', 'TW' => 'Taiwan', 'TH' => 'Thailand', 'CN' => 'Tiongkok',
            'TL' => 'Timor Leste', 'TR' => 'Turki', 'AE' => 'Uni Emirat Arab', 'VN' => 'Vietnam',
        ],
        'Eropa' => [
            'AT' => 'Austria', 'NL' => 'Belanda', 'BE' => 'Belgia', 'BG' => 'Bulgaria', 'CZ' => 'Ceko', 'DK' => 'Denmark', 'EE' => 'Estonia',
            'FI' => 'Finlandia', 'HU' => 'Hungaria', 'GB' => 'Inggris Raya', 'IE' => 'Irlandia', 'IT' => 'Italia', 'DE' => 'Jerman',
            'HR' => 'Kroasia', 'LV' => 'Latvia', 'LT' => 'Lituania', 'LU' => 'Luksemburg', 'NO' => 'Norwegia', 'PL' => 'Polandia',
            'PT' => 'Portugal', 'FR' => 'Prancis', 'RO' => 'Rumania', 'RU' => 'Rusia', 'RS' => 'Serbia', 'SK' => 'Slowakia',
            'SI' => 'Slovenia', 'ES' => 'Spanyol', 'SE' => 'Swedia', 'CH' => 'Swiss', 'UA' => 'Ukraina', 'GR' => 'Yunani',
        ],
        'Lainnya' => [
            'ZA' => 'Afrika Selatan', 'US' => 'Amerika Serikat', 'AU' => 'Australia', 'BR' => 'Brasil', 'CA' => 'Kanada',
            'MX' => 'Meksiko', 'EG' => 'Mesir', 'NZ' => 'Selandia Baru',
        ],
    ];

    /** @return list<string> */
    public static function codes(): array
    {
        return array_keys(array_merge(...array_values(self::GROUPS)));
    }

    public static function name(?string $code): ?string
    {
        return $code ? __(array_merge(...array_values(self::GROUPS))[$code] ?? $code) : null;
    }
}
