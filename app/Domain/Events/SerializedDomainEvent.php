<?php

namespace App\Domain\Events;

/**
 * Wrapper imutavel para eventos serializados (uso em jobs assincronos).
 */
final class SerializedDomainEvent implements DomainEvent
{
    /**
     * @param array<string, mixed> $payload
     */
    public function __construct(
        private readonly string $name,
        private readonly array  $payload,
    ) {
    }

    public function eventName(): string
    {
        return $this->name;
    }

    public function payload(): array
    {
        return $this->payload;
    }
}
