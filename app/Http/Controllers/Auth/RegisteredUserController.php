<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterUserRequest;
use App\Models\Organization;
use App\Models\Unit;
use App\Services\UserRegistrationWithOrganizationService;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    public function __construct(private readonly UserRegistrationWithOrganizationService $registrationService) {}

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
                    Rule::unique(Organization::class, 'slug'),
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

        $validated = $request->validated();

        // Registrar usuário com sua própria organização
        $user = $this->registrationService->register($validated);

        event(new Registered($user));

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
            $tenantUrl = "{$scheme}://{$tenantHost}{$portSuffix}/login";

            return redirect()->away($tenantUrl)
                ->with('success', 'Organização criada com sucesso!');
        }

        $port = config('tenancy.ports.production');
        $tenantHost = "{$validated['organization_slug']}.{$baseDomain}";

        $tenantUrl = "{$scheme}://{$tenantHost}";
        if (! empty($port)) {
            $tenantUrl .= ":{$port}";
        }
        $tenantUrl .= '/login';

        return redirect()->away($tenantUrl)
            ->with('success', 'Organização criada com sucesso!');
    }
}
