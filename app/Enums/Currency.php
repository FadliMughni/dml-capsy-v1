<?php

namespace App\Enums;

/**
 * Mata uang pesanan: dolar AS; rupiah hanya untuk pesanan dalam negeri lama (lihat ShipmentMode::currency()).
 *
 * Semua nominal di database adalah bilangan bulat dalam satuan terkecil — rupiah utuh, atau sen untuk USD —
 * supaya perkalian dan penjumlahan tidak terkena selisih pembulatan. Tidak ada konversi kurs.
 */
enum Currency: string
{
    case Rupiah = 'IDR';
    case Dolar = 'USD';

    /** Jumlah satuan terkecil dalam 1 rupiah / 1 dolar. */
    public function scale(): int
    {
        return $this === self::Dolar ? 100 : 1;
    }

    public function symbol(): string
    {
        return $this === self::Dolar ? 'USD' : 'Rp';
    }

    /** "Rp 31.000" atau "USD 1,234.50". Bentuk ini juga dipakai pada catatan yang disimpan. */
    public function format(?int $amount): string
    {
        return $this === self::Dolar
            ? 'USD '.number_format((int) $amount / 100, 2, '.', ',')
            : 'Rp '.number_format((int) $amount, 0, ',', '.');
    }

    /** Angka dari formulir ("1.85") → satuan terkecil (185). */
    public function toMinor(int|float|string|null $value): int
    {
        return (int) round((float) $value * $this->scale());
    }

    /** Satuan terkecil → nilai untuk <input type="number">. */
    public function toInput(?int $amount): string
    {
        return $this === self::Dolar ? number_format((int) $amount / 100, 2, '.', '') : (string) (int) $amount;
    }

    /** Kenaikan terkecil pada <input type="number">. */
    public function step(): string
    {
        return $this === self::Dolar ? '0.01' : '1';
    }

    /** @return list<string> aturan validasi nominal dari formulir */
    public function rules(bool $allowZero = false): array
    {
        $min = $allowZero ? '0' : $this->step();

        return $this === self::Dolar ? ['numeric', 'decimal:0,2', "min:$min", 'max:10000000'] : ['integer', "min:$min", 'max:1000000000'];
    }
}
