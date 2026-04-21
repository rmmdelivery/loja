@props(['report'])

@php
    $palette = match ($report['status'] ?? 'success') {
        'error' => [
            'wrapper' => 'border-red-200 bg-red-50',
            'badge' => 'bg-red-100 text-red-700',
            'text' => 'text-red-900',
            'muted' => 'text-red-700',
        ],
        'warning' => [
            'wrapper' => 'border-amber-200 bg-amber-50',
            'badge' => 'bg-amber-100 text-amber-700',
            'text' => 'text-amber-900',
            'muted' => 'text-amber-700',
        ],
        default => [
            'wrapper' => 'border-emerald-200 bg-emerald-50',
            'badge' => 'bg-emerald-100 text-emerald-700',
            'text' => 'text-emerald-900',
            'muted' => 'text-emerald-700',
        ],
    };
@endphp

<div class="rounded-xl border p-5 shadow-sm {{ $palette['wrapper'] }}">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <p class="text-xs font-semibold uppercase tracking-wide {{ $palette['muted'] }}">Status da reconciliação</p>
            <h3 class="mt-1 text-lg font-semibold {{ $palette['text'] }}">{{ $report['title'] ?? 'Reconciliação executada.' }}</h3>
            @if (! empty($report['summary']))
                <p class="mt-2 text-sm {{ $palette['muted'] }}">{{ $report['summary'] }}</p>
            @endif
        </div>

        <span class="rounded-full px-3 py-1 text-xs font-semibold {{ $palette['badge'] }}">
            Exit code {{ $report['exit_code'] ?? 0 }}
        </span>
    </div>

    <div class="mt-4 grid gap-4 lg:grid-cols-2">
        <div class="rounded-lg border border-white/70 bg-white/70 p-4">
            <div class="text-sm font-semibold text-gray-900">Saída da execução</div>
            <div class="mt-3 max-h-64 overflow-y-auto rounded-lg bg-gray-950 px-4 py-3 font-mono text-xs leading-6 text-green-200">
                @foreach (($report['output_lines'] ?? []) as $line)
                    <div>{{ $line }}</div>
                @endforeach
            </div>
        </div>

        <div class="rounded-lg border border-white/70 bg-white/70 p-4">
            <div class="text-sm font-semibold text-gray-900">Últimas linhas do log Mercado Pago</div>
            <div class="mt-3 max-h-64 overflow-y-auto rounded-lg bg-slate-950 px-4 py-3 font-mono text-xs leading-6 text-slate-200">
                @foreach (($report['log_lines'] ?? []) as $line)
                    <div>{{ $line }}</div>
                @endforeach
            </div>
        </div>
    </div>
</div>
