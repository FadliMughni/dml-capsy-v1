<?php

namespace App\Enums;

/**
 * Jalur pengiriman pesanan: ekspor laut (kapal) atau ekspor udara (pesawat). Semua pesanan dikirim ke luar negeri.
 * "Dalam Negeri" hanya untuk membaca pesanan lama yang dibuat sebelum ada jalur ekspor; tidak bisa dipilih lagi.
 */
enum ShipmentMode: string
{
    case Domestik = 'Dalam Negeri';
    case Laut = 'Ekspor Laut';
    case Udara = 'Ekspor Udara';

    /**
     * Jalur yang bisa dipilih. Pesanan lama tetap boleh memakai jalurnya sendiri saat diubah.
     *
     * @return list<self>
     */
    public static function choices(?self $current = null): array
    {
        return $current === self::Domestik ? [self::Laut, self::Udara, self::Domestik] : [self::Laut, self::Udara];
    }

    public function isExport(): bool
    {
        return $this !== self::Domestik;
    }

    /** Ekspor ditagih dalam USD, dalam negeri dalam rupiah. */
    public function currency(): Currency
    {
        return $this->isExport() ? Currency::Dolar : Currency::Rupiah;
    }

    /**
     * Syarat pengiriman ekspor (Incoterms 2020). FOB hanya berlaku untuk angkutan laut; padanannya untuk udara adalah FCA.
     * Pada keduanya, ongkir internasional dan asuransi ditanggung pembeli sehingga tidak masuk tagihan.
     */
    public function tradeTerm(): ?string
    {
        return match ($this) {
            self::Domestik => null,
            self::Laut => 'FOB '.config('dml.export.seaport'),
            self::Udara => 'FCA '.config('dml.export.airport'),
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Domestik => 'Dalam negeri — truk (pesanan lama)',
            self::Laut => 'Kapal laut',
            self::Udara => 'Pesawat',
        };
    }

    public function carrierLabel(): string
    {
        return match ($this) {
            self::Domestik => 'Armada / ekspedisi',
            self::Laut => 'Pelayaran & nama kapal',
            self::Udara => 'Maskapai & nomor penerbangan',
        };
    }

    public function documentLabel(): string
    {
        return match ($this) {
            self::Domestik => 'No. surat jalan',
            self::Laut => 'No. Bill of Lading (B/L)',
            self::Udara => 'No. Air Waybill (AWB)',
        };
    }

    public function portLabel(): string
    {
        return $this === self::Udara ? 'Bandara tujuan' : 'Pelabuhan tujuan';
    }

    public function locationExample(): string
    {
        return match ($this) {
            self::Domestik => 'Rest Area KM 57, Karawang',
            self::Laut => 'Tanjung Priok Port, Jakarta / Transit in Singapore',
            self::Udara => 'Soekarno-Hatta Airport / Transit in Dubai',
        };
    }

    /**
     * Titik-titik rute dari Gudang DML sampai barang diterima.
     *
     * @return list<ShipmentStage>
     */
    public function route(): array
    {
        return match ($this) {
            self::Domestik => [ShipmentStage::Berangkat, ShipmentStage::Perjalanan, ShipmentStage::TibaKota, ShipmentStage::Diantar, ShipmentStage::Diterima],
            self::Laut => [ShipmentStage::Berangkat, ShipmentStage::PelabuhanAsal, ShipmentStage::DiLaut, ShipmentStage::PelabuhanTujuan, ShipmentStage::Diantar, ShipmentStage::Diterima],
            self::Udara => [ShipmentStage::Berangkat, ShipmentStage::BandaraAsal, ShipmentStage::DiUdara, ShipmentStage::BandaraTujuan, ShipmentStage::Diantar, ShipmentStage::Diterima],
        };
    }

    /**
     * Tahap yang dicatat Marketing. Berangkat tercatat saat pengiriman dibuat, Diterima dari Proof of Delivery.
     *
     * @return list<ShipmentStage>
     */
    public function updatableStages(): array
    {
        return array_slice($this->route(), 1, -1);
    }
}
