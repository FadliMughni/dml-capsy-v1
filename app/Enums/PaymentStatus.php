<?php

namespace App\Enums;

/** Status pembayaran pesanan (FR-11, FR-21). */
enum PaymentStatus: string
{
    case BelumDitagihkan = 'Belum Ditagihkan';
    case BelumDibayar = 'Belum Dibayar';
    case MenungguVerifikasi = 'Menunggu Verifikasi';
    case Ditolak = 'Ditolak';
    case Terverifikasi = 'Terverifikasi';

    public function label(): string
    {
        return $this->value;
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::BelumDitagihkan => 'bg-slate-100 text-slate-800 ring-slate-300',
            self::BelumDibayar => 'bg-amber-100 text-amber-900 ring-amber-300',
            self::MenungguVerifikasi => 'bg-orange-100 text-orange-900 ring-orange-300',
            self::Ditolak => 'bg-red-100 text-red-900 ring-red-300',
            self::Terverifikasi => 'bg-emerald-100 text-emerald-900 ring-emerald-300',
        };
    }

    public function publicBadgeClasses(): string
    {
        return match ($this) {
            self::BelumDibayar, self::MenungguVerifikasi => 'bg-amber-400/10 text-amber-300 ring-amber-400/40',
            self::Ditolak => 'bg-red-400/10 text-red-300 ring-red-400/40',
            self::Terverifikasi => 'bg-emerald-400/10 text-emerald-300 ring-emerald-400/40',
            self::BelumDitagihkan => 'bg-slate-800 text-slate-200 ring-slate-600',
        };
    }
}
