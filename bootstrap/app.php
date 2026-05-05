<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Session\TokenMismatchException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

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

        $middleware->web(append: [
            \App\Http\Middleware\EnforceSessionInactivity::class,
        ]);

        $middleware->alias([
            'role'              => \App\Http\Middleware\RoleMiddleware::class,
            'address.required'  => \App\Http\Middleware\EnsureAddressExists::class,
            'tenant.context'    => \App\Http\Middleware\BindTenantContext::class,
            'service_hours'     => \App\Http\Middleware\EnsureWithinServiceHours::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (\Throwable $e, Request $request) {
            $isSessionExpired = $e instanceof TokenMismatchException
                || ($e instanceof HttpExceptionInterface && $e->getStatusCode() === 419);

            if (! $isSessionExpired) {
                return null;
            }

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Sua sessao expirou. Faca login novamente para continuar.',
                ], 419);
            }

            if ($request->isMethod('GET')) {
                $request->session()->put('url.intended', $request->fullUrl());
            } else {
                $referer = (string) $request->headers->get('referer', '');
                $refererHost = parse_url($referer, PHP_URL_HOST);

                if (
                    $referer !== ''
                    && (! is_string($refererHost) || trim($refererHost) === '' || strtolower($refererHost) === strtolower($request->getHost()))
                ) {
                    $request->session()->put('url.intended', $referer);
                }
            }

            return redirect()->guest(route('login', absolute: false))
                ->with('status', 'Sua sessao expirou. Faca login novamente para continuar.');
        });
    })
    ->create();
