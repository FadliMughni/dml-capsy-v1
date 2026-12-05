<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Satu baris produk di dalam Letter of Interest (Daftar Permintaan). */
class InquiryItem extends Model
{
    public const UNITS = ['Pcs', 'Pasang', 'Set', 'Lembar', 'Roll', 'Meter', 'Kg'];

    protected $fillable = [
        'inquiry_id',
        'product_id',
        'product_name',
        'is_custom',
        'quantity',
        'unit',
        'size',
        'variant',
        'notes',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'is_custom' => 'boolean',
            'quantity' => 'integer',
        ];
    }

    public function inquiry(): BelongsTo
    {
        return $this->belongsTo(Inquiry::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function quantityLabel(): string
    {
        return number_format($this->quantity, 0, ',', '.').' '.$this->unit;
    }
}
