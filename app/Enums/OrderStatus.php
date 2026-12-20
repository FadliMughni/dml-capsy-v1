<?php

namespace App\Enums;

/**
 * Status pesanan member (UC-08 s/d UC-12).
 *
 * Menunggu Konfirmasi → Menunggu Pembayaran → Verifikasi Pembayaran → Diproses → Dikirim → Selesai
 *        └→ Dibatalkan (ditolak member)       ↑______________________| (bukti bayar ditolak Marketing)
 */
enum OrderStatus: string
{
    case MenungguKonfirmasi = 'Menunggu Konfirmasi';
    case MenungguPembayaran = 'Menunggu Pembayaran';
    case VerifikasiPembayaran = 'Verifikasi Pembayaran';
    case Diproses = 'Diproses';
    case Dikirim = 'Dikirim';
    case Selesai = 'Selesai';
    case Dibatalkan = 'Dibatalkan';

    /** Urutan langkah normal (untuk stepper pemantauan pesanan). */
    public const STEPS = [
        self::MenungguKonfirmasi,
        self::MenungguPembayaran,
        self::VerifikasiPembayaran,
        self::Diproses,
        self::Dikirim,
        self::Selesai,
    ];

    public function label(): string
    {
        return $this->value;
    }

    /** Penjelasan singkat untuk member: apa arti status ini & apa langkah berikutnya. */
    public function memberDescription(): string
    {
        return match ($this) {
            self::MenungguKonfirmasi => 'Penawaran harga dari Tim Marketing sudah tersedia. Periksa lalu konfirmasi pesanan Anda.',
            self::MenungguPembayaran => 'Pesanan sudah Anda konfirmasi. Lakukan pembayaran lalu unggah bukti pembayarannya.',
            self::VerifikasiPembayaran => 'Bukti pembayaran sudah kami terima dan sedang diperiksa Tim Marketing.',
            self::Diproses => 'Pembayaran terverifikasi. Pesanan sedang diproduksi / disiapkan.',
            self::Dikirim => 'Pesanan sedang dalam perjalanan ke alamat Anda.',
            self::Selesai => 'Pesanan sudah diterima. Bukti penerimaan (Proof of Delivery) dapat dilihat di bawah.',
            self::Dibatalkan => 'Pesanan dibatalkan.',
        };
    }

    /** Status yang menunggu tindakan member. */
    public function needsMemberAction(): bool
    {
        return in_array($this, [self::MenungguKonfirmasi, self::MenungguPembayaran], true);
    }

    /** Status yang menunggu tindakan Marketing. */
    public function needsStaffAction(): bool
    {
        return in_array($this, [self::VerifikasiPembayaran, self::Diproses, self::Dikirim], true);
    }

    /** Pesanan sudah selesai atau batal → masuk Riwayat Pesanan (UC-12). */
    public function isClosed(): bool
    {
        return in_array($this, [self::Selesai, self::Dibatalkan], true);
    }

    /** @return list<self> */
    public static function closed(): array
    {
        return [self::Selesai, self::Dibatalkan];
    }

    /** Indeks langkah pada stepper (Dibatalkan = -1). */
    public function stepIndex(): int
    {
        $index = array_search($this, self::STEPS, true);

        return $index === false ? -1 : $index;
    }

    /** @return list<self> */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::MenungguKonfirmasi => [self::MenungguPembayaran, self::Dibatalkan],
            self::MenungguPembayaran => [self::VerifikasiPembayaran],
            self::VerifikasiPembayaran => [self::Diproses, self::MenungguPembayaran],
            self::Diproses => [self::Dikirim],
            self::Dikirim => [self::Selesai],
            self::Selesai, self::Dibatalkan => [],
        };
    }

    public function canTransitionTo(self $target): bool
    {
        return in_array($target, $this->allowedTransitions(), true);
    }

    /** Badge backoffice (latar terang). */
    public function badgeClasses(): string
    {
        return match ($this) {
            self::MenungguKonfirmasi => 'bg-sky-100 text-sky-900 ring-sky-300',
            self::MenungguPembayaran => 'bg-amber-100 text-amber-900 ring-amber-300',
            self::VerifikasiPembayaran => 'bg-orange-100 text-orange-900 ring-orange-300',
            self::Diproses => 'bg-indigo-100 text-indigo-900 ring-indigo-300',
            self::Dikirim => 'bg-teal-100 text-teal-900 ring-teal-300',
            self::Selesai => 'bg-emerald-100 text-emerald-900 ring-emerald-300',
            self::Dibatalkan => 'bg-red-100 text-red-900 ring-red-300',
        };
    }

    /**
     * Badge website publik. Hanya memakai warna yang ikut ditukar di mode terang
     * (red/emerald/amber/slate, lihat resources/css/app.css) agar kontras di kedua tema.
     */
    public function publicBadgeClasses(): string
    {
        return match ($this) {
            self::MenungguKonfirmasi, self::MenungguPembayaran => 'bg-amber-400/10 text-amber-300 ring-amber-400/40',
            self::VerifikasiPembayaran, self::Diproses => 'bg-slate-800 text-slate-200 ring-slate-600',
            self::Dikirim, self::Selesai => 'bg-emerald-400/10 text-emerald-300 ring-emerald-400/40',
            self::Dibatalkan => 'bg-red-400/10 text-red-300 ring-red-400/40',
        };
    }
}
