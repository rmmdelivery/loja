<?php

namespace App\Support\DomainEvents;

use App\Domain\Events\DomainEvent;
use App\Domain\Events\EventBus;

class SimpleEventBus implements EventBus
{
    /**
     * @var array<string, list<callable(DomainEvent):void>>
     */
    private array $handlers;

    /**
     * @param array<string, list<callable(DomainEvent):void>> $handlers
     */
    public function __construct(array $handlers = [])
    {
        $this->handlers = $handlers;
    }

    public function dispatch(DomainEvent $event): void
    {
        foreach ($this->handlers[$event->eventName()] ?? [] as $handler) {
            $handler($event);
        }
    }
}
