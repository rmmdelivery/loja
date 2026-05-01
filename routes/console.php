<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('mercado-pago:reconcile-payments --limit=50')
    ->everyFiveMinutes()
    ->withoutOverlapping();

Schedule::command('tenants:release-inactive-slugs --days=30')
    ->daily()
    ->withoutOverlapping();

if ((bool) config('backup.enabled', false)) {
    $databaseBackup = Schedule::command('db:backup')
        ->withoutOverlapping();

    match ((string) config('backup.schedule', 'everySixHours')) {
        'hourly' => $databaseBackup->hourly(),
        'daily' => $databaseBackup->daily(),
        default => $databaseBackup->everySixHours(),
    };
}
