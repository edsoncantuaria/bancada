@php
    $grupos = [
        __('Front desk') => [
            ['painel', 'board', __('Dashboard'), ['painel']],
            ['os.index', 'clipboard-task', __('Service orders'), ['os.*']],
            ['clientes.index', 'people', __('Customers'), ['clientes.*']],
        ],
        __('Workshop') => [
            ['pecas.index', 'box', __('Parts'), ['pecas.*']],
        ],
    ];
    if (auth()->user()->ehDono()) {
        $grupos[__('Management')] = [
            ['relatorios.index', 'data-bar-vertical', __('Reports'), ['relatorios.*']],
            ['equipe.index', 'person-add', __('Team'), ['equipe.*']],
        ];
    }
@endphp
@foreach($grupos as $grupo => $itens)
    <div class="nav-grupo">
        <p class="nav-titulo">{{ $grupo }}</p>
        @foreach($itens as [$rota, $icone, $rotulo, $ativas])
            <a href="{{ route($rota) }}" class="nav-item" @if(request()->routeIs(...$ativas)) aria-current="page" @endif>
                <x-icon :name="$icone" /><span>{{ $rotulo }}</span>
            </a>
        @endforeach
    </div>
@endforeach
