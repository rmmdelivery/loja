<?php

namespace App\Support\DomainEvents;

use App\Domain\Events\DomainEvent;

/**
 * Registro central de handlers de dominio.
 *
 * Handlers sincronos: callables registrados em runtime ou via config/domain-events.php.
 * Handlers assincronos: class strings invocaveis registrados em config/domain-events.php async_handlers.
 */
final class EventHandlerRegistry
{
    /**
     * @var array<string, list<callable(DomainEvent): void>>
     */
    private array $handlers;

    /**
     * @param array<string, list<callable(DomainEvent): void>> $handlers
     */
    public function __construct(array $handlers = [])
    {
        $this->handlers = $handlers;
    }

    /**
     * Registra um handler sincrono em runtime.
     *
     * @param callable(DomainEvent): void $handler
     */
    public function register(string $eventName, callable $handler): void
    {
        $this->handlers[$eventName][] = $handler;
    }

    /**
     * @return list<callable(DomainEvent): void>
     */
    public function handlersFor(string $eventName): array
    {
        return $this->handlers[$eventName] ?? [];
    }

    /**
     * @return array<string, list<callable(DomainEvent): void>>
     */
    public function all(): array
    {
        return $this->handlers;
    }
}
