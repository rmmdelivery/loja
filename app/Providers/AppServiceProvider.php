<?php

namespace App\Providers;

use App\Support\Tenancy\TenantContext;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(TenantContext::class, static fn (): TenantContext => new TenantContext(0, 0));
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if (app()->environment('production')) {
            // Lê a APP_URL do .env / ambiente
            $appUrl = config('app.url');

            if (! empty($appUrl)) {
                // Força host/raiz das URLs (route(), url(), etc.)
                URL::forceRootUrl($appUrl);

                // Se APP_URL começar com https, força o esquema https
                if (str_starts_with($appUrl, 'https://')) {
                    URL::forceScheme('https');
                }
            } else {
                // Fallback: pelo menos garante https
                URL::forceScheme('https');
            }
        }
    }
}
