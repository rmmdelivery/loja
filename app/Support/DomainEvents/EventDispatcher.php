<?php

namespace App\Support\DomainEvents;

use App\Domain\Events\DomainEvent;
use App\Jobs\ProcessDomainEventHandlerJob;

/**
 * Orquestrador de dispatch: roteia eventos para handlers sincronos (inline)
 * e assincronos (queue via ProcessDomainEventHandlerJob).
 */
final class EventDispatcher
{
    public function __construct(
        private readonly EventHandlerRegistry $registry,
    ) {
    }

    /**
     * Dispara handlers sincronos imediatamente na mesma thread.
     */
    public function dispatchSync(DomainEvent $event): void
    {
        foreach ($this->registry->handlersFor($event->eventName()) as $handler) {
            $handler($event);
        }
    }

    /**
     * Enfileira handlers assincronos (class strings de invocaveis) para execucao no worker.
     * Os handlers sao lidos de config/domain-events.php -> async_handlers.
     */
    public function dispatchAsync(DomainEvent $event): void
    {
        /** @var array<string, list<string>> $asyncHandlers */
        $asyncHandlers = config('domain-events.async_handlers', []);

        foreach ($asyncHandlers[$event->eventName()] ?? [] as $handlerClass) {
            ProcessDomainEventHandlerJob::dispatch(
                $handlerClass,
                $event->eventName(),
                $event->payload(),
            )->onQueue('domain-events');
        }
    }

    public function getRegistry(): EventHandlerRegistry
    {
        return $this->registry;
    }
}
