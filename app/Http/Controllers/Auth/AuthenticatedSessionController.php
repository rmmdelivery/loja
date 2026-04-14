<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    /**
     * Exibe o formulário de login.
     */
    public function create(): View
    {
        return view('auth.login');
    }

    /**
     * Processa o login.
     */
    public function store(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();
        $request->session()->regenerate();

        $user = $request->user();

        // Proteção multi-tenant: nunca reaproveitar uma URL "pretendida"
        // de outro host/subdomínio salvo em sessão antiga do navegador.
        if ($user && ($user->hasRole('gerente') || $user->hasRole('adm') || $user->hasRole('desenvolvedor'))) {
            return redirect($this->resolveSafeIntendedUrl($request, route('dashboard', absolute: false)));
        }

        return redirect($this->resolveSafeIntendedUrl($request, '/'));
    }

    /**
     * Faz logout.
     */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }

    private function resolveSafeIntendedUrl(Request $request, string $default): string
    {
        $intended = (string) $request->session()->pull('url.intended', '');

        if ($intended === '') {
            return $default;
        }

        $intendedHost = parse_url($intended, PHP_URL_HOST);

        if (! is_string($intendedHost) || trim($intendedHost) === '') {
            return str_starts_with($intended, '/') ? $intended : $default;
        }

        $currentHost = strtolower((string) $request->getHost());
        $normalizedIntendedHost = strtolower(trim($intendedHost));

        if ($normalizedIntendedHost === $currentHost) {
            return $intended;
        }

        return $default;
    }
}
