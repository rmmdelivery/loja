@props([
    'report' => null,
    'title' => 'Relatório do envio',
    'description' => 'Este card mostra o retorno do cadastro para descobrir por que o produto não grava no banco.',
    'emptyMessage' => 'Nenhum envio foi registrado ainda nesta tela.',
    'detailsLabel' => 'Detalhes completos',
    'idPrefix' => 'submission-report',
])

<div {{ $attributes->merge(['class' => 'overflow-hidden rounded-lg bg-slate-900 text-slate-100 shadow-sm sm:rounded-lg']) }}>
    <div class="border-b border-slate-700 px-4 py-3 sm:px-5">
        <h3 class="text-base font-semibold">{{ $title }}</h3>
        <p class="mt-1 text-sm text-slate-300">{{ $description }}</p>
    </div>

    <div class="px-4 py-4 sm:px-5">
        <div id="{{ $idPrefix }}-empty" class="text-sm text-slate-300 @if(!empty($report)) hidden @endif">
            {{ $emptyMessage }}
        </div>

        <div id="{{ $idPrefix }}-render" data-server-report='@json($report)' class="@if(empty($report)) hidden @endif space-y-3">
            <div id="{{ $idPrefix }}-summary" class="grid grid-cols-1 gap-4 lg:grid-cols-3"></div>

            <div>
                <p class="mb-2 text-sm font-medium text-slate-300">{{ $detailsLabel }}</p>
                <pre id="{{ $idPrefix }}-json" class="overflow-x-auto rounded bg-slate-950 p-3 text-xs text-slate-100">@if(!empty($report)){{ json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}@endif</pre>
            </div>
        </div>
    </div>
</div>