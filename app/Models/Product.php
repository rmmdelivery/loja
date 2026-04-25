<?php

namespace App\Models;

use App\Models\Concerns\HasResponsiveCoverImage;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class Product extends Model
{
    use HasFactory;
    use HasResponsiveCoverImage;

    protected $fillable = [
        'organization_id',
        'unit_id',
        'catalog_class_id',
        'catalog_subclass_id',
        'name',
        'slug',
        'description',
        'price',
        'stock',
        'image_url',
        'image_path',
        'active',
        'sku',
    ];

    protected $casts = [
        'active'      => 'boolean',
        'price'       => 'decimal:2',
        'stock'       => 'integer',
    ];

    // Para aparecer automaticamente em arrays/JSON (opcional)
    protected $appends = [
        'cover_url',
        'cover_srcset',
        'display_price',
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

        return $query->where($this->qualifyColumn('organization_id'), $organizationId)
            ->where($this->qualifyColumn('unit_id'), $unitId);
    }

    /**
     * URL da capa do produto:
     * 1) usa arquivo local (storage/app/public/...) se existir
     * 2) senão usa image_url
     * 3) senão cai no placeholder padrão da aplicação
     */
    public function getCoverUrlAttribute(): string
    {
        return $this->resolveResponsiveCoverData(
            $this->image_path,
            $this->image_url,
            asset('images/todos.png'),
            fn(string $path): string => route('produto.image', [
                'product' => $this->getKey(),
                'v' => md5($path . '|' . (string) $this->updated_at),
            ], false)
        )['src'];
    }

    public function getCoverSrcsetAttribute(): string
    {
        return $this->resolveResponsiveCoverData(
            $this->image_path,
            $this->image_url,
            asset('images/todos.png'),
            fn(string $path): string => route('produto.image', [
                'product' => $this->getKey(),
                'v' => md5($path . '|' . (string) $this->updated_at),
            ], false)
        )['srcset'];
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
