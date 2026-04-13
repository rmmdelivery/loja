<?php

namespace App\Domain\Events;

interface EventBus
{
    public function dispatch(DomainEvent $event): void;
}
