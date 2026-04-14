<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class Product extends Model
{
    use HasFactory;

    protected $fillable = [
        'organization_id',
        'unit_id',
        'catalog_class_id',
        'catalog_subclass_id',
        'name',
        'slug',
        'description',
        'price',
        'cost_price',
        'stock',
        'image_url',
        'image_path',
        'active',
        'sku',
    ];

    protected $casts = [
        'active'      => 'boolean',
        'price'       => 'decimal:2',
        'cost_price'  => 'decimal:2',
        'stock'       => 'integer',
    ];

    // Para aparecer automaticamente em arrays/JSON (opcional)
    protected $appends = [
        'cover_url',
        'display_price',
        // 'margin_percent', // habilite se quiser expor via JSON
    ];

    public function catalogClass(): BelongsTo
    {
        return $this->belongsTo(CatalogClass::class, 'catalog_class_id');
    }

    public function catalogSubclass(): BelongsTo
    {
        return $this->belongsTo(CatalogSubclass::class, 'catalog_subclass_id');
    }

    public function sizes(): HasMany
    {
        return $this->hasMany(ProductSize::class)
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    /**
     * Scope: Filtrar por tenant (organization_id e unit_id)
     */
    public function scopeTenant(Builder $query, int $organizationId, int $unitId): Builder
    {
        if ($organizationId <= 0 || $unitId <= 0) {
            return $query->whereRaw('1 = 0');
        }

        return $query->where('organization_id', $organizationId)
                     ->where('unit_id', $unitId);
    }

    /**
     * URL da capa do produto:
     * 1) usa arquivo local (storage/app/public/...) se existir
     * 2) senão usa image_url
     * 3) senão cai num placeholder
     */
    public function getCoverUrlAttribute(): string
    {
        if ($this->image_path) {
            $path = ltrim($this->image_path, '/');
            if (Storage::disk('public')->exists($path)) {
                return route('produto.image', ['product' => $this->getKey()], false);
            }
        }

        $imageUrl = trim((string) ($this->image_url ?? ''));

        if ($imageUrl !== '') {
            if (str_starts_with(strtolower($imageUrl), 'www.')) {
                $imageUrl = 'https://' . $imageUrl;
            }

            return $imageUrl;
        }

        return 'https://picsum.photos/seed/p'.$this->id.'/640/480';
    }

    /**
     * Margem estimada em %, apenas para áreas internas.
     */
    public function getMarginPercentAttribute(): ?float
    {
        $price = (float) $this->price;
        $cost  = (float) $this->cost_price;

        if ($price <= 0) {
            return null;
        }

        return round((($price - $cost) / $price) * 100, 2);
    }

    public function getDisplayPriceAttribute(): float
    {
        $minSizePrice = $this->sizes()
            ->where('active', true)
            ->min('price');

        if ($minSizePrice !== null) {
            return (float) $minSizePrice;
        }

        return (float) $this->price;
    }

    /**
     * Escopo: somente produtos ativos.
     */
    public function scopeActive($query)
    {
        return $query->where('active', true);
    }
}
