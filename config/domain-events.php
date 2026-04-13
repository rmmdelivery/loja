<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Handlers sincronos (callables)
    |--------------------------------------------------------------------------
    | Mapeamento de eventName => list<callable(DomainEvent): void>.
    | Sao executados imediatamente na mesma thread pelo SimpleEventBus / EventHandlerRegistry.
    */
    'handlers' => [
        // 'order.paid' => [
        //     static function (\App\Domain\Events\DomainEvent $event): void {
        //     },
        // ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Handlers assincronos (class strings de invocaveis)
    |--------------------------------------------------------------------------
    | Mapeamento de eventName => list<class-string>.
    | Cada handler e enfileirado como ProcessDomainEventHandlerJob na fila domain-events.
    | Execute `php artisan domain-events:work` para processar.
    */
    'async_handlers' => [
        // 'order.paid' => [
        //     \App\Listeners\SendOrderPaidNotification::class,
        // ],
    ],
];
