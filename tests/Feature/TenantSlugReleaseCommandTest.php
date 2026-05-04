<?php

use App\Models\Organization;
use App\Models\Unit;
use function Pest\Laravel\artisan;

it('releases tenant slugs after inactivity grace period', function () {
    $organization = Organization::query()->create([
        'name'           => 'Org Inativa',
        'active'         => false,
        'deactivated_at' => now()->subDays(31),
    ]);

    $unit = Unit::query()->create([
        'organization_id' => $organization->id,
        'name'            => 'Matriz',
        'slug'            => 'org-inativa',
        'is_headquarters' => true,
        'active'          => false,
        'deactivated_at'  => now()->subDays(31),
    ]);

    artisan('tenants:release-inactive-slugs --days=30')
        ->assertExitCode(0);

    $unit->refresh();

    expect($unit->slug)->not->toBe('org-inativa');
    expect($unit->slug)->toStartWith('inativo-unit-');
    expect($unit->slug_released_at)->not->toBeNull();
});

it('does not release slug before grace period', function () {
    $organization = Organization::query()->create([
        'name'           => 'Org Recente',
        'active'         => false,
        'deactivated_at' => now()->subDays(5),
    ]);

    $unit = Unit::query()->create([
        'organization_id' => $organization->id,
        'name'            => 'Matriz',
        'slug'            => 'org-recente',
        'is_headquarters' => true,
        'active'          => false,
        'deactivated_at'  => now()->subDays(5),
    ]);

    artisan('tenants:release-inactive-slugs --days=30')
        ->assertExitCode(0);

    $unit->refresh();

    expect($unit->slug)->toBe('org-recente');
    expect($unit->slug_released_at)->toBeNull();
});
