<?php

namespace App\Support;

/**
 * Bahasa website publik. Teks sumber ditulis dalam Bahasa Indonesia; terjemahan ada di lang/{en,zh,ru}.json.
 * Konten dari database (nama/deskripsi produk, profil perusahaan) tidak diterjemahkan.
 */
final class Locales
{
    public const DEFAULT = 'id';

    public const SESSION_KEY = 'locale';

    public const COOKIE = 'dml_locale';

    /** kode => [label singkat, nama asli, atribut lang HTML] */
    public const SUPPORTED = [
        'id' => ['ID', 'Bahasa Indonesia', 'id'],
        'en' => ['EN', 'English', 'en'],
        'zh' => ['中文', '简体中文', 'zh-CN'],
        'ru' => ['RU', 'Русский', 'ru'],
    ];

    public static function isSupported(?string $locale): bool
    {
        return is_string($locale) && array_key_exists($locale, self::SUPPORTED);
    }

    public static function htmlLang(string $locale): string
    {
        return self::SUPPORTED[$locale][2] ?? $locale;
    }
}
