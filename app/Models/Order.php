<?php

namespace App\Models;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

/** Pesanan member (UC-08 s/d UC-12). Perubahan status hanya lewat App\Services\OrderService. */
class Order extends Model
{
    /** Disk berkas pesanan (bukti bayar, foto Proof of Delivery). Di Vercel diarahkan ke /tmp. */
    public const DISK = 'uploads';

    /** Berkas contoh untuk data demo (ikut di-deploy, hanya-baca). */
    public const DEMO_FILES_PATH = 'database/demo/files';

    public const FILE_TYPES = ['bukti-bayar' => 'payment_proof_path', 'bukti-terima' => 'pod_photo_path'];

    protected $fillable = [
        'order_number', 'user_id', 'inquiry_id', 'created_by', 'status',
        'subtotal', 'shipping_cost', 'total', 'shipping_address', 'terms', 'payment_due_date',
        'confirmed_at', 'cancelled_at', 'cancel_reason',
        'payment_proof_path', 'payment_sender_name', 'payment_transfer_date', 'payment_uploaded_at',
        'payment_verified_at', 'payment_verified_by', 'payment_rejection_note',
        'courier', 'tracking_number', 'shipped_at', 'delivered_at', 'pod_receiver_name', 'pod_photo_path', 'pod_notes',
        'is_indent', 'indent_estimate', 'fulfillment_terms', 'payment_status', 'payment_terms', 'invoice_issued_at',
        'production_started_at', 'ready_at', 'ready_by', 'completed_at', 'cancelled_by',
    ];

    protected $attributes = [
        'status' => 'Menunggu Konfirmasi',
        'payment_status' => 'Belum Ditagihkan',
        'is_indent' => false,
    ];

    protected function casts(): array
    {
        return [
            'status' => OrderStatus::class,
            'payment_status' => PaymentStatus::class,
            'is_indent' => 'boolean',
            'invoice_issued_at' => 'datetime',
            'production_started_at' => 'datetime',
            'ready_at' => 'datetime',
            'completed_at' => 'datetime',
            'subtotal' => 'integer',
            'shipping_cost' => 'integer',
            'total' => 'integer',
            'payment_due_date' => 'date',
            'payment_transfer_date' => 'date',
            'confirmed_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'payment_uploaded_at' => 'datetime',
            'payment_verified_at' => 'datetime',
            'shipped_at' => 'datetime',
            'delivered_at' => 'datetime',
        ];
    }

    /** URL member memakai nomor pesanan, bukan id. */
    public function getRouteKeyName(): string
    {
        return 'order_number';
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function inquiry(): BelongsTo
    {
        return $this->belongsTo(Inquiry::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function paymentVerifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'payment_verified_by');
    }

    public function readyBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'ready_by');
    }

    public function cancelledBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class)->orderBy('sort_order')->orderBy('id');
    }

    public function histories(): HasMany
    {
        return $this->hasMany(OrderStatusHistory::class)->orderBy('created_at')->orderBy('id');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->whereNotIn('status', array_map(fn ($s) => $s->value, OrderStatus::closed()));
    }

    public function scopeClosed(Builder $query): Builder
    {
        return $query->whereIn('status', array_map(fn ($s) => $s->value, OrderStatus::closed()));
    }

    public function scopeSearch(Builder $query, ?string $keyword): Builder
    {
        $keyword = trim((string) $keyword);

        if ($keyword === '') {
            return $query;
        }

        return $query->where(function (Builder $q) use ($keyword) {
            $q->where('order_number', 'like', "%{$keyword}%")
                ->orWhereHas('items', fn (Builder $i) => $i->where('product_name', 'like', "%{$keyword}%"))
                ->orWhereHas('inquiry', fn (Builder $i) => $i->where('inquiry_number', 'like', "%{$keyword}%"))
                ->orWhereHas('member', fn (Builder $m) => $m->where('name', 'like', "%{$keyword}%")->orWhere('company', 'like', "%{$keyword}%"));
        });
    }

    /** Nomor pesanan: PO-YYYYMMDD-XXXX (urut per hari). */
    public static function generateNumber(): string
    {
        $prefix = 'PO-'.now()->format('Ymd').'-';

        $last = self::where('order_number', 'like', $prefix.'%')
            ->orderByDesc('order_number')
            ->value('order_number');

        $next = $last ? ((int) substr($last, strlen($prefix))) + 1 : 1;

        return $prefix.str_pad((string) $next, 4, '0', STR_PAD_LEFT);
    }

    public static function rupiah(int|float|null $amount): string
    {
        return 'Rp '.number_format((int) $amount, 0, ',', '.');
    }

    public function isPaymentOverdue(): bool
    {
        return $this->status === OrderStatus::MenungguPembayaran
            && $this->payment_status !== PaymentStatus::MenungguVerifikasi
            && $this->payment_due_date
            && $this->payment_due_date->endOfDay()->isPast();
    }

    /** Member boleh mengunggah (ulang) bukti pembayaran. */
    public function canUploadPayment(): bool
    {
        return $this->status === OrderStatus::MenungguPembayaran
            && in_array($this->payment_status, [PaymentStatus::BelumDibayar, PaymentStatus::Ditolak], true);
    }

    /** Lama pemenuhan (hari) dari pesanan dibuat sampai barang diterima — untuk laporan (FR-26). */
    public function fulfillmentDays(): ?float
    {
        return $this->delivered_at ? round($this->created_at->diffInHours($this->delivered_at) / 24, 1) : null;
    }

    /** Ringkasan produk untuk daftar: "Produk A + 2 produk lain". */
    public function itemsSummary(): string
    {
        $items = $this->relationLoaded('items') ? $this->items : $this->items()->get();
        $first = $items->first();

        if (! $first) {
            return '—';
        }

        return $items->count() === 1 ? $first->product_name : $first->product_name.' + '.($items->count() - 1).' produk lain';
    }

    public function hasFile(string $type): bool
    {
        return filled($this->{self::FILE_TYPES[$type] ?? 'missing'} ?? null);
    }

    public function fileIsPdf(string $type): bool
    {
        return str_ends_with(strtolower((string) $this->{self::FILE_TYPES[$type]}), '.pdf');
    }

    /**
     * Kirim berkas bukti bayar / foto penerimaan.
     * Berkas data demo (awalan "demo/") dibaca dari folder demo yang ikut di-deploy.
     */
    public function fileResponse(string $type): Response
    {
        $path = (string) $this->{self::FILE_TYPES[$type]};
        $disk = Storage::disk(self::DISK);
        $headers = ['X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'private, max-age=600'];

        if ($path !== '' && $disk->exists($path)) {
            return $disk->response($path, basename($path), $headers, 'inline');
        }

        $demoFile = base_path(self::DEMO_FILES_PATH.'/'.basename($path));
        if (str_starts_with($path, 'demo/') && is_file($demoFile)) {
            return response()->file($demoFile, $headers + [
                'Content-Type' => str_ends_with($demoFile, '.svg') ? 'image/svg+xml' : (mime_content_type($demoFile) ?: 'application/octet-stream'),
            ]);
        }

        abort(404, 'Berkas tidak ditemukan. Pada versi demo (Vercel), berkas unggahan bisa hilang saat server dimulai ulang.');
    }
}
