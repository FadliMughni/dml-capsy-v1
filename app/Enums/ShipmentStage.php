<?php

namespace App\Enums;

/** Tahap perjalanan barang selama pesanan Dalam Pengiriman. Urutannya per jalur ada di ShipmentMode. */
enum ShipmentStage: string
{
    case Berangkat = 'Berangkat';

    // Dalam negeri
    case Perjalanan = 'Dalam Perjalanan';
    case TibaKota = 'Tiba di Kota Tujuan';

    // Ekspor laut
    case PelabuhanAsal = 'Di Pelabuhan Asal';
    case DiLaut = 'Di Laut';
    case PelabuhanTujuan = 'Pelabuhan Tujuan & Bea Cukai';

    // Ekspor udara
    case BandaraAsal = 'Di Bandara Asal';
    case DiUdara = 'Di Udara';
    case BandaraTujuan = 'Bandara Tujuan & Bea Cukai';

    case Diantar = 'Sedang Diantar';
    case Diterima = 'Diterima';

    /** Label singkat di bawah titik rute (muat di layar HP). */
    public function shortLabel(): string
    {
        return match ($this) {
            self::PelabuhanAsal => 'Pelabuhan Asal',
            self::PelabuhanTujuan => 'Pelabuhan Tujuan',
            self::BandaraAsal => 'Bandara Asal',
            self::BandaraTujuan => 'Bandara Tujuan',
            default => $this->value,
        };
    }

    /** Kendaraan yang membawa barang pada tahap ini. */
    public function vehicle(): string
    {
        return match ($this) {
            self::DiLaut, self::PelabuhanTujuan => 'ship',
            self::DiUdara, self::BandaraTujuan => 'plane',
            default => 'truck',
        };
    }
}
