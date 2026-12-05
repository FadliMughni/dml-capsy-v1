<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use App\Support\MaterialGuide;
use Illuminate\Support\Collection;

class Product extends Model
{
    use HasFactory;

    public const PLACEHOLDER_IMAGE = 'https://images.unsplash.com/photo-1581092160607-ee22621dd758?auto=format&fit=crop&w=800&q=80';

    protected $fillable = [
        'category_id',
        'name',
        'slug',
        'badge',
        'material',
        'short_description',
        'description',
        'hardness',
        'temperature_range',
        'tensile_strength',
        'elongation',
        'standards',
        'min_order',
        'image_url',
        'specifications',
        'is_featured',
        'is_active',
    ];

    protected $attributes = [
        'is_active' => true,
        'is_featured' => false,
    ];

    protected $casts = [
        'specifications' => 'array',
        'variants' => 'array', // DEPRECATED (Sprint 1). Data sudah dipindah ke tabel product_variants.
        'is_featured' => 'boolean',
        'is_active' => 'boolean',
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(ProductCategory::class, 'category_id');
    }

    public function inquiries(): HasMany
    {
        return $this->hasMany(Inquiry::class, 'product_id');
    }

    /** Varian (ukuran/warna/lainnya). Nama relasi berbeda dari kolom JSON lama "variants". */
    public function productVariants(): HasMany
    {
        return $this->hasMany(ProductVariant::class)->orderBy('sort_order')->orderBy('id');
    }

    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class)->orderByDesc('is_primary')->orderBy('sort_order')->orderBy('id');
    }

    public function primaryImage(): HasOne
    {
        return $this->hasOne(ProductImage::class)->ofMany(['is_primary' => 'max', 'id' => 'min']);
    }

    /** Hanya produk aktif yang tampil di website publik. */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /** URL gambar utama: foto upload → image_url lama (Sprint 1) → placeholder. */
    public function displayImageUrl(): string
    {
        return $this->primaryImage?->url() ?? $this->image_url ?? self::PLACEHOLDER_IMAGE;
    }

    public function displayImageAlt(): string
    {
        return $this->primaryImage?->alt_text ?? $this->name;
    }

    /**
     * Kunci material standar yang terkandung di teks material produk (lihat MaterialGuide).
     *
     * @return list<string>
     */
    public function materialKeys(): array
    {
        return MaterialGuide::matchKeys($this->material);
    }

    /** Data panduan material utama (material pertama yang disebut), null bila kompon khusus. */
    public function primaryMaterial(): ?array
    {
        $key = $this->materialKeys()[0] ?? null;

        return $key ? ['key' => $key] + MaterialGuide::find($key) : null;
    }

    /** Satuan pesanan bawaan, diambil dari teks minimum order ("500 Pasang" → Pasang). */
    public function orderUnit(): string
    {
        foreach (InquiryItem::UNITS as $unit) {
            if (str_contains(mb_strtolower((string) $this->min_order), mb_strtolower($unit))) {
                return $unit;
            }
        }

        return 'Pcs';
    }

    /** Data ringkas produk untuk Daftar Permintaan (disimpan di localStorage pengunjung). */
    public function orderListPayload(): array
    {
        $variants = $this->relationLoaded('productVariants') ? $this->productVariants : collect();

        return [
            'id' => $this->id,
            'slug' => $this->slug,
            'name' => $this->name,
            'url' => route('catalog.show', $this->slug),
            'image' => $this->displayImageUrl(),
            'category' => $this->category?->name,
            'material' => $this->material,
            'unit' => $this->orderUnit(),
            'minOrder' => $this->min_order,
            'sizes' => $variants->where('type', 'ukuran')->pluck('value')->values()->all(),
            'variants' => $variants->where('type', '!=', 'ukuran')->pluck('value')->values()->all(),
        ];
    }

    /** @return array<string, Collection<int, ProductVariant>> */
    public function variantsGroupedByType(): array
    {
        return $this->productVariants->groupBy('type')->all();
    }
}
