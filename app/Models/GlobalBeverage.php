<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class GlobalBeverage extends Model
{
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
    ];

    public function getCoverUrlAttribute(): string
    {
        if ($this->image_path) {
            $path = ltrim((string) $this->image_path, '/');

            if (Storage::disk('public')->exists($path)) {
                return Storage::url($path);
            }
        }

        if ($this->image_url) {
            return (string) $this->image_url;
        }

        return 'https://picsum.photos/seed/globalbebida/80/80';
    }
}
