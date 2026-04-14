<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterUserRequest;
use App\Services\UserRegistrationWithOrganizationService;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    public function __construct(private readonly UserRegistrationWithOrganizationService $registrationService)
    {
    }

    /**
     * Display the registration view.
     */
    public function create(): View
    {
        return view('auth.register');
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
            : (string) config('tenancy.domains.development', 'edbsystem.lvh.me');
        $scheme = $isProduction
            ? (string) config('tenancy.schemes.production', 'https')
            : (string) config('tenancy.schemes.development', 'http');

        if (! $isProduction) {
            $port = config('tenancy.ports.development');
            $portSuffix = ! empty($port) ? ":{$port}" : '';
            $tenantHost = "{$validated['organization_slug']}_matriz.{$baseDomain}";
            $tenantUrl = "{$scheme}://{$tenantHost}{$portSuffix}/login";

            return redirect()->away($tenantUrl)
                ->with('success', 'Organização criada com sucesso!');
        }

        $port = config('tenancy.ports.production');
        $tenantHost = "{$validated['organization_slug']}_matriz.{$baseDomain}";

        $tenantUrl = "{$scheme}://{$tenantHost}";
        if (! empty($port)) {
            $tenantUrl .= ":{$port}";
        }
        $tenantUrl .= '/login';

        return redirect()->away($tenantUrl)
            ->with('success', 'Organização criada com sucesso!');
    }
}
