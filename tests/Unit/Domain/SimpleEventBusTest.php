<?php

use App\Domain\Events\DomainEvent;
use App\Support\DomainEvents\SimpleEventBus;

it('dispatches event to registered handlers', function () {
    $handled = [];

    $bus = new SimpleEventBus([
        'test.event' => [
            function (DomainEvent $event) use (&$handled): void {
                $handled[] = $event->payload()['id'] ?? null;
            },
        ],
    ]);

    $event = new class implements DomainEvent {
        public function eventName(): string
        {
            return 'test.event';
        }

        public function payload(): array
        {
            return ['id' => 99];
        }
    };

    $bus->dispatch($event);

    expect($handled)->toBe([99]);
});
