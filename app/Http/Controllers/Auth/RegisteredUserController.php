<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterUserRequest;
use App\Models\Organization;
use App\Models\Unit;
use App\Services\UserRegistrationService;
use App\Services\UserRegistrationWithOrganizationService;
use App\Support\Tenancy\TenantContext;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    public function __construct(
        private readonly UserRegistrationWithOrganizationService $registrationService,
        private readonly UserRegistrationService $userRegistrationService,
    ) {}

    /**
     * Display the registration view.
     */
    public function create(): View
    {
        return view('auth.register');
    }

    public function checkOrganizationSlugAvailability(Request $request): JsonResponse
    {
        $organizationSlug = Str::lower(trim((string) $request->query('organization_slug', '')));

        $validator = Validator::make(
            ['organization_slug' => $organizationSlug],
            [
                'organization_slug' => [
                    'required',
                    'string',
                    'regex:/^[a-z0-9\-]+$/',
                    'max:50',
                    Rule::unique(Unit::class, 'slug'),
                ],
            ],
            [
                'organization_slug.required' => 'Informe um slug para verificar.',
                'organization_slug.regex' => 'Use apenas letras minúsculas, números e hífens.',
                'organization_slug.unique' => 'Este slug já está em uso.',
                'organization_slug.max' => 'O slug deve ter no máximo 50 caracteres.',
            ]
        );

        if ($validator->fails()) {
            return response()->json([
                'available' => false,
                'slug' => $organizationSlug,
                'message' => (string) $validator->errors()->first('organization_slug'),
            ]);
        }

        return response()->json([
            'available' => true,
            'slug' => $organizationSlug,
            'message' => 'Slug disponível.',
        ]);
    }

    /**
     * Handle an incoming registration request.
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    public function store(RegisterUserRequest $request): RedirectResponse
    {
        $request->session()->forget('url.intended');
        $request->session()->forget('google_prefill');

        $validated = $request->validated();

        // Detectar se estamos num subdomínio tenant
        $tenantContext = app()->bound(TenantContext::class) ? app(TenantContext::class) : null;
        $orgId  = $tenantContext?->organizationId() ?? 0;
        $unitId = $tenantContext?->unitId() ?? 0;

        if ($orgId > 0 && $unitId > 0) {
            // Registro dentro de um tenant existente → cliente da unidade
            $user = $this->userRegistrationService->registerCustomer([
                'name'            => $validated['name'],
                'email'           => $validated['email'],
                'password'        => $validated['password'],
                'organization_id' => $orgId,
                'unit_id'         => $unitId,
            ]);

            event(new Registered($user));
            Auth::login($user);
            $request->session()->regenerate();

            return redirect()->intended(route('vitrine', absolute: false));
        }

        $validated = $this->ensureOrganizationDefaults($validated);

        // Registrar usuário com sua própria organização
        $user = $this->registrationService->register($validated);

        event(new Registered($user));

        Auth::login($user);
        $request->session()->regenerate();

        // Redirecionar para o tenant no domínio correto por ambiente.
        $isProduction = app()->environment('production');
        $baseDomain = $isProduction
            ? (string) config('tenancy.domains.production', 'ebdsystem.com.br')
            : (string) config('tenancy.domains.development', 'ebdsystems.lvh.me');
        $scheme = $isProduction
            ? (string) config('tenancy.schemes.production', 'https')
            : (string) config('tenancy.schemes.development', 'http');

        if (! $isProduction) {
            $port = config('tenancy.ports.development');
            $portSuffix = ! empty($port) ? ":{$port}" : '';
            $tenantHost = "{$validated['organization_slug']}.{$baseDomain}";
            $tenantUrl = $this->buildTenantAutoLoginUrl(
                $scheme,
                $tenantHost,
                $portSuffix,
                $user->id,
                '/gerente/filiais?setup=1'
            );

            return redirect()->away($tenantUrl)
                ->with('success', 'Organização criada com sucesso!');
        }

        $port = config('tenancy.ports.production');
        $tenantHost = "{$validated['organization_slug']}.{$baseDomain}";

        $tenantUrl = "{$scheme}://{$tenantHost}";
        $portSuffix = ! empty($port) ? ":{$port}" : '';
        $tenantUrl = $this->buildTenantAutoLoginUrl(
            $scheme,
            $tenantHost,
            $portSuffix,
            $user->id,
            '/gerente/filiais?setup=1'
        );

        return redirect()->away($tenantUrl)
            ->with('success', 'Organização criada com sucesso!');
    }

    /**
     * @param array{name:string,email:string,password:string,cpf_cnpj?:string|null,organization_name?:string|null,organization_slug?:string|null} $validated
     * @return array{name:string,email:string,password:string,cpf_cnpj?:string|null,organization_name:string,organization_slug:string}
     */
    private function ensureOrganizationDefaults(array $validated): array
    {
        $organizationName = trim((string) ($validated['organization_name'] ?? ''));
        if ($organizationName === '') {
            $organizationName = trim((string) ($validated['name'] ?? ''));
            if ($organizationName === '') {
                $organizationName = 'Minha Loja';
            }
        }

        $organizationSlug = trim((string) ($validated['organization_slug'] ?? ''));
        if ($organizationSlug === '') {
            $base = Str::slug(Str::before((string) ($validated['email'] ?? ''), '@'));
            if ($base === '') {
                $base = Str::slug($organizationName);
            }
            if ($base === '') {
                $base = 'minha-loja';
            }

            $organizationSlug = $base;
            $suffix = 2;
            while (
                Unit::query()->where('slug', $organizationSlug)->exists()
            ) {
                $organizationSlug = "{$base}-{$suffix}";
                $suffix++;
            }
        }

        $validated['organization_name'] = $organizationName;
        $validated['organization_slug'] = $organizationSlug;

        return $validated;
    }

    private function buildTenantAutoLoginUrl(string $scheme, string $tenantHost, string $portSuffix, int $userId, string $target): string
    {
        $signedPath = URL::temporarySignedRoute(
            'auth.tenant.auto-login',
            now()->addMinutes(5),
            [
                'user' => $userId,
                'target' => $target,
            ],
            absolute: false
        );

        return "{$scheme}://{$tenantHost}{$portSuffix}{$signedPath}";
    }
}
