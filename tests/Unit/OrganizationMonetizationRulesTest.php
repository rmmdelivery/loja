<?php

use App\Models\Organization;
use App\Models\Unit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

function makeOrg(string $name): Organization
{
    return Organization::create(['name' => $name, 'active' => true]);
}

function makeHqUnit(int $orgId, array $extra = []): Unit
{
    return Unit::create(array_merge([
        'organization_id' => $orgId,
        'name'            => 'Matriz',
        'slug'            => 'matriz-' . $orgId . '-' . uniqid(),
        'is_headquarters' => true,
        'active'          => true,
    ], $extra));
}

test('trial applies zero commission and up to ten combos', function () {
    $org  = makeOrg('Org Trial');
    $unit = makeHqUnit($org->id, [
        'trial_starts_at'  => now()->subDays(2),
        'trial_ends_at'    => now()->addDays(28),
        'saas_upsell_steps' => 4,
    ]);

    expect($unit->isTrialActive())->toBeTrue()
        ->and($unit->getEffectiveCommissionPercentage())->toBe(0.0)
        ->and($unit->getAllowedActiveCombos())->toBe(Organization::TRIAL_ACTIVE_COMBOS);
});

test('post trial starts at base 3 percent and 4 combos', function () {
    $org  = makeOrg('Org Base');
    $unit = makeHqUnit($org->id, [
        'trial_starts_at'  => now()->subDays(50),
        'trial_ends_at'    => now()->subDays(20),
        'saas_upsell_steps' => 0,
    ]);

    expect($unit->isTrialActive())->toBeFalse()
        ->and($unit->getEffectiveCommissionPercentage())->toBe(3.0)
        ->and($unit->getAllowedActiveCombos())->toBe(4);
});

test('each upsell step increases combo slot and commission with max ten combos', function () {
    $org  = makeOrg('Org Upsell');
    $unit = makeHqUnit($org->id, [
        'trial_starts_at'  => now()->subDays(60),
        'trial_ends_at'    => now()->subDays(30),
        'saas_upsell_steps' => 0,
    ]);

    $unit->unlockOneMoreComboSlot();
    $unit->refresh();

    expect($unit->getEffectiveCommissionPercentage())->toBe(4.0)
        ->and($unit->getAllowedActiveCombos())->toBe(5);

    for ($i = 0; $i < 10; $i++) {
        $unit->unlockOneMoreComboSlot();
        $unit->refresh();
    }

    expect($unit->getAllowedActiveCombos())->toBe(Organization::MAX_ACTIVE_COMBOS)
        ->and($unit->getEffectiveCommissionPercentage())->toBe(9.0);
});

test('reactivation grace policy keeps plan only when returning within thirty days', function () {
    // Fixar o tempo para evitar drift entre forceFill() e a chamada ao método
    Carbon::setTestNow('2026-05-03 12:00:00');

    $org = makeOrg('Org Reactivation');

    $org->forceFill(['active' => false, 'deactivated_at' => Carbon::now()->subDays(10)])->save();
    expect($org->shouldKeepPlanOnReactivation())->toBeTrue(); // 10 dias: dentro da janela

    $org->forceFill(['deactivated_at' => Carbon::now()->subDays(30)])->save();
    expect($org->shouldKeepPlanOnReactivation())->toBeTrue(); // 30 dias: exatamente no limite (<= 30)

    $org->forceFill(['deactivated_at' => Carbon::now()->subDays(31)])->save();
    expect($org->shouldKeepPlanOnReactivation())->toBeFalse(); // 31 dias: fora da janela

    $org->forceFill(['deactivated_at' => null])->save();
    expect($org->shouldKeepPlanOnReactivation())->toBeFalse(); // null: sem data de desativação

    Carbon::setTestNow(); // resetar tempo fixado
});
