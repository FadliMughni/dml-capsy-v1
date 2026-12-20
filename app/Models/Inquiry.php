<?php

namespace App\Models;

use App\Enums\InquiryStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Inquiry extends Model
{
    use HasFactory;

    protected $fillable = [
        'inquiry_number',
        'name',
        'company',
        'phone',
        'email',
        'product_id',
        'product_name',
        'size',
        'quantity',
        'unit',
        'variant',
        'notes',
        'status',
        'whatsapp_url',
        'user_id',
    ];

    protected $attributes = [
        'status' => 'Inquiry Baru',
    ];

    protected function casts(): array
    {
        return [
            'status' => InquiryStatus::class,
            'quantity' => 'integer',
        ];
    }

    /** Member yang mengirim LOI saat login (kosong bila dikirim tanpa akun). */
    public function member(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /** Pesanan hasil konversi inquiry ini (FR-19). */
    public function order(): HasOne
    {
        return $this->hasOne(Order::class);
    }

    /** Pesanan dibuat dari inquiry yang sudah diverifikasi Gudang (Tabel 2 no. 5, FR-19). */
    public function canCreateOrder(): bool
    {
        return $this->status->canTransitionTo(InquiryStatus::Dikonversi);
    }

    /** FR-19: bahan belum (seluruhnya) tersedia → pesanan hanya bisa dibuat sebagai indent. */
    public function requiresIndent(): bool
    {
        $result = $this->relationLoaded('latestVerification') ? $this->latestVerification?->result : $this->latestVerification()->value('result');
        $value = $result instanceof \BackedEnum ? $result->value : $result;

        return $value === \App\Enums\VerificationResult::TidakTersedia->value;
    }

    /** FR-32: riwayat status (terlama → terbaru). */
    public function statusHistories(): HasMany
    {
        return $this->hasMany(InquiryStatusHistory::class)->orderBy('created_at')->orderBy('id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'product_id');
    }

    /** Produk-produk dalam Letter of Interest (multi-produk). Inquiry lama (Sprint 1) tidak punya item. */
    public function items(): HasMany
    {
        return $this->hasMany(InquiryItem::class)->orderBy('sort_order')->orderBy('id');
    }

    public function hasItems(): bool
    {
        return $this->relationLoaded('items') ? $this->items->isNotEmpty() : $this->items()->exists();
    }

    public function displayName(): string
    {
        return $this->name ?: 'Tanpa nama';
    }

    public function followUps(): HasMany
    {
        return $this->hasMany(InquiryFollowUp::class)->latest('contacted_at');
    }

    public function verificationRequests(): HasMany
    {
        return $this->hasMany(VerificationRequest::class)->latest('requested_at');
    }

    public function latestVerification(): HasOne
    {
        return $this->hasOne(VerificationRequest::class)->latestOfMany();
    }

    /** Pencarian backoffice: nomor inquiry, nama, perusahaan, kontak, produk. */
    public function scopeSearch(Builder $query, ?string $keyword): Builder
    {
        $keyword = trim((string) $keyword);

        if ($keyword === '') {
            return $query;
        }

        return $query->where(function (Builder $q) use ($keyword) {
            foreach (['inquiry_number', 'name', 'company', 'phone', 'email', 'product_name'] as $column) {
                $q->orWhere($column, 'like', "%{$keyword}%");
            }
        });
    }

    /** Nomor Letter of Interest (inquiry): LOI-YYYYMMDD-XXXX (urut per hari). */
    public static function generateLoiNumber(): string
    {
        $prefix = 'LOI-'.now()->format('Ymd').'-';

        $last = self::where('inquiry_number', 'like', $prefix.'%')
            ->where('inquiry_number', 'not like', '%DEMO%')
            ->orderByDesc('inquiry_number')
            ->value('inquiry_number');

        $next = $last && ctype_digit(substr($last, strlen($prefix))) ? ((int) substr($last, strlen($prefix))) + 1 : 1;

        return $prefix.str_pad((string) $next, 4, '0', STR_PAD_LEFT);
    }

    /**
     * Isi kolom ringkasan lama (product_name, quantity, unit, size, variant) dari item,
     * supaya daftar inquiry, verifikasi Gudang, dan notifikasi Sprint 2 tetap terbaca.
     *
     * @param  iterable<InquiryItem>  $items
     */
    public function fillSummaryFromItems(iterable $items): void
    {
        $items = collect($items)->values();
        $first = $items->first();
        $units = $items->pluck('unit')->unique();

        $this->product_id = $items->firstWhere('product_id', '!=', null)?->product_id;
        $this->product_name = $items->count() === 1
            ? $first->product_name
            : \Illuminate\Support\Str::limit($first->product_name, 120).' + '.($items->count() - 1).' produk lain';
        $this->quantity = (int) $items->sum('quantity');
        $this->unit = $units->count() === 1 ? $units->first() : 'unit (campuran)';
        $this->size = $items->count() === 1 ? $first->size : null;
        $this->variant = $items->count() === 1 ? $first->variant : null;
        $this->notes = $items->count() === 1 ? $first->notes : null;
    }

    /** Normalisasi nomor telepon Indonesia ke format wa.me (62xxx). */
    public static function normalizeWhatsAppNumber(string $phone): string
    {
        $clean = preg_replace('/[^0-9]/', '', $phone);

        if (str_starts_with($clean, '0')) {
            return '62'.substr($clean, 1);
        }

        if (str_starts_with($clean, '8')) {
            return '62'.$clean;
        }

        return $clean;
    }

    /**
     * Pesan WA dari customer ke Marketing.
     * Inquiry dengan item (Letter of Interest) memakai format daftar produk;
     * inquiry lama (Sprint 1) memakai format satu produk.
     */
    public function buildWhatsAppMessage(string $salesPhone = '6289501823280'): string
    {
        $cleanPhone = self::normalizeWhatsAppNumber($salesPhone);

        if ($this->hasItems()) {
            return "https://wa.me/{$cleanPhone}?text=".rawurlencode($this->buildLoiMessageText());
        }

        $text = "Halo Tim Sales PT Duta Mitra Luhur (Duta Rubber),\n\n";
        $text .= "Saya ingin menanyakan ketersediaan dan penawaran resmi untuk produk berikut:\n\n";
        $text .= "📌 *No. Permintaan:* {$this->inquiry_number}\n";
        $text .= "👤 *Nama Pemohon:* {$this->name}\n";
        if ($this->company) {
            $text .= "🏢 *Perusahaan:* {$this->company}\n";
        }
        $text .= "📞 *Kontak:* {$this->phone}\n";
        if ($this->email) {
            $text .= "✉️ *Email:* {$this->email}\n";
        }
        $text .= "⚙️ *Produk:* {$this->product_name}\n";
        if ($this->variant) {
            $text .= "🏷️ *Varian/Material:* {$this->variant}\n";
        }
        $text .= "📐 *Ukuran/Dimensi:* {$this->size}\n";
        $text .= "📦 *Jumlah Kebutuhan:* {$this->quantity} {$this->unit}\n";
        if ($this->notes) {
            $text .= "📝 *Catatan Khusus:* {$this->notes}\n";
        }
        $text .= "\nMohon konfirmasi ketersediaan stok, lead time produksi, dan penawaran harga resmi (RFQ). Terima kasih!";

        return "https://wa.me/{$cleanPhone}?text=".rawurlencode($text);
    }

    /** Teks pesan pemesanan multi-produk. Format sama dengan fallback di resources/js/order-list.js. */
    public function buildLoiMessageText(): string
    {
        $lines = [
            'Halo Tim Marketing PT Duta Mitra Luhur (Duta Rubber),',
            '',
            'Saya ingin mengajukan pemesanan untuk produk berikut:',
            '',
            "*No. Permintaan (LOI):* {$this->inquiry_number}",
        ];
        if ($this->name) {
            $lines[] = "*Nama:* {$this->name}";
        }
        if ($this->company) {
            $lines[] = "*Perusahaan:* {$this->company}";
        }
        if ($this->phone) {
            $lines[] = "*WhatsApp:* {$this->phone}";
        }
        if ($this->email) {
            $lines[] = "*Email:* {$this->email}";
        }

        $lines[] = '';
        $lines[] = '*Daftar Produk:*';
        foreach ($this->items as $i => $item) {
            $lines[] = ($i + 1).'. '.$item->product_name.($item->is_custom ? ' (produk custom)' : '');
            $lines[] = '   - Jumlah: '.$item->quantityLabel();
            if ($item->size) {
                $lines[] = '   - Ukuran: '.$item->size;
            }
            if ($item->variant) {
                $lines[] = '   - Warna/Varian: '.$item->variant;
            }
            if ($item->notes) {
                $lines[] = '   - Catatan: '.$item->notes;
            }
        }

        $lines[] = '';
        $lines[] = 'Mohon informasi ketersediaan, harga, dan estimasi waktu produksinya. Terima kasih.';

        return implode("\n", $lines);
    }

    /**
     * Pesan WA dari Marketing ke customer (Sprint 2, PBI 15/17).
     * Berisi nomor inquiry dan hasil verifikasi Gudang bila sudah ada.
     */
    public function buildCustomerWhatsAppUrl(?string $senderName = null): string
    {
        $verification = $this->relationLoaded('latestVerification')
            ? $this->latestVerification
            : $this->latestVerification()->first();

        $text = 'Halo Bapak/Ibu'.($this->name ? " {$this->name}" : '').",\n\n";
        $text .= 'Kami dari Tim Marketing PT Duta Mitra Luhur (Duta Rubber)'.($senderName ? " ({$senderName})" : '')." menindaklanjuti permintaan Anda:\n\n";
        $text .= "📌 *No. Permintaan:* {$this->inquiry_number}\n";

        if ($this->hasItems()) {
            foreach ($this->items as $i => $item) {
                $text .= ($i + 1).". {$item->product_name} — {$item->quantityLabel()}"
                    .($item->size ? ", ukuran {$item->size}" : '')
                    .($item->variant ? ", {$item->variant}" : '')."\n";
            }
            $text .= "\n";
        } else {
            $text .= "⚙️ *Produk:* {$this->product_name}\n";
            if ($this->size) {
                $text .= "📐 *Ukuran:* {$this->size}\n";
            }
            if ($this->variant) {
                $text .= "🏷️ *Varian:* {$this->variant}\n";
            }
            $text .= "📦 *Jumlah:* {$this->quantity} {$this->unit}\n\n";
        }

        if ($verification && $verification->result) {
            $text .= "✅ *Hasil pengecekan ketersediaan bahan:* {$verification->result->label()}\n";
            $text .= "📊 *Jumlah tersedia:* {$verification->available_quantity} {$this->unit}\n";
            if ($estimate = $verification->estimateLabel()) {
                $text .= "🗓️ *Estimasi penyediaan:* {$estimate}\n";
            }
            $text .= "\nApakah Bapak/Ibu ingin melanjutkan ke tahap penawaran? Terima kasih.";
        } else {
            $text .= 'Permintaan Anda sedang kami proses. Kami akan segera mengabarkan hasil pengecekan ketersediaan bahan. Terima kasih.';
        }

        // Inquiry lama tanpa nomor telepon: WhatsApp meminta Marketing memilih kontak.
        $number = $this->phone ? self::normalizeWhatsAppNumber($this->phone) : '';

        return 'https://wa.me/'.$number.'?text='.rawurlencode($text);
    }
}
