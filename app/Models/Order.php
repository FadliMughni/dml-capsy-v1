<?php

namespace App\Models;

use App\Enums\Currency;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\ShipmentMode;
use App\Enums\ShipmentStage;
use App\Support\Countries;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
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
        'currency', 'trade_term', 'shipment_mode', 'destination_country', 'destination_city', 'destination_postal_code', 'destination_port',
        'address_needs_review', 'container_number', 'estimated_arrival',
    ];

    protected $attributes = [
        'status' => 'Menunggu Konfirmasi',
        'payment_status' => 'Belum Ditagihkan',
        'is_indent' => false,
        'currency' => 'USD',
        'shipment_mode' => 'Ekspor Laut',
        'address_needs_review' => false,
    ];

    protected function casts(): array
    {
        return [
            'status' => OrderStatus::class,
            'payment_status' => PaymentStatus::class,
            'is_indent' => 'boolean',
            'currency' => Currency::class,
            'shipment_mode' => ShipmentMode::class,
            'address_needs_review' => 'boolean',
            'estimated_arrival' => 'date',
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

    /** Posisi pengiriman yang dicatat Marketing, dari yang paling awal. */
    public function shipmentUpdates(): HasMany
    {
        return $this->hasMany(ShipmentUpdate::class)->orderBy('happened_at')->orderBy('id');
    }

    /**
     * Perjalanan barang untuk pelacakan: keberangkatan, posisi yang dicatat, lalu penerimaan.
     *
     * @return list<array{stage: string, index: int, location: string, at: ?Carbon}>
     */
    public function shipmentEvents(): array
    {
        if (! $this->shipped_at) {
            return [];
        }

        $route = $this->shipment_mode->route();
        $events = [['stage' => ShipmentStage::Berangkat->value, 'index' => 0, 'location' => 'Gudang DML, Curug, Tangerang', 'at' => $this->shipped_at]];

        foreach ($this->shipmentUpdates as $update) {
            $events[] = ['stage' => $update->stage->value, 'index' => (int) array_search($update->stage, $route, true), 'location' => $update->location, 'at' => $update->happened_at];
        }

        if ($this->delivered_at) {
            $events[] = ['stage' => ShipmentStage::Diterima->value, 'index' => count($route) - 1, 'location' => 'Diterima oleh '.$this->pod_receiver_name, 'at' => $this->delivered_at];
        }

        return $events;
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

    /** Nominal dalam mata uang pesanan, untuk Backoffice dan catatan tersimpan. Member Portal: MemberText::money(). */
    public function money(?int $amount): string
    {
        return $this->currency->format($amount);
    }

    /**
     * Jumlah nilai pesanan per mata uang; rupiah dan dolar tidak pernah dijumlahkan menjadi satu.
     *
     * @return list<array{0: Currency, 1: int}> hanya mata uang yang ada nilainya
     */
    public static function totalsByCurrency(Builder|Relation $orders): array
    {
        $totals = $orders->toBase()->selectRaw('currency, SUM(total) as amount')->groupBy('currency')->pluck('amount', 'currency');

        return collect(Currency::cases())
            ->map(fn (Currency $currency) => [$currency, (int) ($totals[$currency->value] ?? 0)])
            ->filter(fn (array $row) => $row[1] > 0)->values()->all();
    }

    /** Penjelasan pembagian biaya sesuai syarat pengiriman ekspor. */
    public function tradeTermNote(): ?string
    {
        $port = Str::after((string) $this->trade_term, ' ');

        return match (Str::before((string) $this->trade_term, ' ')) {
            'FOB' => __('Harga sudah termasuk biaya sampai barang dimuat ke kapal di :port. Ongkos kirim laut, asuransi, serta bea masuk dan biaya di negara tujuan ditanggung pembeli.', ['port' => $port]),
            'FCA' => __('Harga sudah termasuk biaya sampai barang diserahkan ke pengangkut di :port. Ongkos kirim udara, asuransi, serta bea masuk dan biaya di negara tujuan ditanggung pembeli.', ['port' => $port]),
            default => null,
        };
    }

    /** Rekening tujuan sesuai mata uang tagihan. */
    public function paymentAccount(): array
    {
        return config($this->currency === Currency::Dolar ? 'dml.payment_usd' : 'dml.payment');
    }

    public function isPaymentOverdue(): bool
    {
        return $this->status === OrderStatus::MenungguPembayaran
            && $this->payment_status !== PaymentStatus::MenungguVerifikasi
            && $this->payment_due_date
            && $this->payment_due_date->endOfDay()->isPast();
    }

    /** Giliran member: mengonfirmasi atau membayar. */
    public function awaitsMember(): bool
    {
        return ($this->status === OrderStatus::MenungguKonfirmasi && ! $this->address_needs_review) || $this->canUploadPayment();
    }

    /** Alamat cukup lengkap untuk dikirimi barang (ekspor wajib punya kota dan negara). */
    public function hasCompleteAddress(): bool
    {
        return filled($this->shipping_address)
            && (! $this->shipment_mode->isExport() || (filled($this->destination_city) && filled($this->destination_country)));
    }

    /** Pesanan siap dikonfirmasi: alamat lengkap dan ongkirnya sudah dicek. */
    public function canConfirm(): bool
    {
        return $this->status === OrderStatus::MenungguKonfirmasi && $this->hasCompleteAddress() && ! $this->address_needs_review;
    }

    /** Alamat tujuan lengkap, satu baris per bagian. */
    public function fullAddress(): string
    {
        return implode("\n", array_filter([
            $this->shipping_address,
            trim($this->destination_postal_code.' '.$this->destination_city),
            Countries::name($this->destination_country),
        ]));
    }

    public function memberDescription(): string
    {
        return match (true) {
            $this->status !== OrderStatus::MenungguKonfirmasi => $this->status->memberDescription(),
            $this->address_needs_review => 'Alamat pengiriman Anda sedang dicek Tim Marketing untuk memastikan ongkos kirimnya. Anda akan menerima notifikasi.',
            ! $this->hasCompleteAddress() => 'Lengkapi alamat pengiriman sebelum mengonfirmasi pesanan.',
            default => $this->status->memberDescription(),
        };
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

        return $items->count() === 1 ? $first->product_name : $first->product_name.' + '.__(':count produk lain', ['count' => $items->count() - 1]);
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
