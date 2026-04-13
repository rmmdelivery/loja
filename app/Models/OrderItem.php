<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class OrderItem extends Model
{
    protected $fillable = ['organization_id', 'unit_id', 'order_id', 'product_id', 'quantity', 'unit_price', 'total'];

    public function order()   { return $this->belongsTo(Order::class); }
    public function product() { return $this->belongsTo(Product::class); }

    public function scopeTenant(Builder $query, int $organizationId, int $unitId): Builder
    {
        return $query->where('organization_id', $organizationId)
                     ->where('unit_id', $unitId);
    }
}
