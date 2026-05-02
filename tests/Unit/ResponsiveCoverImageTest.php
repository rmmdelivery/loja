<?php

use App\Models\Product;
use Tests\TestCase;

uses(TestCase::class);

it('builds r2 cover url and srcset directly from image path', function () {
    config()->set('filesystems.disks.r2.url', 'https://cdn.example.com');
    config()->set('filesystems.disks.r2.endpoint', '');
    config()->set('filesystems.disks.r2.bucket', '');

    $product = new Product([
        'name' => 'Pizza Calabresa',
        'image_path' => 'products/pizza-calabresa.webp',
        'image_url' => null,
    ]);

    expect($product->cover_url)->toBe('https://cdn.example.com/products/pizza-calabresa.webp')
        ->and($product->cover_srcset)->toBe(
            'https://cdn.example.com/products/pizza-calabresa-400.webp 400w, https://cdn.example.com/products/pizza-calabresa.webp 800w, https://cdn.example.com/products/pizza-calabresa-1200.webp 1200w'
        );
});

it('falls back to image_url when r2 is not configured', function () {
    config()->set('filesystems.disks.r2.url', '');
    config()->set('filesystems.disks.r2.endpoint', '');
    config()->set('filesystems.disks.r2.bucket', '');

    $product = new Product([
        'name' => 'Pizza Mussarela',
        'image_path' => 'products/pizza-mussarela.webp',
        'image_url' => 'https://images.example.com/pizza-mussarela.webp',
    ]);

    expect($product->cover_url)->toBe('https://images.example.com/pizza-mussarela.webp')
        ->and($product->cover_srcset)->toBe('');
});
