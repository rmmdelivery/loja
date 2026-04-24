<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class OrderItem extends Model
{
    protected $fillable = ['organization_id', 'unit_id', 'order_id', 'product_id', 'beverage_id', 'item_name', 'item_type', 'size_label', 'quantity', 'unit_price', 'total'];

    protected $appends = ['display_name', 'display_image_url', 'display_subtitle'];

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function beverage()
    {
        return $this->belongsTo(Beverage::class);
    }

    public function getDisplayNameAttribute(): string
    {
        $itemName = trim((string) ($this->item_name ?? ''));
        if ($itemName !== '') {
            return $itemName;
        }

        if ($this->beverage) {
            return trim($this->beverage->brand . ' ' . $this->beverage->name);
        }

        if ($this->product) {
            return (string) $this->product->name;
        }

        return 'Item #' . $this->id;
    }

    public function getDisplayImageUrlAttribute(): string
    {
        if ($this->product) {
            return (string) $this->product->cover_url;
        }

        if ($this->beverage) {
            return (string) $this->beverage->cover_url;
        }

        return asset('images/todos.png');
    }

    public function getDisplaySubtitleAttribute(): ?string
    {
        $sizeLabel = trim((string) ($this->size_label ?? ''));

        return $sizeLabel !== '' ? $sizeLabel : null;
    }

    public function scopeTenant(Builder $query, int $organizationId, int $unitId): Builder
    {
        return $query->where($this->qualifyColumn('organization_id'), $organizationId)
            ->where($this->qualifyColumn('unit_id'), $unitId);
    }
}
