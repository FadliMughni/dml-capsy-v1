<?php

namespace App\Support;

/**
 * Panduan Memilih Material (dulu halaman "Spesifikasi Teknis").
 * Satu sumber data untuk: tabel panduan di katalog, tag material di kartu produk,
 * dan filter material katalog.
 *
 * Skala ketahanan: 1 = Kurang, 2 = Sedang, 3 = Baik, 4 = Sangat Baik.
 */
final class MaterialGuide
{
    /** Kunci untuk produk yang materialnya tidak cocok dengan polimer standar mana pun. */
    public const CUSTOM_KEY = 'khusus';

    public const LEVELS = [
        1 => 'Kurang',
        2 => 'Sedang',
        3 => 'Baik',
        4 => 'Sangat Baik',
    ];

    /**
     * @return array<string, array{label: string, short: string, keywords: list<string>, temperature: string, oil: int, weather: int, abrasion: int, applications: string}>
     */
    public static function all(): array
    {
        return [
            'nr' => [
                'label' => 'Natural Rubber (NR)',
                'short' => 'Natural Rubber',
                'keywords' => ['Natural Rubber', 'Karet Alam'],
                'temperature' => '-40 s/d +80 °C',
                'oil' => 1, 'weather' => 2, 'abrasion' => 4,
                'applications' => 'Sol sepatu karet, mudguard, cover stir mobil',
            ],
            'sbr-cr' => [
                'label' => 'SBR / Neoprene (CR)',
                'short' => 'SBR / Neoprene',
                'keywords' => ['SBR', 'Neoprene', 'Chloroprene'],
                'temperature' => '-35 s/d +110 °C',
                'oil' => 3, 'weather' => 4, 'abrasion' => 4,
                'applications' => 'Mudguard truk, peredam getaran, sol sepatu, cover stir',
            ],
            'nbr' => [
                'label' => 'NBR (Nitrile)',
                'short' => 'NBR',
                'keywords' => ['NBR', 'Nitrile'],
                'temperature' => '-30 s/d +120 °C',
                'oil' => 4, 'weather' => 2, 'abrasion' => 3,
                'applications' => 'Seal mesin, cincin seal flensa hidrolik, gasket pipa',
            ],
            'epdm' => [
                'label' => 'EPDM',
                'short' => 'EPDM',
                'keywords' => ['EPDM'],
                'temperature' => '-40 s/d +140 °C',
                'oil' => 1, 'weather' => 4, 'abrasion' => 3,
                'applications' => 'Plug rubber, stopper kedap udara & air, seal luar ruangan',
            ],
            'silicone' => [
                'label' => 'Silicone (VMQ)',
                'short' => 'Silicone',
                'keywords' => ['Silicone', 'Silikon', 'VMQ'],
                'temperature' => '-60 s/d +250 °C',
                'oil' => 2, 'weather' => 4, 'abrasion' => 1,
                'applications' => 'Seal suhu tinggi, gasket oven, komponen karet higienis',
            ],
            'viton' => [
                'label' => 'Viton® (FKM)',
                'short' => 'Viton (FKM)',
                'keywords' => ['Viton', 'FKM'],
                'temperature' => '-20 s/d +220 °C',
                'oil' => 4, 'weather' => 4, 'abrasion' => 3,
                'applications' => 'Bahan kimia agresif, petrokimia suhu tinggi',
            ],
        ];
    }

    public static function find(string $key): ?array
    {
        return self::all()[$key] ?? null;
    }

    /** Semua kunci yang boleh dipakai di filter katalog (termasuk "kompon khusus"). */
    public static function filterKeys(): array
    {
        return [...array_keys(self::all()), self::CUSTOM_KEY];
    }

    public static function filterLabel(string $key): string
    {
        return $key === self::CUSTOM_KEY ? __('Kompon Khusus') : (self::find($key)['short'] ?? $key);
    }

    /** @return list<string> */
    public static function allKeywords(): array
    {
        return array_merge(...array_values(array_map(fn ($m) => $m['keywords'], self::all())));
    }

    /**
     * Kunci material yang cocok dengan teks material produk, urut sesuai kemunculan di teks
     * (material yang ditulis pertama dianggap material utama).
     *
     * @return list<string>
     */
    public static function matchKeys(?string $material): array
    {
        $text = mb_strtolower((string) $material);
        $found = [];

        foreach (self::all() as $key => $entry) {
            foreach ($entry['keywords'] as $keyword) {
                $pos = mb_strpos($text, mb_strtolower($keyword));
                if ($pos !== false) {
                    $found[$key] = min($found[$key] ?? PHP_INT_MAX, $pos);
                }
            }
        }

        asort($found);

        return array_keys($found);
    }

    /**
     * Terima filter lama (?material=NBR) maupun baru (?material[]=nbr).
     *
     * @return list<string>
     */
    public static function normalizeFilter(mixed $input): array
    {
        $legacy = ['natural rubber' => 'nr', 'neoprene' => 'sbr-cr', 'sbr' => 'sbr-cr'];
        $keys = [];

        foreach ((array) $input as $value) {
            if (! is_string($value)) {
                continue;
            }
            $value = mb_strtolower(trim($value));
            $value = $legacy[$value] ?? $value;
            if (in_array($value, self::filterKeys(), true)) {
                $keys[] = $value;
            }
        }

        return array_values(array_unique($keys));
    }

    /** Suhu kerja dalam bahasa aktif ("s/d" = sampai dengan). */
    public static function temperatureLabel(string $temperature): string
    {
        return str_replace('s/d', __('s/d'), $temperature);
    }

    public static function levelLabel(int $level): string
    {
        return isset(self::LEVELS[$level]) ? __(self::LEVELS[$level]) : '-';
    }
}
