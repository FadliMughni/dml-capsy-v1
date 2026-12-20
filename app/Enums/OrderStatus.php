<?php

namespace App\Enums;

/**
 * Status pesanan member — mengikuti Tabel 2 "Alur Status Inquiry dan Pesanan" pada laporan (no. 5–13).
 *
 * Menunggu Konfirmasi → Pesanan Terkonfirmasi → Menunggu Pembayaran → Pembayaran Terkonfirmasi →
 * Dalam Produksi / Persiapan Barang → Siap Dikirim → Dalam Pengiriman → Diterima (Proof of Delivery) → Selesai
 * Dibatalkan: oleh Marketing sebelum produksi dimulai.
 */
enum OrderStatus: string
{
    case MenungguKonfirmasi = 'Menunggu Konfirmasi';
    case Terkonfirmasi = 'Pesanan Terkonfirmasi';
    case MenungguPembayaran = 'Menunggu Pembayaran';
    case PembayaranTerkonfirmasi = 'Pembayaran Terkonfirmasi';
    case DalamProduksi = 'Dalam Produksi';
    case SiapDikirim = 'Siap Dikirim';
    case DalamPengiriman = 'Dalam Pengiriman';
    case Diterima = 'Diterima';
    case Selesai = 'Selesai';
    case Dibatalkan = 'Dibatalkan';

    /** Urutan tahap normal (stepper pemantauan pesanan, FR-12). */
    public const STEPS = [
        self::MenungguKonfirmasi,
        self::Terkonfirmasi,
        self::MenungguPembayaran,
        self::PembayaranTerkonfirmasi,
        self::DalamProduksi,
        self::SiapDikirim,
        self::DalamPengiriman,
        self::Diterima,
        self::Selesai,
    ];

    public function label(): string
    {
        return match ($this) {
            self::DalamProduksi => 'Dalam Produksi / Persiapan Barang',
            self::Diterima => 'Diterima (Proof of Delivery)',
            default => $this->value,
        };
    }

    /** Label pendek untuk stepper. */
    public function shortLabel(): string
    {
        return match ($this) {
            self::Terkonfirmasi => 'Terkonfirmasi',
            self::PembayaranTerkonfirmasi => 'Pembayaran Terkonfirmasi',
            self::DalamProduksi => 'Produksi / Persiapan',
            self::Diterima => 'Diterima',
            default => $this->value,
        };
    }

    /** Penjelasan untuk member: arti status & langkah berikutnya. */
    public function memberDescription(): string
    {
        return match ($this) {
            self::MenungguKonfirmasi => 'Pesanan dari hasil inquiry Anda sudah dibuat Tim Marketing. Periksa ringkasannya lalu konfirmasi.',
            self::Terkonfirmasi => 'Pesanan sudah Anda konfirmasi. Tim Marketing sedang menetapkan ketentuan pemenuhan dan tagihan pembayaran.',
            self::MenungguPembayaran => 'Tagihan sudah diterbitkan. Lakukan pembayaran sesuai ketentuan lalu unggah bukti pembayarannya.',
            self::PembayaranTerkonfirmasi => 'Pembayaran sudah diverifikasi. Pesanan diteruskan ke Gudang untuk diproduksi / disiapkan.',
            self::DalamProduksi => 'Pesanan sedang diproduksi atau disiapkan oleh Gudang.',
            self::SiapDikirim => 'Barang sudah siap dan menunggu jadwal pengiriman.',
            self::DalamPengiriman => 'Pesanan sedang dalam perjalanan ke alamat Anda.',
            self::Diterima => 'Barang sudah diterima. Bukti penerimaan (Proof of Delivery) dapat dilihat di bawah.',
            self::Selesai => 'Pesanan selesai dan tersimpan di riwayat pesanan.',
            self::Dibatalkan => 'Pesanan dibatalkan.',
        };
    }

    /** Status yang menunggu tindakan member. */
    public function needsMemberAction(): bool
    {
        return in_array($this, [self::MenungguKonfirmasi, self::MenungguPembayaran], true);
    }

