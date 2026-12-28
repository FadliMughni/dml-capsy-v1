<?php

namespace App\Support;

use App\Enums\Currency;
use Carbon\Exceptions\InvalidFormatException;
use Illuminate\Support\Carbon;

/**
 * Terjemahan teks yang tersimpan di database (catatan riwayat & notifikasi pesanan) untuk Member Portal.
 *
 * OrderService menyimpan kalimat jadi dalam Bahasa Indonesia agar Backoffice bisa membacanya apa adanya.
 * Saat ditampilkan dalam bahasa lain, kalimat dicocokkan dengan TEMPLATES lalu diterjemahkan lewat lang/*.json.
 * Isi yang diketik orang (alasan, lokasi, catatan) tetap seperti aslinya.
 * Mengubah kalimat di OrderService? Ubah juga templatenya — dijaga oleh MemberPortalLanguageTest.
 */
final class MemberText
{
    public const TEMPLATES = [
        // Judul notifikasi
        'Pesanan baru menunggu konfirmasi', 'Detail pesanan diperbarui', 'Alamat pengiriman sudah dicek',
        'Tagihan pembayaran diterbitkan', 'Pembayaran terkonfirmasi',
        'Bukti pembayaran ditolak', 'Pesanan dalam produksi', 'Barang siap dikirim', 'Pesanan dalam pengiriman',
        'Posisi pengiriman diperbarui', 'Proof of Delivery tersedia', 'Pesanan selesai', 'Pesanan dibatalkan',

        // Isi notifikasi
        'Pesanan :order dari inquiry :inquiry sudah dibuat. Silakan periksa dan konfirmasi.',
        'Tim Marketing memperbarui detail pesanan :order. Silakan periksa sebelum mengonfirmasi.',
        'Ongkos kirim pesanan :order tetap :price. Silakan konfirmasi pesanan.',
        'Tagihan pesanan :order sebesar :price sudah tersedia. Silakan lakukan pembayaran dan unggah buktinya.',
        'Pembayaran pesanan :order sudah diverifikasi. Pesanan diteruskan ke produksi / persiapan barang.',
        'Bukti pembayaran :order ditolak: :reason. Silakan unggah ulang.',
        'Pesanan :order sedang diproduksi / disiapkan.',
        'Pesanan :order sudah siap dan menunggu jadwal pengiriman.',
        'Pesanan :order dikirim via :courier (surat jalan :number).',
        'Pesanan :order dikirim via :courier (B/L :number).',
        'Pesanan :order dikirim via :courier (AWB :number).',
        'Pesanan :order: :stage — :place.',
        'Pesanan :order sudah diterima oleh :receiver. Bukti penerimaan dapat dilihat di Member Portal.',
        'Pesanan :order selesai dan tersimpan di riwayat pesanan. Terima kasih.',
        'Pesanan :order dibatalkan. Alasan: :reason',

        // Catatan riwayat pesanan
        'Pesanan dibuat dari inquiry :inquiry (indent).',
        'Pesanan dibuat dari inquiry :inquiry.',
        'Pesanan dan alamat pengiriman dikonfirmasi member.',
        'Pesanan dikonfirmasi member.',
        'Member memperbarui alamat pengiriman; ongkos kirim dicek Marketing.',
        'Member memperbarui alamat pengiriman.',
        'Alamat dicek, ongkos kirim tetap :price.',
        'Tagihan :price diterbitkan, jatuh tempo :date.',
        'Tagihan :price diterbitkan.',
        'Bukti pembayaran diunggah member — menunggu verifikasi.',
        'Bukti pembayaran diverifikasi.',
        'Bukti pembayaran ditolak: :reason',
        'Pesanan masuk produksi / persiapan barang.',
        'Barang siap dikirim.',
        'Barang siap dikirim. :note',
        'Dikirim via :courier, surat jalan :number.',
        'Dikirim via :courier, B/L :number.',
        'Dikirim via :courier, AWB :number.',
        'Barang diterima oleh :receiver.',
        'Pesanan ditutup.',
        'Dibatalkan: :reason',

        // Lokasi yang diisi sistem pada pelacakan
        'Gudang DML, Curug, Tangerang',
        'Diterima oleh :receiver',
    ];

    public static function localize(?string $text): string
    {
        $text = (string) $text;

        if ($text === '' || app()->getLocale() === Locales::DEFAULT) {
            return $text;
        }

        if (! $match = self::match($text)) {
            return $text;
        }

        [$template, $values] = $match;

        if (isset($values['stage'])) {
            $values['stage'] = __($values['stage']);
        }

        if (isset($values['date'])) {
            $values['date'] = self::localizeDate($values['date']);
        }

        foreach (array_intersect_key($values, ['price' => 0, 'from' => 0, 'to' => 0]) as $name => $amount) {
            // USD ditulis sama di semua bahasa; hanya pemisah ribuan rupiah yang berbeda.
            $values[$name] = str_starts_with($amount, 'Rp ') ? self::money((int) preg_replace('/\D/', '', $amount), Currency::Rupiah) : $amount;
        }

        return __($template, $values);
    }

    /** "Rp 31.000" (Indonesia) atau "Rp 31,000" (bahasa lain, agar tidak terbaca 31). Untuk tampilan, bukan untuk disimpan. */
    public static function money(?int $amount, Currency $currency): string
    {
        return $currency === Currency::Rupiah ? 'Rp '.self::number((int) $amount) : $currency->format($amount);
    }

    public static function number(int $number): string
    {
        return app()->getLocale() === Locales::DEFAULT ? number_format($number, 0, ',', '.') : number_format($number);
    }

    /** "05 Agu 2026" → "05 Aug 2026"; tanggal yang tidak dikenali dibiarkan apa adanya. */
    private static function localizeDate(string $date): string
    {
        try {
            return Carbon::createFromLocaleFormat('d M Y', Locales::DEFAULT, $date)->locale(app()->getLocale())->translatedFormat('d M Y');
        } catch (InvalidFormatException) {
            return $date;
        }
    }

    /** @return array{0: string, 1: array<string, string>}|null template dan isi placeholdernya */
    public static function match(string $text): ?array
    {
        if (in_array($text, self::TEMPLATES, true)) {
            return [$text, []];
        }

        foreach (self::TEMPLATES as $template) {
            $pattern = preg_replace_callback('/\\\\:([a-z]+)/', fn (array $m) => '(?<'.$m[1].'>'.match ($m[1]) {
                'order', 'inquiry' => '[\w\/-]+',
                'price', 'from', 'to' => '(?:Rp [\d.]+|USD [\d,]+\.\d{2})',
                default => '.+?',
            }.')', preg_quote($template, '/'));

            if (preg_match('/^'.$pattern.'$/us', $text, $found)) {
                return [$template, array_filter($found, 'is_string', ARRAY_FILTER_USE_KEY)];
            }
        }

        return null;
    }
}
