<?php

namespace App\Support;

/**
 * Teks yang dipakai JavaScript website publik (toast, Daftar Permintaan).
 * Dikirim ke browser sebagai window.DML_LANG sesuai bahasa aktif; dipanggil di JS lewat t('…').
 * Placeholder memakai format Laravel (:name, :count, ...).
 */
final class JsTranslations
{
    public const KEYS = [
        // site.js
        '+ Tambah ke Daftar Pesanan',
        '✓ Ditambahkan',
        'Daftar Permintaan, :count produk',
        'Jumlah :name diperbarui di Daftar Permintaan.',
        ':name sudah ada di Daftar Permintaan.',
        'Lihat daftar',
        ':name ditambahkan ke Daftar Pesanan.',
        'Urungkan',
        'Penambahan dibatalkan.',
        'Tutup menu navigasi',
        'Buka menu navigasi',
        // toast.js
        'Tutup notifikasi',
        // order-list-page.js
        'Nama produk custom',
        'Contoh: Karet peredam mesin diameter 80 mm',
        'Nama produk custom wajib diisi.',
        'Produk custom / tidak ada di katalog',
        'Produk custom',
        'Produk :number',
        'Hapus',
        'Jumlah',
        'Kurangi jumlah',
        'Tambah jumlah',
        'Satuan',
        'Min. pemesanan katalog: :value',
        'Minimal 1',
        'Ukuran',
        '(opsional)',
        'Pilih atau ketik ukuran',
        'Contoh: ID 50 mm, tebal 6 mm',
        'Warna / Varian',
        'Contoh: hitam, Shore A 70',
        'Catatan',
        'Contoh: butuh sertifikat uji, kirim bertahap, sesuai sampel',
        ':count produk',
        'Jumlah minimal 1 — otomatis diubah ke 1.',
        ':name dihapus dari daftar.',
        'Kosongkan Daftar Permintaan? :count produk akan dihapus dari daftar.',
        'Daftar Permintaan dikosongkan.',
        'Daftar Permintaan masih kosong. Tambahkan produk dari katalog atau isi produk custom.',
        'Lengkapi nama produk custom yang masih kosong, atau hapus barisnya.',
        'Menyimpan permintaan…',
        'Membuka WhatsApp…',
        'Menyiapkan pesan WhatsApp Anda…',
        'Format email belum benar. Perbaiki, atau kosongkan lalu pilih :skip.',
        'Lewati & Kirim',
        'Permintaan belum bisa dikirim:',
        'Server merespons dengan kode :code.',
        'Koneksi internet terputus atau server tidak dapat dihubungi.',
        'Permintaan belum tersimpan di sistem kami.',
        'Daftar Anda tetap aman di perangkat ini. Anda bisa mencoba lagi, atau langsung mengirim daftar ini via WhatsApp (tanpa nomor permintaan).',
        'Kirim langsung via WhatsApp',
        // Satuan (nilai tetap dikirim apa adanya; hanya label yang diterjemahkan)
        'Pcs', 'Pasang', 'Set', 'Lembar', 'Roll', 'Meter', 'Kg',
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