    /** Pesanan selesai atau batal → Riwayat Pesanan (FR-14). */
    public function isClosed(): bool
    {
        return in_array($this, self::closed(), true);
    }

    /** @return list<self> */
    public static function closed(): array
    {
        return [self::Selesai, self::Dibatalkan];
    }

    /** Status yang masih boleh dibatalkan Marketing (sebelum produksi dimulai). */
    public function isCancellable(): bool
    {
        return in_array($this, [self::MenungguKonfirmasi, self::Terkonfirmasi, self::MenungguPembayaran], true);
    }

    /** Status yang ditangani Gudang (FR-29: pembaruan status kesiapan barang). */
    public static function warehouseStatuses(): array
    {
        return [self::PembayaranTerkonfirmasi, self::DalamProduksi, self::SiapDikirim];
    }

    public function stepIndex(): int
    {
        $index = array_search($this, self::STEPS, true);

        return $index === false ? -1 : $index;
    }

    /** @return list<self> */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::MenungguKonfirmasi => [self::Terkonfirmasi, self::Dibatalkan],
            self::Terkonfirmasi => [self::MenungguPembayaran, self::Dibatalkan],
            self::MenungguPembayaran => [self::PembayaranTerkonfirmasi, self::Dibatalkan],
            self::PembayaranTerkonfirmasi => [self::DalamProduksi],
            self::DalamProduksi => [self::SiapDikirim],
            self::SiapDikirim => [self::DalamPengiriman],
            self::DalamPengiriman => [self::Diterima],
            self::Diterima => [self::Selesai],
            self::Selesai, self::Dibatalkan => [],
        };
    }

    public function canTransitionTo(self $target): bool
    {
        return in_array($target, $this->allowedTransitions(), true);
    }

    /** Peran yang berwenang memindahkan pesanan KE status ini (Tabel 2, kolom Pelaksana). */
    public function actorRoles(): array
    {
        return match ($this) {
            self::Terkonfirmasi => [UserRole::Member],
            self::DalamProduksi => [UserRole::Marketing, UserRole::Gudang],
            self::SiapDikirim => [UserRole::Gudang],
            default => [UserRole::Marketing],
        };
    }

    /** Badge backoffice (latar terang). */
    public function badgeClasses(): string
    {
        return match ($this) {
            self::MenungguKonfirmasi => 'bg-sky-100 text-sky-900 ring-sky-300',
            self::Terkonfirmasi => 'bg-cyan-100 text-cyan-900 ring-cyan-300',
            self::MenungguPembayaran => 'bg-amber-100 text-amber-900 ring-amber-300',
            self::PembayaranTerkonfirmasi => 'bg-lime-100 text-lime-900 ring-lime-300',
            self::DalamProduksi => 'bg-indigo-100 text-indigo-900 ring-indigo-300',
            self::SiapDikirim => 'bg-violet-100 text-violet-900 ring-violet-300',
            self::DalamPengiriman => 'bg-teal-100 text-teal-900 ring-teal-300',
            self::Diterima => 'bg-emerald-100 text-emerald-900 ring-emerald-300',
            self::Selesai => 'bg-slate-200 text-slate-900 ring-slate-400',
            self::Dibatalkan => 'bg-red-100 text-red-900 ring-red-300',
        };
    }

    /** Badge website publik — hanya warna yang ikut ditukar di mode terang (lihat app.css). */
    public function publicBadgeClasses(): string
    {
        return match ($this) {
            self::MenungguKonfirmasi, self::MenungguPembayaran => 'bg-amber-400/10 text-amber-300 ring-amber-400/40',
            self::DalamPengiriman, self::Diterima, self::Selesai => 'bg-emerald-400/10 text-emerald-300 ring-emerald-400/40',
            self::Dibatalkan => 'bg-red-400/10 text-red-300 ring-red-400/40',
            default => 'bg-slate-800 text-slate-200 ring-slate-600',
        };
    }
}
