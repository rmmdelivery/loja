<?php

use App\Models\Organization;
use App\Models\Unit;
use function Pest\Laravel\get;

it('shows inactive tenant notice on root path for inactive tenant domain', function () {
    $organization = Organization::query()->create([
        'name' => 'Org Inativa',
        'slug' => 'org-inativa-notice',
        'active' => false,
        'deactivated_at' => now()->subDays(3),
    ]);

    Unit::query()->create([
        'organization_id' => $organization->id,
        'name' => 'Matriz',
        'slug' => 'org-inativa-notice',
        'is_headquarters' => true,
        'active' => false,
        'deactivated_at' => now()->subDays(3),
    ]);

    $baseDomain = (string) config('tenancy.domains.development', 'ebdsystems.lvh.me');

    get("http://org-inativa-notice.{$baseDomain}/")
        ->assertOk()
        ->assertSee('Conta inativada')
        ->assertSee('Perda do dominio (30 dias)')
        ->assertSee('Exclusao total (90 dias)');
});

it('shows inactive tenant notice on vitrine path for inactive tenant domain', function () {
    $organization = Organization::query()->create([
        'name' => 'Org Inativa Vitrine',
        'slug' => 'org-inativa-vitrine',
        'active' => false,
        'deactivated_at' => now()->subDays(10),
    ]);

    Unit::query()->create([
        'organization_id' => $organization->id,
        'name' => 'Matriz',
        'slug' => 'org-inativa-vitrine',
        'is_headquarters' => true,
        'active' => false,
        'deactivated_at' => now()->subDays(10),
    ]);

    $baseDomain = (string) config('tenancy.domains.development', 'ebdsystems.lvh.me');

    get("http://org-inativa-vitrine.{$baseDomain}/vitrine")
        ->assertOk()
        ->assertSee('Esta loja foi inativada')
        ->assertSee('Recuperar conta');
});

it('keeps active tenant flow unchanged on root path', function () {
    $organization = Organization::query()->create([
        'name' => 'Org Ativa',
        'slug' => 'org-ativa-notice',
        'active' => true,
    ]);

    Unit::query()->create([
        'organization_id' => $organization->id,
        'name' => 'Matriz',
        'slug' => 'org-ativa-notice',
        'is_headquarters' => true,
        'active' => true,
    ]);

    $baseDomain = (string) config('tenancy.domains.development', 'ebdsystems.lvh.me');

    get("http://org-ativa-notice.{$baseDomain}/")
        ->assertRedirect('/vitrine');
});
