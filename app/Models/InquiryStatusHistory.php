<?php

namespace App\Models;

use App\Enums\InquiryStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** FR-32 — riwayat perubahan status inquiry: waktu, pengguna, status sebelum & sesudah. */
class InquiryStatusHistory extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['inquiry_id', 'from_status', 'to_status', 'note', 'user_id', 'created_at'];

    protected function casts(): array
    {
        return [
            'from_status' => InquiryStatus::class,
            'to_status' => InquiryStatus::class,
            'created_at' => 'datetime',
        ];
    }

    public function inquiry(): BelongsTo
    {
        return $this->belongsTo(Inquiry::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public static function record(Inquiry $inquiry, ?InquiryStatus $from, InquiryStatus $to, ?User $actor = null, ?string $note = null, $at = null): self
    {
        return self::create([
            'inquiry_id' => $inquiry->getKey(),
            'from_status' => $from,
            'to_status' => $to,
            'note' => $note,
            'user_id' => $actor?->getKey(),
            'created_at' => $at ?? now(),
        ]);
    }
}
