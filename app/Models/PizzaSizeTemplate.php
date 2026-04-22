<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PizzaSizeTemplate extends Model
{
    protected $fillable = [
        'organization_id',
        'unit_id',
        'catalog_class_id',
        'type',
        'name',
        'slice_count',
        'diameter_cm',
        'flavors_allowed',
        'sort_order',
        'active',
    ];

    protected $casts = [
        'organization_id' => 'integer',
        'unit_id' => 'integer',
        'catalog_class_id' => 'integer',
        'slice_count' => 'integer',
        'diameter_cm' => 'decimal:2',
        'flavors_allowed' => 'integer',
        'sort_order' => 'integer',
        'active' => 'boolean',
    ];
}
