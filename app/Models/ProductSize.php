<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductSize extends Model
{
    protected $table = 'product_price';

    protected $fillable = [
        'product_id',
        'name',
        'type',
        'slug',
        'slice_count',
        'diameter_cm',
        'flavors_allowed',
        'price',
        'sort_order',
        'active',
    ];

    protected $casts = [
        'slice_count' => 'integer',
        'diameter_cm' => 'decimal:2',
        'flavors_allowed' => 'integer',
        'price' => 'decimal:2',
        'sort_order' => 'integer',
        'active' => 'boolean',
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
