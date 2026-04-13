<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

/**
 * Inicia um worker dedicado a fila de eventos de dominio.
 *
 * Uso: php artisan domain-events:work [--tries=3] [--sleep=3]
 */
class DomainEventsWorkCommand extends Command
{
    protected $signature = 'domain-events:work
                            {--tries=3 : Numero de tentativas antes de mover para dead-letter}
                            {--sleep=3 : Segundos de espera entre polls quando a fila esta vazia}';

    protected $description = 'Processa handlers assincronos de eventos de dominio via queue';

    public function handle(): int
    {
        $this->info('Iniciando worker domain-events...');

        $this->call('queue:work', [
            '--queue' => 'domain-events',
            '--tries' => (int) $this->option('tries'),
            '--sleep' => (int) $this->option('sleep'),
        ]);

        return Command::SUCCESS;
    }
}
