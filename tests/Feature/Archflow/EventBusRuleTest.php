<?php

use Illuminate\Support\Facades\File;

it('domain event provider is registered in bootstrap providers', function () {
    $providers = File::get(base_path('bootstrap/providers.php'));

    expect($providers)->toContain('App\\Providers\\DomainEventServiceProvider::class');
});

it('domain event service provider binds event bus to simple event bus', function () {
    $provider = File::get(base_path('app/Providers/DomainEventServiceProvider.php'));

    expect($provider)->toContain('EventBus::class')
        ->and($provider)->toContain('SimpleEventBus');
});

it('domain events config exposes handlers map', function () {
    $config = File::get(base_path('config/domain-events.php'));

    expect($config)->toContain("'handlers' => [");
});
