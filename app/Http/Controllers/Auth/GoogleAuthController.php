<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\GoogleAccount;
use App\Models\Unit;
use App\Models\User;
use App\Services\UserRegistrationService;
use App\Services\UserRegistrationWithOrganizationService;
use App\Support\Tenancy\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

class GoogleAuthController extends Controller
{
    public function __construct(
        private readonly UserRegistrationWithOrganizationService $registrationService,
        private readonly UserRegistrationService $userRegistrationService,
    ) {}

    public function redirect(Request $request): RedirectResponse
    {
        if (! $this->isGoogleOauthReady()) {
            return redirect()
                ->route('register')
                ->with('status', 'Login com Google indisponivel no momento. Continue com email e senha.');
        }

        // Preservar intent: 'login' bloqueia criação de conta; 'register' bloqueia login de conta existente
        $intent = (string) $request->query('intent', '');
        if (in_array($intent, ['login', 'register'], true)) {
            session(['google_oauth_intent' => $intent]);
        } else {
            session()->forget('google_oauth_intent');
        }

        // Preservar o contexto do tenant para restaurar após o callback
        $tenantContext = app()->bound(TenantContext::class) ? app(TenantContext::class) : null;
        if ($tenantContext && $tenantContext->organizationId() > 0) {
            session(['google_oauth_tenant' => [
                'organization_id' => $tenantContext->organizationId(),
                'unit_id'         => $tenantContext->unitId(),
            ]]);
        } else {
            session()->forget('google_oauth_tenant');
        }

        $socialite = $this->socialiteFacade();

        return $socialite::driver('google')
            ->redirect();
    }

    public function callback(Request $request): RedirectResponse
    {
        if (! $this->isGoogleOauthReady()) {
            return redirect()
                ->route('register')
                ->with('status', 'Login com Google indisponivel no momento. Continue com email e senha.');
        }

        try {
            $socialite = $this->socialiteFacade();
            $googleUser = $socialite::driver('google')->user();
        } catch (\Throwable) {
            return redirect()
                ->route('register')
                ->with('status', 'Nao foi possivel autenticar com Google. Tente novamente.');
        }

        $email = strtolower(trim((string) $googleUser->getEmail()));
        $name = trim((string) $googleUser->getName());
        $googleId = trim((string) $googleUser->getId());
        $avatar = (string) ($googleUser->getAvatar() ?? '');

        if ($email === '' || $googleId === '') {
            return redirect()
                ->route('register')
                ->with('status', 'Google nao retornou dados validos. Continue com cadastro manual.');
        }

        $intent = (string) session()->get('google_oauth_intent', '');

        $mappedAccount = GoogleAccount::query()->where('google_id', $googleId)->first();
        if ($mappedAccount !== null) {
            $user = $mappedAccount->user;
            if ($user !== null) {
                if ($intent === 'register') {
                    session()->forget(['google_oauth_intent', 'google_oauth_tenant']);

                    return redirect()
                        ->route('login')
                        ->with('status', 'Esta conta Google já está cadastrada. Faça login para continuar.');
                }

                Auth::login($user, true);
                $request->session()->regenerate();

                return redirect()->away($this->buildTenantAutoLoginUrl($user, '/gerente/filiais'));
            }
        }

        $user = User::query()->where('email', $email)->first();

        if ($user !== null && $intent === 'register') {
            // Email já cadastrado — redirecionar para login
            session()->forget(['google_oauth_intent', 'google_oauth_tenant']);

            return redirect()
                ->route('login')
                ->with('status', 'Este email já está cadastrado. Faça login para continuar.');
        }

        if ($user === null) {
            session()->forget('google_oauth_intent');

            if ($intent === 'login') {
                session()->forget('google_oauth_tenant');

                return redirect()
                    ->route('login')
                    ->with('status', 'Nenhuma conta encontrada para este Google. Cadastre-se primeiro.');
            }

            $tenantData = session()->pull('google_oauth_tenant');
            $orgId   = (int) ($tenantData['organization_id'] ?? 0);
            $unitId  = (int) ($tenantData['unit_id'] ?? 0);

            $isNewOrg = false;

            if ($orgId > 0 && $unitId > 0) {
                // Registrar como cliente dentro do tenant existente
                $user = $this->userRegistrationService->registerCustomer([
                    'name'            => $name !== '' ? $name : 'Usuario Google',
                    'email'           => $email,
                    'password'        => Str::random(40),
                    'organization_id' => $orgId,
                    'unit_id'         => $unitId,
                ]);
            } else {
                $isNewOrg = true;
                $generatedSlug = $this->generateUniqueSlug($name, $email);

                $user = $this->registrationService->register([
                    'name'              => $name !== '' ? $name : 'Usuario Google',
                    'email'             => $email,
                    'password'          => Str::random(40),
                    'cpf_cnpj'          => null,
                    'organization_name' => $name !== '' ? $name : 'Minha Loja',
                    'organization_slug' => $generatedSlug,
                ]);
            }
        } else {
            $isNewOrg = false;
            session()->forget('google_oauth_tenant');
            session()->forget('google_oauth_intent');
        }

        GoogleAccount::query()->updateOrCreate(
            ['user_id' => $user->id],
            [
                'google_id' => $googleId,
                'email' => $email,
                'name' => $name !== '' ? $name : null,
                'avatar' => $avatar !== '' ? $avatar : null,
            ]
        );

        $target = ($isNewOrg ?? false) ? '/gerente/onboarding-slug' : '/gerente/filiais';
        return redirect()->away($this->buildTenantAutoLoginUrl($user, $target));
    }

    private function buildTenantAutoLoginUrl(User $user, string $target): string
    {
        $unitSlug = (string) Unit::query()
            ->where('organization_id', $user->organization_id)
            ->whereKey($user->unit_id)
            ->value('slug');

        if ($unitSlug === '') {
            return route('gerente.filiais.index');
        }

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

        $signedPath = URL::temporarySignedRoute(
            'auth.tenant.auto-login',
            now()->addMinutes(5),
            [
                'user' => $user->id,
                'target' => $target,
            ],
            absolute: false
        );

        return "{$scheme}://{$unitSlug}.{$baseDomain}{$portSuffix}{$signedPath}";
    }

    private function generateUniqueSlug(string $name, string $email): string
    {
        $nameSlug = Str::slug($name);
        $emailSlug = Str::slug(Str::before($email, '@'));
        $baseSlug = trim((string) ($nameSlug !== '' ? $nameSlug : $emailSlug), '-');
        if ($baseSlug === '') {
            $baseSlug = 'minha-loja';
        }

        $candidate = $baseSlug;
        $suffix = 2;

        while ($this->slugIsTaken($candidate)) {
            $candidate = "{$baseSlug}-{$suffix}";
            $suffix++;
        }

        return $candidate;
    }

    private function slugIsTaken(string $slug): bool
    {
        return Unit::query()->where('slug', $slug)->exists();
    }

    private function isGoogleOauthReady(): bool
    {
        return class_exists($this->socialiteFacade())
            && filled(config('services.google.client_id'))
            && filled(config('services.google.client_secret'))
            && filled(config('services.google.redirect'));
    }

    /**
     * @return class-string
     */
    private function socialiteFacade(): string
    {
        return 'Laravel\\Socialite\\Facades\\Socialite';
    }
}
