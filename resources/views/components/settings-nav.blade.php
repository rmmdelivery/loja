@php
    $tabs = [];

    if (Route::has('adm.entrega.index')) {
        $tabs[] = [
            'label'  => 'Endereço / Entrega',
            'href'   => route('adm.entrega.index'),
            'active' => request()->routeIs('adm.entrega.*'),
        ];
    }

    if (Route::has('gerente.pedidos.print-settings')) {
        $tabs[] = [
            'label'  => 'Impressão',
            'href'   => route('gerente.pedidos.print-settings'),
            'active' => request()->routeIs('gerente.pedidos.print-settings*'),
        ];
    }
@endphp

@if (count($tabs) > 1)
    <nav class="flex gap-1 border-b border-slate-200 bg-white px-3" aria-label="Configurações">
        @foreach ($tabs as $tab)
            <a href="{{ $tab['href'] }}"
               @class([
                   'inline-flex h-9 items-center border-b-2 px-2 text-xs font-medium transition-colors',
                   'border-orange-500 text-orange-600'       => $tab['active'],
                   'border-transparent text-slate-500 hover:text-slate-700 hover:border-slate-300' => !$tab['active'],
               ])>
                {{ $tab['label'] }}
            </a>
        @endforeach
    </nav>
@endif
