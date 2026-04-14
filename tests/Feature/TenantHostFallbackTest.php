<?php

use App\Models\Organization;
use App\Models\Unit;

it('serves the storefront on the base production domain', function () {
    config()->set('tenancy.domains.production', 'ebdsystems.com');

    $organization = Organization::create([
        'name' => 'EBD Systems',
        'slug' => 'ebd-systems',
        'active' => true,
    ]);

    Unit::create([
        'organization_id' => $organization->id,
        'name' => 'Matriz',
        'slug' => 'matriz',
        'is_headquarters' => true,
        'active' => true,
    ]);

    $this->get('/', [
        'Host' => 'ebdsystems.com',
    ])->assertOk();
});
