<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MercadoPagoAccount;
use App\Models\Organization;
use App\Models\Unit;
use App\Services\MercadoPagoService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class MercadoPagoOAuthController extends Controller
{
    public function __construct(private readonly MercadoPagoService $mercadoPagoService) {}

    public function index(Request $request)
    {
        $organization = Organization::with([
            'units'             => fn($q) => $q->orderByDesc('is_headquarters')->orderBy('name'),
            'mercadoPagoAccount',
        ])->findOrFail((int) $request->user()->organization_id);

        $hqUnit = $organization->units->firstWhere('is_headquarters', true);

        $oauthDiagnostics = $this->mercadoPagoService->getOAuthConfigurationDiagnostics();

        return view('admin.mercado-pago.index', [
            'organization'         => $organization,
            'hqUnit'               => $hqUnit,
            'units'                => $organization->units,
            'oauthReady'           => $oauthDiagnostics['ready'],
            'oauthDiagnostics'     => $oauthDiagnostics,
            'defaultCommission'    => $this->mercadoPagoService->getDefaultPlatformCommissionPercentage(),
            'effectiveCommission'  => $hqUnit?->getEffectiveCommissionPercentage() ?? 0.0,
            'allowedActiveCombos'  => $hqUnit?->getAllowedActiveCombos() ?? Organization::TRIAL_ACTIVE_COMBOS,
            'receivingModeOptions' => [
                MercadoPagoAccount::MODE_ORGANIZATION => 'Reter faturamento na organização',
                MercadoPagoAccount::MODE_UNIT         => 'Cada filial com sua propria conta',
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
            return $this->redirectToPanel($request)->with('error', 'Esta organizacao ja opera com conta propria por filial e possui filiais cadastradas. Para alterar essa politica, solicite o ajuste com a equipe tecnica.');
        }

        MercadoPagoAccount::updateOrCreate(
            ['organization_id' => $organization->id, 'unit_id' => null],
            ['receiving_mode' => $nextMode],
        );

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

        $url = $this->mercadoPagoService->getOAuthAuthorizationUrl($unit, 'unit', [
            'organization_id' => (int) $unit->organization_id,
            'return_to' => $this->resolvePanelUrl($request),
        ]);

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

        $url = $this->mercadoPagoService->getOAuthAuthorizationUrl($organization, 'organization', [
            'organization_id' => (int) $organization->id,
            'return_to' => $this->resolvePanelUrl($request),
        ]);

        return redirect($url);
    }

    /**
     * Callback OAuth - Mercado Pago retorna aqui com código de autorização
     */
    public function callback(Request $request)
    {
        $stateData = null;

        try {
            $code = $request->get('code');
            $state = $request->get('state');
            $error = $request->get('error');

            if ($error) {
                Log::channel('mercado-pago')->error('OAuth error', ['error' => $error]);
                return $this->redirectToPanel($request, $stateData, 'error', 'Erro na autorização: ' . $error);
            }

            if (!$code || !$state) {
                return $this->redirectToPanel($request, $stateData, 'error', 'Parâmetros inválidos.');
            }

            $stateData = decrypt($state);

            if (is_array($stateData)) {
                $scope = $stateData['scope'] ?? 'unit';
                $ownerId = (int) ($stateData['id'] ?? 0);
                $pkceVerifier = isset($stateData['pkce_verifier']) ? (string) $stateData['pkce_verifier'] : null;
            } else {
                $scope = 'unit';
                $ownerId = (int) $stateData;
                $pkceVerifier = null;
            }

            $unit = null;
            $organization = null;

            if ($scope === 'organization') {
                $organization = Organization::findOrFail($ownerId);
            } else {
                $unit = Unit::findOrFail($ownerId);
                $organization = $unit->organization;
            }

            if ($request->user()) {
                abort_unless((int) $organization->id === (int) $request->user()->organization_id, 403);
            }

            // Trocar código por access token
            $redirectUri = (string) Config::get('mercado-pago.redirect_uri', '');

            $tokenPayload = [
                'client_id' => Config::get('mercado-pago.client_id'),
                'client_secret' => Config::get('mercado-pago.client_secret'),
                'grant_type' => 'authorization_code',
                'code' => $code,
                'redirect_uri' => filled($redirectUri) ? $redirectUri : route('admin.mercado-pago.callback'),
            ];

            if (filled($pkceVerifier)) {
                $tokenPayload['code_verifier'] = $pkceVerifier;
            }

            $response = Http::post('https://api.mercadopago.com/oauth/token', $tokenPayload);

            if (!$response->successful()) {
                Log::channel('mercado-pago')->error('Token exchange failed', [
                    'status' => $response->status(),
                    'response' => $this->sanitizeMercadoPagoResponseForLogs($response->json()),
                ]);
                return $this->redirectToPanel($request, $stateData, 'error', 'Erro ao obter token.');
            }

            $data = $response->json();
            $mercadoPagoUserId = $this->extractMercadoPagoUserIdFromTokenResponse($data);

            if ($mercadoPagoUserId === null) {
                $userResponse = Http::withHeaders([
                    'Authorization' => 'Bearer ' . $data['access_token'],
                ])->get('https://api.mercadopago.com/v1/users/me');

                if (! $userResponse->successful()) {
                    Log::channel('mercado-pago')->error('User info failed', [
                        'status' => $userResponse->status(),
                        'response' => $this->sanitizeMercadoPagoResponseForLogs($userResponse->json()),
                        'token_response_keys' => array_keys($data),
                    ]);

                    return $this->redirectToPanel($request, $stateData, 'error', 'Erro ao obter informações do usuário.');
                }

                $userData = $userResponse->json();
                $mercadoPagoUserId = isset($userData['id']) ? (string) $userData['id'] : null;
            }

            if ($mercadoPagoUserId === null) {
                Log::channel('mercado-pago')->error('Unable to resolve Mercado Pago user id', [
                    'token_response_keys' => array_keys($data),
                ]);

                return $this->redirectToPanel($request, $stateData, 'error', 'Erro ao identificar a conta conectada no Mercado Pago.');
            }

            $payload = [
                'access_token' => $data['access_token'],
                'mp_user_id'   => $mercadoPagoUserId,
                'connected_at' => now(),
            ];

            if ($scope === 'organization') {
                MercadoPagoAccount::updateOrCreate(
                    ['organization_id' => $organization->id, 'unit_id' => null],
                    $payload,
                );

                Log::channel('mercado-pago')->info('Organization connected to Mercado Pago', [
                    'organization_id' => $organization->id,
                    'mp_user_id'      => $mercadoPagoUserId,
                ]);
            } else {
                MercadoPagoAccount::updateOrCreate(
                    ['unit_id' => $unit->id],
                    array_merge($payload, ['organization_id' => $unit->organization_id, 'receiving_mode' => MercadoPagoAccount::MODE_UNIT]),
                );

                Log::channel('mercado-pago')->info('Unit connected to Mercado Pago', [
                    'unit_id'         => $unit->id,
                    'organization_id' => $organization?->id,
                    'mp_user_id'      => $mercadoPagoUserId,
                ]);
            }

            return $this->redirectToPanel($request, $stateData, 'success', 'Mercado Pago conectado com sucesso!');
        } catch (\Exception $e) {
            Log::channel('mercado-pago')->error('OAuth callback exception', ['error' => $e->getMessage()]);
            return $this->redirectToPanel($request, $stateData, 'error', 'Erro ao conectar: ' . $e->getMessage());
        }
    }

    /**
     * Desconectar Mercado Pago
     */
    public function disconnect(Request $request, Unit $unit)
    {
        abort_unless((int) $unit->organization_id === (int) $request->user()->organization_id, 403);

        MercadoPagoAccount::where('unit_id', $unit->id)->update([
            'access_token' => null,
            'mp_user_id'   => null,
            'connected_at' => null,
        ]);

        Log::channel('mercado-pago')->info('Unit disconnected from Mercado Pago', ['unit_id' => $unit->id]);

        return $this->redirectToPanel($request)->with('success', 'Mercado Pago desconectado da unidade.');
    }

    public function disconnectOrganization(Request $request)
    {
        $organization = Organization::findOrFail((int) $request->user()->organization_id);

        MercadoPagoAccount::where('organization_id', $organization->id)
            ->whereNull('unit_id')
            ->update([
                'access_token' => null,
                'mp_user_id'   => null,
                'connected_at' => null,
            ]);

        Log::channel('mercado-pago')->info('Organization disconnected from Mercado Pago', ['organization_id' => $organization->id]);

        return $this->redirectToPanel($request)->with('success', 'Mercado Pago desconectado da organização.');
    }

    public function reconcilePayments(Request $request): RedirectResponse
    {
        $organization = Organization::findOrFail((int) $request->user()->organization_id);
        $limit = 50;

        $exitCode = Artisan::call('mercado-pago:reconcile-payments', [
            '--organization-id' => $organization->id,
            '--limit' => $limit,
        ]);

        $output = trim(Artisan::output());
        $outputLines = $output === ''
            ? ['A execução não retornou mensagens no console.']
            : (preg_split('/\r\n|\r|\n/', $output) ?: ['A execução não retornou mensagens no console.']);

        $status = $exitCode === 0 ? 'success' : 'error';
        $title = $exitCode === 0
            ? 'Reconciliação executada com sucesso.'
            : 'Reconciliação finalizada com falhas.';

        if ($exitCode === 0 && str_contains(mb_strtolower($output), 'nenhum pagamento pendente encontrado')) {
            $status = 'warning';
            $title = 'Reconciliação executada sem pagamentos pendentes.';
        }

        return $this->redirectToPanel($request)->with('mercado_pago_reconcile_report', [
            'status' => $status,
            'title' => $title,
            'summary' => sprintf(
                'Organização #%d, limite %d, execução em %s.',
                $organization->id,
                $limit,
                now()->format('d/m/Y H:i:s')
            ),
            'exit_code' => $exitCode,
            'output_lines' => $outputLines,
            'log_lines' => $this->readMercadoPagoLogLines(),
        ]);
    }

    private function redirectToPanel(Request $request, ?array $stateData = null, ?string $status = null, ?string $message = null): RedirectResponse
    {
        $returnTo = is_array($stateData) ? ($stateData['return_to'] ?? null) : null;

        if (is_string($returnTo) && $this->isAllowedPanelUrl($returnTo)) {
            $separator = str_contains($returnTo, '?') ? '&' : '?';
            $query = $status !== null && $message !== null
                ? $separator . http_build_query([
                    'oauth_status' => $status,
                    'oauth_message' => $message,
                ])
                : '';

            return redirect()->away($returnTo . $query);
        }

        if ($status !== null && $message !== null) {
            return redirect()->route('admin.mercado-pago.index')->with($status, $message);
        }

        return redirect()->route('admin.mercado-pago.index');
    }

    private function resolvePanelUrl(Request $request): string
    {
        $user = $request->user();

        if ($user) {
            $unitSlug = (string) Unit::query()
                ->where('organization_id', $user->organization_id)
                ->whereKey($user->unit_id)
                ->value('slug');

            if ($unitSlug !== '') {
                return $this->buildTenantPanelUrl($unitSlug);
            }
        }

        return rtrim($request->getSchemeAndHttpHost(), '/') . '/admin/mercado-pago';
    }

    private function buildTenantPanelUrl(string $unitSlug): string
    {
        $isProduction = app()->environment('production');
        $baseDomain = $isProduction
            ? (string) config('tenancy.domains.production', 'ebdsystems.com')
            : (string) config('tenancy.domains.development', 'ebdsystems.lvh.me');
        $scheme = $isProduction
            ? (string) config('tenancy.schemes.production', 'https')
            : (string) config('tenancy.schemes.development', 'http');
        $port = $isProduction
            ? config('tenancy.ports.production')
            : config('tenancy.ports.development');
        $portSuffix = ! empty($port) ? ":{$port}" : '';

        return "{$scheme}://{$unitSlug}.{$baseDomain}{$portSuffix}/admin/mercado-pago";
    }

    private function isAllowedPanelUrl(string $url): bool
    {
        if (! preg_match('/^https?:\/\//i', $url)) {
            return false;
        }

        $host = parse_url($url, PHP_URL_HOST);

        if (! is_string($host) || $host === '') {
            return false;
        }

        $allowedSuffixes = collect(config('tenancy.domains', []))
            ->flatten()
            ->map(static fn($domain) => strtolower(trim((string) $domain)))
            ->filter()
            ->values();

        return $allowedSuffixes->contains(fn(string $suffix): bool => $host === $suffix || str_ends_with($host, '.' . $suffix));
    }

    private function extractMercadoPagoUserIdFromTokenResponse(array $data): ?string
    {
        foreach (['user_id', 'collector_id'] as $key) {
            if (isset($data[$key]) && $data[$key] !== '') {
                return (string) $data[$key];
            }
        }

        return null;
    }

    private function sanitizeMercadoPagoResponseForLogs(mixed $response): mixed
    {
        if (! is_array($response)) {
            return $response;
        }

        $sanitized = $response;

        foreach (['access_token', 'refresh_token'] as $key) {
            if (array_key_exists($key, $sanitized)) {
                $sanitized[$key] = '[redacted]';
            }
        }

        return $sanitized;
    }

    /**
     * @return list<string>
     */
    private function readMercadoPagoLogLines(int $maxLines = 20): array
    {
        $files = glob(storage_path('logs/mercado-pago*.log')) ?: [];

        if ($files === []) {
            return ['Nenhum log do Mercado Pago encontrado.'];
        }

        usort($files, static fn(string $left, string $right): int => filemtime($right) <=> filemtime($left));

        $latestFile = $files[0] ?? null;

        if (! is_string($latestFile) || ! File::exists($latestFile)) {
            return ['Nenhum log do Mercado Pago encontrado.'];
        }

        $content = trim((string) File::get($latestFile));

        if ($content === '') {
            return ['O arquivo de log do Mercado Pago está vazio.'];
        }

        $lines = preg_split('/\r\n|\r|\n/', $content) ?: [];

        return array_values(array_slice($lines, -1 * max(1, $maxLines)));
    }
}
