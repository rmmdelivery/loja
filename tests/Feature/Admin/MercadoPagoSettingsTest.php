<?php

use App\Models\Organization;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Http;

function createMercadoPagoSettingsTenant(string $slug, string $receivingMode = Organization::MERCADO_PAGO_RECEIVING_MODE_ORGANIZATION): array
{
    $organization = Organization::create([
        'name' => 'Org ' . strtoupper($slug),
        'slug' => $slug,
        'active' => true,
        'mercado_pago_receiving_mode' => $receivingMode,
    ]);

    $headquarters = Unit::create([
        'organization_id' => $organization->id,
        'name' => 'Matriz',
        'slug' => 'matriz',
        'is_headquarters' => true,
        'active' => true,
    ]);

    return [$organization, $headquarters];
}

test('somente desenvolvedor acessa a tela de comissao saas', function () {
    /** @var \Tests\TestCase $this */
    [$organization, $unit] = createMercadoPagoSettingsTenant('saas-admin-access');

    $developer = User::factory()->create([
        'role' => User::ROLE_DESENVOLVEDOR,
        'organization_id' => $organization->id,
        'unit_id' => $unit->id,
    ]);
    /** @var User $developer */

    $admin = User::factory()->create([
        'role' => User::ROLE_ADM,
        'organization_id' => $organization->id,
        'unit_id' => $unit->id,
    ]);
    /** @var User $admin */

    $this->actingAs($developer)
        ->get('http://saas-admin-access_matriz.edbsystem.lvh.me:8000/adm/saas/organizations')
        ->assertOk();

    $this->actingAs($admin)
        ->get('http://saas-admin-access_matriz.edbsystem.lvh.me:8000/adm/saas/organizations')
        ->assertForbidden();
});

test('organizacao pode mudar de retencao centralizada para conta propria por filial', function () {
    /** @var \Tests\TestCase $this */
    [$organization, $unit] = createMercadoPagoSettingsTenant('receiving-mode-switch');

    Unit::create([
        'organization_id' => $organization->id,
        'name' => 'Filial Centro',
        'slug' => 'centro',
        'is_headquarters' => false,
        'active' => true,
    ]);

    $manager = User::factory()->create([
        'role' => User::ROLE_GERENTE,
        'organization_id' => $organization->id,
        'unit_id' => $unit->id,
    ]);
    /** @var User $manager */

    $this->actingAs($manager)
        ->post('http://receiving-mode-switch_matriz.edbsystem.lvh.me:8000/admin/mercado-pago/organizacao/politica-recebimento', [
            'mercado_pago_receiving_mode' => Organization::MERCADO_PAGO_RECEIVING_MODE_UNIT,
        ])
        ->assertRedirect();

    expect($organization->fresh()->mercado_pago_receiving_mode)
        ->toBe(Organization::MERCADO_PAGO_RECEIVING_MODE_UNIT);
});

test('organizacao nao pode voltar para retencao centralizada quando ja opera por filial com filiais cadastradas', function () {
    /** @var \Tests\TestCase $this */
    [$organization, $unit] = createMercadoPagoSettingsTenant('receiving-mode-locked', Organization::MERCADO_PAGO_RECEIVING_MODE_UNIT);

    Unit::create([
        'organization_id' => $organization->id,
        'name' => 'Filial Sul',
        'slug' => 'sul',
        'is_headquarters' => false,
        'active' => true,
    ]);

    $manager = User::factory()->create([
        'role' => User::ROLE_GERENTE,
        'organization_id' => $organization->id,
        'unit_id' => $unit->id,
    ]);
    /** @var User $manager */

    $this->actingAs($manager)
        ->from('http://receiving-mode-locked_matriz.edbsystem.lvh.me:8000/admin/mercado-pago')
        ->post('http://receiving-mode-locked_matriz.edbsystem.lvh.me:8000/admin/mercado-pago/organizacao/politica-recebimento', [
            'mercado_pago_receiving_mode' => Organization::MERCADO_PAGO_RECEIVING_MODE_ORGANIZATION,
        ])
        ->assertRedirect('http://receiving-mode-locked_matriz.edbsystem.lvh.me:8000/admin/mercado-pago')
        ->assertSessionHas('error');

    expect($organization->fresh()->mercado_pago_receiving_mode)
        ->toBe(Organization::MERCADO_PAGO_RECEIVING_MODE_UNIT);
});

