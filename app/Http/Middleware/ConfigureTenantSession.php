<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class ConfigureTenantSession
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! env('SESSION_SHARE_ACROSS_SUBDOMAINS', false)) {
            $baseCookie = (string) env(
                'SESSION_COOKIE',
                Str::slug(env('APP_NAME', 'laravel')).'-session'
            );

            $normalizedHost = Str::of($request->getHost())
                ->lower()
                ->replaceMatches('/[^a-z0-9]+/', '-')
                ->trim('-')
                ->value();

            if ($normalizedHost !== '') {
                $cookieName = "{$baseCookie}-{$normalizedHost}";

                config([
                    'session.cookie' => $cookieName,
                    'session.domain' => null,
                ]);

                try {
                    app('session')->driver()->setName($cookieName);
                } catch (\Throwable) {
                    // Ignora se a sessão ainda não estiver inicializada neste ciclo.
                }
            }
        }

        if (app()->environment('production') && env('SESSION_SECURE_COOKIE') === null) {
            config(['session.secure' => true]);
        }

        return $next($request);
    }
}
