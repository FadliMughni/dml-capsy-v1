<?php

namespace App\Support;

/**
 * Teks yang dipakai JavaScript website publik (menu, toast).
 * Dikirim ke browser sebagai window.DML_LANG sesuai bahasa aktif; dipanggil di JS lewat t('…').
 * Placeholder memakai format Laravel (:name, :count, ...).
 */
final class JsTranslations
{
    public const KEYS = [
        // site.js
        'Tutup menu navigasi',
        'Buka menu navigasi',
        // toast.js
        'Tutup notifikasi',
    ];

    /** @return array<string, string> teks sumber => terjemahan bahasa aktif */
    public static function all(): array
    {
        $out = [];
        foreach (self::KEYS as $key) {
            $out[$key] = __($key);
        }

        return $out;
    }
}
