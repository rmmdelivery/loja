<?php

namespace App\Jobs;

use App\Domain\Events\SerializedDomainEvent;
use App\Support\DomainEvents\EventHandlerRegistry;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

/**
 * Job responsavel por executar um handler assincrono de evento de dominio.
 *
 * O handler e identificado pelo nome de sua classe (invocavel).
 * O evento e reconstruido a partir do eventName + payload serializados.
 */
class ProcessDomainEventHandlerJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public string $queue = 'domain-events';

    public int $tries = 3;

    /**
     * @param array<string, mixed> $payload
     */
    public function __construct(
        private readonly string $handlerClass,
        private readonly string $eventName,
        private readonly array  $payload,
    ) {
    }

    public function handle(EventHandlerRegistry $registry): void
    {
        $event   = new SerializedDomainEvent($this->eventName, $this->payload);
        $handler = app($this->handlerClass);

        $handler($event);
    }
}
