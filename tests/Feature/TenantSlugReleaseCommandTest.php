<?php

use App\Models\Organization;
use App\Models\Unit;
use function Pest\Laravel\artisan;

it('releases tenant slugs after inactivity grace period', function () {
    $organization = Organization::query()->create([
        'name' => 'Org Inativa',
        'slug' => 'org-inativa',
        'active' => false,
        'deactivated_at' => now()->subDays(31),
    ]);

    $unit = Unit::query()->create([
        'organization_id' => $organization->id,
        'name' => 'Matriz',
        'slug' => 'org-inativa',
        'is_headquarters' => true,
        'active' => false,
        'deactivated_at' => now()->subDays(31),
    ]);

    artisan('tenants:release-inactive-slugs --days=30')
        ->assertExitCode(0);

    $organization->refresh();
    $unit->refresh();

    expect($organization->slug)->not->toBe('org-inativa');
    expect($organization->slug)->toStartWith('inativo-org-');
    expect($organization->slug_released_at)->not->toBeNull();

    expect($unit->slug)->not->toBe('org-inativa');
    expect($unit->slug)->toStartWith('inativo-unit-');
    expect($unit->slug_released_at)->not->toBeNull();
});

it('does not release slug before grace period', function () {
    $organization = Organization::query()->create([
        'name' => 'Org Recente',
        'slug' => 'org-recente',
        'active' => false,
        'deactivated_at' => now()->subDays(5),
    ]);

    Unit::query()->create([
        'organization_id' => $organization->id,
        'name' => 'Matriz',
        'slug' => 'org-recente',
        'is_headquarters' => true,
        'active' => false,
        'deactivated_at' => now()->subDays(5),
    ]);

    artisan('tenants:release-inactive-slugs --days=30')
        ->assertExitCode(0);

    $organization->refresh();

    expect($organization->slug)->toBe('org-recente');
    expect($organization->slug_released_at)->toBeNull();
});
