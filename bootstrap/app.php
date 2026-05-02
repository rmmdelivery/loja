<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->trustProxies(at: '*');
        $middleware->web(prepend: [
            \App\Http\Middleware\ConfigureTenantSession::class,
            \App\Http\Middleware\ShowInactiveTenantNotice::class,
        ]);

        $middleware->alias([
            'role'              => \App\Http\Middleware\RoleMiddleware::class,
            'address.required'  => \App\Http\Middleware\EnsureAddressExists::class,
            'tenant.context'    => \App\Http\Middleware\BindTenantContext::class,
            'service_hours'     => \App\Http\Middleware\EnsureWithinServiceHours::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })
    ->create();
