<?php

use App\Models\Organization;
use App\Models\PlatformSetting;
use App\Models\Unit;
use App\Models\User;
use App\Services\ManagerOrderService;
use Illuminate\Pagination\LengthAwarePaginator as Paginator;

function createTenantForOrderReconciliationFeedback(string $slug): array
{
    $organization = Organization::create([
        'name' => 'Org ' . strtoupper($slug),
        'slug' => $slug,
        'active' => true,
    ]);

    $unit = Unit::create([
        'organization_id' => $organization->id,
        'name' => 'Matriz',
        'slug' => 'matriz',
        'is_headquarters' => true,
        'active' => true,
    ]);

    return [$organization, $unit];
}

test('pagina de pedidos mostra ultimo status da reconciliacao', function () {
    /** @var \Tests\TestCase $this */
    [$organization, $unit] = createTenantForOrderReconciliationFeedback('order-reconcile-report');

    PlatformSetting::setValue(
        sprintf('orders.reconciliation_report.organization.%d.unit.%d', $organization->id, $unit->id),
        json_encode([
            'status' => 'success',
            'status_label' => 'Funcionando',
            'message' => 'Reconciliação concluída: 3 verificado(s), 1 atualizado(s), 2 sem alteração, 0 com falha.',
            'reconciled_at' => '2026-04-21T14:30:00-03:00',
            'total' => 3,
            'reconciled' => 1,
            'unchanged' => 2,
            'failed' => 0,
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
    );

    $admin = User::factory()->create([
        'role' => User::ROLE_ADM,
        'organization_id' => $organization->id,
        'unit_id' => $unit->id,
    ]);
    /** @var User $admin */

    $service = Mockery::mock(ManagerOrderService::class);
    $service->shouldReceive('list')
        ->once()
        ->andReturn(new Paginator(collect(), 0, 15));

    app()->instance(ManagerOrderService::class, $service);

    $this->actingAs($admin)
        ->get('http://order-reconcile-report_matriz.edbsystem.lvh.me:8000/gerente/pedidos')
        ->assertOk()
        ->assertSeeText('Última reconciliação registrada')
        ->assertSeeText('21/04/2026 14:30:00')
        ->assertSeeText('Funcionando')
        ->assertSeeText('Reconciliação concluída: 3 verificado(s), 1 atualizado(s), 2 sem alteração, 0 com falha.');
});

test('reconciliar pedidos grava relatorio da ultima execucao', function () {
    /** @var \Tests\TestCase $this */
    [$organization, $unit] = createTenantForOrderReconciliationFeedback('order-reconcile-submit');

    $admin = User::factory()->create([
        'role' => User::ROLE_ADM,
        'organization_id' => $organization->id,
        'unit_id' => $unit->id,
    ]);
    /** @var User $admin */

    $service = Mockery::mock(ManagerOrderService::class);
    $service->shouldReceive('reconcilePendingPayments')
        ->once()
        ->with($organization->id, $unit->id, 50)
        ->andReturn([
            'total' => 4,
            'reconciled' => 1,
            'unchanged' => 3,
            'failed' => 0,
        ]);

    app()->instance(ManagerOrderService::class, $service);

    $this->actingAs($admin)
        ->from('http://order-reconcile-submit_matriz.edbsystem.lvh.me:8000/gerente/pedidos')
        ->post('http://order-reconcile-submit_matriz.edbsystem.lvh.me:8000/gerente/pedidos/reconciliar')
        ->assertRedirect('http://order-reconcile-submit_matriz.edbsystem.lvh.me:8000/gerente/pedidos')
        ->assertSessionHas('reconciliationReport', function (array $report): bool {
            return $report['status'] === 'success'
                && $report['status_label'] === 'Funcionando'
                && $report['total'] === 4
                && $report['reconciled'] === 1
                && $report['failed'] === 0;
        });

    $stored = PlatformSetting::getValue(
        sprintf('orders.reconciliation_report.organization.%d.unit.%d', $organization->id, $unit->id)
    );

    expect($stored)->not->toBeNull();

    $decoded = json_decode((string) $stored, true);

    expect($decoded)
        ->toBeArray()
        ->and($decoded['status'])->toBe('success')
        ->and($decoded['status_label'])->toBe('Funcionando')
        ->and($decoded['total'])->toBe(4);
});
