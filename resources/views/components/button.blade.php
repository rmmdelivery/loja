@props([
    'variant' => 'primary',
    'type' => 'submit',
])

@php
    $base = 'inline-flex min-h-11 items-center justify-center rounded-lg border border-transparent px-4 py-2 text-sm font-semibold text-white focus:outline-none focus:ring-2 focus:ring-offset-2 transition ease-in-out duration-150 sm:text-xs sm:uppercase sm:tracking-widest';

    $variants = [
        'primary'   => 'bg-green-600 hover:bg-green-700 focus:bg-green-700 active:bg-green-800 focus:ring-green-500',
        'cta'       => 'bg-orange-500 hover:bg-orange-600 focus:bg-orange-600 active:bg-orange-700 focus:ring-orange-500',
        'danger'    => 'bg-red-600 hover:bg-red-500 active:bg-red-700 focus:ring-red-500',
        'secondary' => 'bg-white border-gray-300 text-gray-700 shadow-sm hover:bg-gray-50 focus:ring-green-500',
    ];

    $classes = $base . ' ' . ($variants[$variant] ?? $variants['primary']);
@endphp

<button {{ $attributes->merge(['type' => $type, 'class' => $classes]) }}>
    {{ $slot }}
</button>
