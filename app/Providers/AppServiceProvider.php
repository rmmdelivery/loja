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
            // Em produção multi-tenant, manter o host atual da requisição.
            // Forçar a APP_URL aqui quebrava os subdomínios e enviava formulários
            // para o domínio base em vez da unidade atual.
            URL::forceScheme('https');
        }
    }
}
