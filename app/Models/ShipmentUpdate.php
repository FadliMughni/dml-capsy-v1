<?php

namespace App\Models;

use App\Enums\ShipmentStage;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Posisi barang selama pengiriman, dicatat Marketing dan ditampilkan ke member. */
class ShipmentUpdate extends Model
{
    protected $fillable = ['order_id', 'stage', 'location', 'happened_at', 'user_id'];

    protected function casts(): array
    {
        return [
            'stage' => ShipmentStage::class,
            'happened_at' => 'datetime',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}
