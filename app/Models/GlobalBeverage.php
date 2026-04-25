<?php

namespace App\Models;

use App\Models\Concerns\HasResponsiveCoverImage;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class GlobalBeverage extends Model
{
    use HasResponsiveCoverImage;

    protected $fillable = [
        'barcode',
        'brand',
        'name',
        'volume_ml',
        'package_type',
        'image_url',
        'image_path',
        'active',
    ];

    protected $casts = [
        'volume_ml' => 'integer',
        'active' => 'boolean',
    ];

    protected $appends = [
        'cover_url',
        'cover_srcset',
    ];

    public function getCoverUrlAttribute(): string
    {
        return $this->resolveResponsiveCoverData(
            $this->image_path,
            $this->image_url,
            asset('images/bebidas.png'),
            fn(string $path): string => Storage::url($path)
        )['src'];
    }

    public function getCoverSrcsetAttribute(): string
    {
        return $this->resolveResponsiveCoverData(
            $this->image_path,
            $this->image_url,
            asset('images/bebidas.png'),
            fn(string $path): string => Storage::url($path)
        )['srcset'];
    }
}
