<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Conta inativada</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="min-h-screen bg-slate-950 text-slate-100">
    <main class="mx-auto flex min-h-screen w-full max-w-4xl items-center px-3 py-6 sm:px-4 sm:py-10">
        <section class="w-full rounded-3xl border border-slate-800 bg-slate-900/90 p-5 shadow-2xl sm:p-10">
            <p class="text-sm font-semibold uppercase tracking-wider text-red-400">Conta inativada</p>
            <h1 class="mt-3 text-2xl font-black leading-tight sm:text-4xl">
                Esta loja foi inativada
            </h1>

            <p class="mt-4 text-sm text-slate-300 sm:text-base">
                O dominio <span class="font-semibold text-slate-100">{{ $unit->slug }}</span> esta com a conta inativa.
                O acesso a vitrine e as demais paginas desta loja foi bloqueado ate a recuperacao da conta.
            </p>

            <div class="mt-6 grid gap-4 sm:mt-8 sm:grid-cols-2">
                <article class="rounded-2xl border border-amber-400/40 bg-amber-500/10 p-4">
                    <p class="text-xs font-semibold uppercase tracking-wide text-amber-300">Perda do dominio (30 dias)</p>
                    <p class="mt-2 text-xl font-black text-amber-100 sm:text-2xl" id="countdown-domain">{{ $daysUntilDomainRelease }} dia(s)</p>
                    <p class="mt-2 text-sm text-amber-100/90">
                        @if($domainAlreadyReleased)
                            O dominio ja pode ter sido reutilizado por outra conta.
                        @else
                            Restam {{ $daysUntilDomainRelease }} dia(s) para liberar o dominio.
                        @endif
                    </p>
                </article>

                <article class="rounded-2xl border border-red-400/40 bg-red-500/10 p-4">
                    <p class="text-xs font-semibold uppercase tracking-wide text-red-300">Exclusao total (90 dias)</p>
                    <p class="mt-2 text-xl font-black text-red-100 sm:text-2xl" id="countdown-purge">{{ $daysUntilPurge }} dia(s)</p>
                    <p class="mt-2 text-sm text-red-100/90">
                        Restam {{ $daysUntilPurge }} dia(s) para a exclusao definitiva dos dados.
                    </p>
                </article>
            </div>

            <div class="mt-8 rounded-2xl border border-slate-700 bg-slate-800/70 p-4">
                <p class="text-sm text-slate-200">
                    Para recuperar a conta, use e-mail ou CPF na recuperacao de senha.
                    Se o dominio ja tiver sido reutilizado apos 30 dias, sera necessario escolher um novo dominio no processo de recuperacao.
                </p>
            </div>

            <div class="mt-8 flex flex-wrap gap-3">
                <a
                    href="{{ $baseRecoveryUrl }}"
                    class="inline-flex w-full items-center justify-center rounded-xl bg-red-600 px-5 py-3 text-sm font-bold text-white hover:bg-red-500 sm:w-auto"
                >
                    Recuperar conta
                </a>
                <a
                    href="{{ url('/') }}"
                    class="inline-flex w-full items-center justify-center rounded-xl border border-slate-600 px-5 py-3 text-sm font-semibold text-slate-200 hover:border-slate-400 sm:w-auto"
                >
                    Ir para pagina inicial
                </a>
            </div>

            <p class="mt-6 text-xs text-slate-400">
                Inativada em {{ $deactivatedAt->format('d/m/Y H:i') }}.
                Dominio previsto para liberacao em {{ $domainReleaseAt->format('d/m/Y H:i') }}.
                Exclusao prevista para {{ $purgeAt->format('d/m/Y H:i') }}.
            </p>
        </section>
    </main>

    <script>
        (() => {
            const domainTarget = new Date(@json($domainReleaseAt->toIso8601String()));
            const purgeTarget = new Date(@json($purgeAt->toIso8601String()));

            const domainEl = document.getElementById('countdown-domain');
            const purgeEl = document.getElementById('countdown-purge');

            if (!domainEl || !purgeEl) return;

            const formatCountdown = (targetDate) => {
                const now = new Date();
                const diff = targetDate.getTime() - now.getTime();

                if (diff <= 0) {
                    return '0d 0h 0m';
                }

                const totalMinutes = Math.floor(diff / 60000);
                const days = Math.floor(totalMinutes / (60 * 24));
                const hours = Math.floor((totalMinutes % (60 * 24)) / 60);
                const minutes = totalMinutes % 60;

                return `${days}d ${hours}h ${minutes}m`;
            };

            const update = () => {
                domainEl.textContent = formatCountdown(domainTarget);
                purgeEl.textContent = formatCountdown(purgeTarget);
            };

            update();
            setInterval(update, 60000);
        })();
    </script>
</body>
</html>