test('callback oauth conecta filial usando user_id do token quando users me falha', function () {
    /** @var \Tests\TestCase $this */
    [$organization, $unit] = createMercadoPagoSettingsTenant('oauth-token-user-id', Organization::MERCADO_PAGO_RECEIVING_MODE_UNIT);

    Http::fake([
        'https://api.mercadopago.com/oauth/token' => Http::response([
            'access_token' => 'MP_ACCESS_TOKEN',
            'refresh_token' => 'MP_REFRESH_TOKEN',
            'user_id' => 99887766,
        ], 200),
        'https://api.mercadopago.com/v1/users/me' => Http::response([
            'message' => 'forbidden',
        ], 403),
    ]);

    $state = encrypt([
        'scope' => 'unit',
        'id' => $unit->id,
        'organization_id' => $organization->id,
        'return_to' => 'http://oauth-token-user-id_matriz.edbsystem.lvh.me:8000/admin/mercado-pago',
    ]);

    $this->get('http://edbsystem.lvh.me:8000/admin/mercado-pago/callback?code=abc123&state=' . urlencode($state))
        ->assertRedirect('http://oauth-token-user-id_matriz.edbsystem.lvh.me:8000/admin/mercado-pago?oauth_status=success&oauth_message=Mercado+Pago+conectado+com+sucesso%21');

    expect($unit->fresh()->mercado_pago_access_token)->toBe('MP_ACCESS_TOKEN')
        ->and($unit->fresh()->mercado_pago_user_id)->toBe(99887766);
});

test('tokens do mercado pago sao persistidos de forma protegida no banco', function () {
    [$organization, $unit] = createMercadoPagoSettingsTenant('encrypted-token-storage');

    $organization->update([
        'mercado_pago_access_token' => 'ORG_SECRET_TOKEN',
        'mercado_pago_user_id' => '111222',
    ]);

    $unit->update([
        'mercado_pago_access_token' => 'UNIT_SECRET_TOKEN',
        'mercado_pago_user_id' => '333444',
    ]);

    $freshOrganization = $organization->fresh();
    $freshUnit = $unit->fresh();

    expect($freshOrganization->mercado_pago_access_token)->toBe('ORG_SECRET_TOKEN')
        ->and($freshUnit->mercado_pago_access_token)->toBe('UNIT_SECRET_TOKEN')
        ->and($freshOrganization->getRawOriginal('mercado_pago_access_token'))->not->toBe('ORG_SECRET_TOKEN')
        ->and($freshUnit->getRawOriginal('mercado_pago_access_token'))->not->toBe('UNIT_SECRET_TOKEN');
});

test('somente desenvolvedor pode disparar reconciliacao manual do mercado pago', function () {
    /** @var \Tests\TestCase $this */
    [$organization, $unit] = createMercadoPagoSettingsTenant('mp-reconcile-access');

    $developer = User::factory()->create([
        'role' => User::ROLE_DESENVOLVEDOR,
        'organization_id' => $organization->id,
        'unit_id' => $unit->id,
    ]);
    /** @var User $developer */

    $admin = User::factory()->create([
        'role' => User::ROLE_ADM,
        'organization_id' => $organization->id,
        'unit_id' => $unit->id,
    ]);
    /** @var User $admin */

    Artisan::shouldReceive('call')
        ->once()
        ->with('mercado-pago:reconcile-payments', [
            '--organization-id' => $organization->id,
            '--limit' => 50,
        ])
        ->andReturn(0);

    Artisan::shouldReceive('output')
        ->once()
        ->andReturn("Reconciliação iniciada para 1 pedido(s).\nPedido #10 reconciliado.");

    $this->actingAs($developer)
        ->post('http://mp-reconcile-access_matriz.edbsystem.lvh.me:8000/admin/mercado-pago/reconcile')
        ->assertRedirect('http://mp-reconcile-access_matriz.edbsystem.lvh.me:8000/admin/mercado-pago')
        ->assertSessionHas('mercado_pago_reconcile_report', function (array $report): bool {
            return $report['status'] === 'success'
                && $report['exit_code'] === 0
                && in_array('Pedido #10 reconciliado.', $report['output_lines'], true);
        });

    $this->actingAs($admin)
        ->post('http://mp-reconcile-access_matriz.edbsystem.lvh.me:8000/admin/mercado-pago/reconcile')
        ->assertForbidden();
});
