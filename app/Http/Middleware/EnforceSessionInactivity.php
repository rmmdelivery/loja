<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnforceSessionInactivity
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! Auth::guard('web')->check()) {
            return $next($request);
        }

        $timeoutMinutes = max(1, (int) config('session.inactivity_timeout', config('session.lifetime', 10)));
        $timeoutSeconds = $timeoutMinutes * 60;
        $now = now()->getTimestamp();
        $lastActivity = (int) $request->session()->get('session_last_activity_at', 0);

        if ($lastActivity > 0 && ($now - $lastActivity) >= $timeoutSeconds) {
            $intended = $this->resolveIntendedTarget($request);
            $fromDashboard = $this->isDashboardRequest($request);

            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            if ($intended !== null) {
                $request->session()->put('url.intended', $intended);
            }

            if ($fromDashboard) {
                $request->session()->put('session_expired_skip_dashboard', true);
            }

            return redirect()->guest(route('login', absolute: false))
                ->with('status', 'Sua sessao expirou por inatividade. Faca login novamente para continuar.');
        }

        $request->session()->put('session_last_activity_at', $now);

        return $next($request);
    }

    private function resolveIntendedTarget(Request $request): ?string
    {
        if (! $request->isMethod('GET')) {
            return null;
        }

        if ($this->isDashboardRequest($request)) {
            return null;
        }

        $path = '/' . ltrim($request->path(), '/');

        if ($path === '/login' || $path === '/logout') {
            return null;
        }

        return $request->fullUrl();
    }

    private function isDashboardRequest(Request $request): bool
    {
        $path = '/' . ltrim($request->path(), '/');

        return $path === '/dashboard'
            || str_starts_with($path, '/dashboard/')
            || $path === '/adm'
            || $path === '/gerente';
    }
}
