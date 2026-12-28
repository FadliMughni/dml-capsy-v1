<?php

namespace App\Support;

/** Nomor WhatsApp customer: Indonesia (08xx / 62xx) atau luar negeri dengan kode negara (+49 …, 0049 …). */
final class WhatsAppNumber
{
    public const RULE = 'regex:/^(?:(?:\+?62|0)8[0-9\s\-]{7,15}|(?:\+|00)(?=(?:[^0-9]*[0-9]){8,15}[^0-9]*$)[1-9][0-9\s\-().]+)$/';

    public const MESSAGE = 'Nomor WhatsApp belum benar. Contoh: 081234567890, atau dengan kode negara untuk luar negeri: +49 151 23456789.';

    /** Format wa.me: hanya angka, diawali kode negara. Nomor tanpa kode negara dianggap nomor Indonesia. */
    public static function normalize(string $phone): string
    {
        $phone = str_replace('(0)', '', trim($phone)); // +44 (0)7911 … → 0 tidak ikut dipakai
        $digits = preg_replace('/[^0-9]/', '', $phone);

        if (str_starts_with($digits, '00')) {
            $digits = substr($digits, 2);
        } elseif (! str_starts_with($phone, '+')) {
            if (str_starts_with($digits, '0')) {
                $digits = '62'.substr($digits, 1);
            } elseif (str_starts_with($digits, '8')) {
                $digits = '62'.$digits;
            }
        }

        return preg_replace('/^620/', '62', $digits); // +62 0812 … → 62812 …
    }
}
