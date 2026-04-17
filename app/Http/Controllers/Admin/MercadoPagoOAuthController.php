<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Organization;
use App\Models\Unit;
use App\Services\MercadoPagoService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class MercadoPagoOAuthController extends Controller
{
    public function __construct(private readonly MercadoPagoService $mercadoPagoService)
    {
    }

    public function index(Request $request)
    {
        $organization = Organization::with(['units' => fn ($query) => $query->orderByDesc('is_headquarters')->orderBy('name')])
            ->findOrFail((int) $request->user()->organization_id);

        $oauthDiagnostics = $this->mercadoPagoService->getOAuthConfigurationDiagnostics();

        return view('admin.mercado-pago.index', [
            'organization' => $organization,
            'units' => $organization->units,
            'oauthReady' => $oauthDiagnostics['ready'],
            'oauthDiagnostics' => $oauthDiagnostics,
            'defaultCommission' => $this->mercadoPagoService->getDefaultPlatformCommissionPercentage(),
            'organizationCommission' => $organization->saas_commission_percentage,
            'receivingModeOptions' => [
                Organization::MERCADO_PAGO_RECEIVING_MODE_ORGANIZATION => 'Reter faturamento na organização',
                Organization::MERCADO_PAGO_RECEIVING_MODE_UNIT => 'Cada filial com sua propria conta',
            ],
            'modeLocked' => $organization->usesUnitMercadoPagoAccounts() && $organization->hasRegisteredBranches(),
        ]);
    }

    public function updateReceivingMode(Request $request): RedirectResponse
    {
        $organization = Organization::findOrFail((int) $request->user()->organization_id);

        $validated = $request->validate([
            'mercado_pago_receiving_mode' => ['required', 'in:organization_retains,unit_own_account'],
        ]);

        $nextMode = (string) $validated['mercado_pago_receiving_mode'];

        if (! $organization->canChangeMercadoPagoReceivingModeTo($nextMode)) {
            return $this->redirectToPanel($request)->with('error', 'Esta organizacao ja opera com conta propria por filial e possui filiais cadastradas. Para alterar essa politica, solicite o ajuste ao suporte.');
        }

        $organization->update([
            'mercado_pago_receiving_mode' => $nextMode,
        ]);

        return $this->redirectToPanel($request)->with('success', 'Politica de recebimento atualizada.');
    }

    /**
     * Redireciona para autorização do Mercado Pago
     */
    public function redirectToOAuth(Request $request, Unit $unit)
    {
        abort_unless((int) $unit->organization_id === (int) $request->user()->organization_id, 403);

        $organization = $unit->relationLoaded('organization') ? $unit->organization : $unit->organization()->first();

        if ($organization?->usesOrganizationMercadoPagoAccount()) {
            return $this->redirectToPanel($request)->with('error', 'A organizacao esta configurada para reter faturamento. Conecte apenas a conta da organizacao.');
        }

        if (! $this->mercadoPagoService->hasOAuthConfiguration()) {
            return $this->redirectToPanel($request)->with('error', 'OAuth do Mercado Pago não está configurado nesta instalação. Defina CLIENT_ID, CLIENT_SECRET e uma REDIRECT_URI HTTPS central.');
        }

        $url = $this->mercadoPagoService->getOAuthAuthorizationUrl($unit, 'unit');

        return redirect($url);
    }

    public function redirectOrganizationToOAuth(Request $request)
    {
        $organization = Organization::findOrFail((int) $request->user()->organization_id);

        if ($organization->usesUnitMercadoPagoAccounts()) {
            return $this->redirectToPanel($request)->with('error', 'A organizacao esta configurada para que cada filial use sua propria conta. Conecte as filiais individualmente.');
        }

        if (! $this->mercadoPagoService->hasOAuthConfiguration()) {
            return $this->redirectToPanel($request)->with('error', 'OAuth do Mercado Pago não está configurado nesta instalação. Defina CLIENT_ID, CLIENT_SECRET e uma REDIRECT_URI HTTPS central.');
        }

        $url = $this->mercadoPagoService->getOAuthAuthorizationUrl($organization, 'organization');

        return redirect($url);
    }

    /**
     * Callback OAuth - Mercado Pago retorna aqui com código de autorização
     */
    public function callback(Request $request)
    {
        try {
            $code = $request->get('code');
            $state = $request->get('state');
            $error = $request->get('error');

            if ($error) {
                Log::channel('mercado-pago')->error('OAuth error', ['error' => $error]);
                return $this->redirectToPanel($request)->with('error', 'Erro na autorização: ' . $error);
            }

            if (!$code || !$state) {
                return $this->redirectToPanel($request)->with('error', 'Parâmetros inválidos.');
            }

            $stateData = decrypt($state);

            if (is_array($stateData)) {
                $scope = $stateData['scope'] ?? 'unit';
                $ownerId = (int) ($stateData['id'] ?? 0);
            } else {
                $scope = 'unit';
                $ownerId = (int) $stateData;
            }

            $unit = null;
            $organization = null;

            if ($scope === 'organization') {
                $organization = Organization::findOrFail($ownerId);
            } else {
                $unit = Unit::findOrFail($ownerId);
                $organization = $unit->organization;
            }

            abort_unless((int) $organization->id === (int) $request->user()->organization_id, 403);

            // Trocar código por access token
            $redirectUri = (string) Config::get('mercado-pago.redirect_uri', '');

            $response = Http::post('https://api.mercadopago.com/oauth/token', [
                'client_id' => Config::get('mercado-pago.client_id'),
                'client_secret' => Config::get('mercado-pago.client_secret'),
                'grant_type' => 'authorization_code',
                'code' => $code,
                'redirect_uri' => filled($redirectUri) ? $redirectUri : route('admin.mercado-pago.callback'),
            ]);

            if (!$response->successful()) {
                Log::channel('mercado-pago')->error('Token exchange failed', ['response' => $response->json()]);
                return $this->redirectToPanel($request)->with('error', 'Erro ao obter token.');
            }

            $data = $response->json();

            // Obter informações do usuário Mercado Pago
            $userResponse = Http::withHeaders([
                'Authorization' => 'Bearer ' . $data['access_token'],
            ])->get('https://api.mercadopago.com/v1/users/me');

            if (!$userResponse->successful()) {
                Log::channel('mercado-pago')->error('User info failed', ['response' => $userResponse->json()]);
                return $this->redirectToPanel($request)->with('error', 'Erro ao obter informações do usuário.');
            }

            $userData = $userResponse->json();

            $payload = [
                'mercado_pago_access_token' => $data['access_token'],
                'mercado_pago_user_id' => $userData['id'],
                'mercado_pago_connected_at' => now(),
            ];

            if ($scope === 'organization') {
                $organization->update($payload);

                Log::channel('mercado-pago')->info('Organization connected to Mercado Pago', [
                    'organization_id' => $organization->id,
                    'mp_user_id' => $userData['id'],
                ]);
            } else {
                $unit->update($payload);

                Log::channel('mercado-pago')->info('Unit connected to Mercado Pago', [
                    'unit_id' => $unit->id,
                    'organization_id' => $organization?->id,
                    'mp_user_id' => $userData['id'],
                ]);
            }

            return $this->redirectToPanel($request)->with('success', 'Mercado Pago conectado com sucesso!');
        } catch (\Exception $e) {
            Log::channel('mercado-pago')->error('OAuth callback exception', ['error' => $e->getMessage()]);
            return $this->redirectToPanel($request)->with('error', 'Erro ao conectar: ' . $e->getMessage());
        }
    }

    /**
     * Desconectar Mercado Pago
     */
    public function disconnect(Request $request, Unit $unit)
    {
        abort_unless((int) $unit->organization_id === (int) $request->user()->organization_id, 403);

        $unit->update([
            'mercado_pago_access_token' => null,
            'mercado_pago_user_id' => null,
            'mercado_pago_connected_at' => null,
        ]);

        Log::channel('mercado-pago')->info('Unit disconnected from Mercado Pago', ['unit_id' => $unit->id]);

        return $this->redirectToPanel($request)->with('success', 'Mercado Pago desconectado da unidade.');
    }

    public function disconnectOrganization(Request $request)
    {
        $organization = Organization::findOrFail((int) $request->user()->organization_id);

        $organization->update([
            'mercado_pago_access_token' => null,
            'mercado_pago_user_id' => null,
            'mercado_pago_connected_at' => null,
        ]);

        Log::channel('mercado-pago')->info('Organization disconnected from Mercado Pago', ['organization_id' => $organization->id]);

        return $this->redirectToPanel($request)->with('success', 'Mercado Pago desconectado da organização.');
    }

    private function redirectToPanel(Request $request): RedirectResponse
    {
        return redirect()->route('admin.mercado-pago.index');
    }
}
