<?php

namespace App\Providers;

use App\Domain\Events\EventBus;
use App\Support\DomainEvents\EventDispatcher;
use App\Support\DomainEvents\EventHandlerRegistry;
use App\Support\DomainEvents\SimpleEventBus;
use Illuminate\Support\ServiceProvider;

class DomainEventServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(EventHandlerRegistry::class, function (): EventHandlerRegistry {
            /** @var array<string, list<callable>> $handlers */
            $handlers = config('domain-events.handlers', []);

            return new EventHandlerRegistry($handlers);
        });

        $this->app->singleton(EventBus::class, function (): EventBus {
            /** @var array<string, list<callable>> $handlers */
            $handlers = config('domain-events.handlers', []);

            return new SimpleEventBus($handlers);
        });

        $this->app->singleton(EventDispatcher::class, function (): EventDispatcher {
            return new EventDispatcher(
                $this->app->make(EventHandlerRegistry::class),
            );
        });
    }
}
