<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PizzaSizeTemplate extends Model
{
    protected $fillable = [
        'organization_id',
        'unit_id',
        'catalog_class_id',
        'name',
        'slice_count',
        'flavors_allowed',
        'sort_order',
        'active',
    ];

    protected $casts = [
        'organization_id' => 'integer',
        'unit_id' => 'integer',
        'catalog_class_id' => 'integer',
        'slice_count' => 'integer',
        'flavors_allowed' => 'integer',
        'sort_order' => 'integer',
        'active' => 'boolean',
    ];
}
