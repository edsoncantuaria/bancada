@extends('layouts.app', ['wideMain' => true])

@section('content')
@php
    use App\Domain\OS\StatusOS;
@endphp

<div class="page-head">
    <div>
        <div class="eyebrow">Quadro da oficina</div>
        <h1>Quadro de ordens</h1>
        <p class="page-lead">Acompanhe cada ficha por estação e avance etapas direto do cartão.</p>
    </div>
    <div class="head-actions">
        <a href="{{ route('os.index', array_merge(request()->query(), ['encerradas' => $mostrarEncerradas ? null : 1])) }}" class="btn btn-sec btn-sm">
            {{ $mostrarEncerradas ? 'Ocultar recusadas/canceladas' : 'Mostrar recusadas/canceladas' }}
        </a>
        @can('create', \App\Models\OrdemServico::class)
            <a href="{{ route('os.create') }}" class="btn">+ Nova OS</a>
        @endcan
    </div>
</div>

@php
    $etapasOpcoes = ['' => 'Todas as etapas'];
    foreach (StatusOS::todos() as $st) {
        $etapasOpcoes[$st] = (StatusOS::numero($st) !== 'XX' ? StatusOS::numero($st).' · ' : '').StatusOS::label($st);
    }
    $chips = [];
    if ($filtros['q']) $chips[] = ['rotulo' => 'Busca: '.$filtros['q'], 'url' => request()->fullUrlWithQuery(['q' => null])];
    if ($filtros['status']) $chips[] = ['rotulo' => 'Etapa: '.StatusOS::label($filtros['status']), 'url' => request()->fullUrlWithQuery(['status' => null])];
    if ($filtros['tecnico']) {
        $tec = $tecnicos->firstWhere('id', (int) $filtros['tecnico']);
        $chips[] = ['rotulo' => 'Técnico: '.($tec?->name ?? $filtros['tecnico']), 'url' => request()->fullUrlWithQuery(['tecnico' => null])];
    }
    if ($filtros['prioridade']) $chips[] = ['rotulo' => 'Prioridade: '.(['urgente' => 'Urgentes', 'atrasada' => 'Atrasadas', 'normal' => 'Normal'][$filtros['prioridade']] ?? $filtros['prioridade']), 'url' => request()->fullUrlWithQuery(['prioridade' => null])];
@endphp
<form method="GET" action="{{ route('os.index') }}" class="filtros-bar" aria-label="Filtrar ordens de serviço">
    <label for="q" class="sr-only">Buscar OS</label>
    <input id="q" name="q" type="search" class="input" data-filtro-busca value="{{ $filtros['q'] }}" placeholder="Buscar OS, cliente, aparelho ou IMEI...">

    <div style="min-width:210px">
        <x-combobox name="status" label="Etapa" :options="$etapasOpcoes" :value="$filtros['status']" placeholder="Todas as etapas" :autosubmit="true" />
    </div>

    @if($mostrarEncerradas)
        <input type="hidden" name="encerradas" value="1">
    @endif

    @foreach($chips as $chip)
        <a href="{{ $chip['url'] }}" class="filtro-chip">{{ $chip['rotulo'] }} <span class="chip-x" aria-hidden="true">&times;</span><span class="sr-only">Remover filtro</span></a>
    @endforeach
    @if(!empty($chips))
        <a href="{{ route('os.index') }}" class="btn btn-ghost btn-sm">Limpar</a>
    @endif
    <span class="mono muted" style="font-size:12px;margin-left:auto">{{ $ordens->count() }} OS exibida(s)</span>
</form>

<div class="kanban-wrap">
    <div class="kanban-scroll">
        <div class="kanban-board" aria-label="Quadro por etapa">
            @foreach($colunas as $coluna)
                @php
                    $lista = $ordensPorStatus->get($coluna, collect());
                    $colCls = $coluna === StatusOS::EM_CONSERTO ? 'col-ativa' : ($coluna === StatusOS::PRONTO ? 'col-pronto' : '');
                @endphp
                <section class="kanban-col {{ $colCls }}" aria-labelledby="col-{{ $coluna }}">
                    <header class="kanban-col-head">
                        <h2 id="col-{{ $coluna }}" class="kanban-col-title">
                            <span class="kanban-col-num">{{ StatusOS::numero($coluna) }}</span>
                            {{ StatusOS::labelCurta($coluna) }}
                        </h2>
                        <span class="kanban-count">{{ $lista->count() }}</span>
                    </header>

                    <div class="kanban-cards">
                        @forelse($lista as $os)
                            @php
                                $orc = $os->ultimaVersaoOrcamento();
                                $proximas = StatusOS::transicoes()[$os->status] ?? [];
                            @endphp
                            <article class="k-card" data-stage="{{ $os->status }}">
                                <div class="ficha-topo">
                                    <a href="{{ route('os.show', $os) }}" class="os-codigo">{{ $os->numeroFormatado() }}</a>
                                    <span class="os-tempo {{ $os->estaAtrasada() ? 'atrasada' : '' }}">{{ $os->diasNaBancada() }}d</span>
                                </div>

                                <div class="k-card-title">
                                    <a href="{{ route('os.show', $os) }}">{{ $os->aparelho->descricaoCurta() ?: 'Aparelho' }}</a>
                                </div>
                                <div class="k-card-sub">{{ $os->cliente->nome }} · {{ \Illuminate\Support\Str::limit($os->defeito_relatado, 54) }}</div>

                                @if($os->prioridade === 'urgente' || $os->estaAtrasada())
                                    <div style="display:flex;gap:6px;flex-wrap:wrap">
                                        @if($os->prioridade === 'urgente')
                                            <span class="flag-urgente">URGENTE</span>
                                        @endif
                                        @if($os->estaAtrasada())
                                            <span class="selo st-atrasado">ATRASADO</span>
                                        @endif
                                    </div>
                                @endif

                                <div class="k-card-meta">
                                    <span>{{ $os->tecnico->name ?? 'Sem técnico' }}</span>
                                    <span>{{ $orc ? 'R$ '.number_format($orc->total_centavos / 100, 2, ',', '.') : 'Sem orç.' }}</span>
                                </div>

                                @if(!empty($proximas))
                                    @php $avancar = $proximas[0]; $demais = array_slice($proximas, 1); @endphp
                                    <div style="display:flex;gap:6px;align-items:center" x-data="{ menu: false }">
                                        <form method="POST" action="{{ route('os.transicionar', $os) }}" style="flex:1">
                                            @csrf
                                            <input type="hidden" name="status" value="{{ $avancar }}">
                                            <button type="submit" class="btn btn-sec btn-sm" style="width:100%" title="Mover para {{ StatusOS::label($avancar) }}">Avançar</button>
                                        </form>
                                        @if(!empty($demais))
                                            <div style="position:relative">
                                                <button type="button" class="btn btn-ghost btn-sm" @click="menu = !menu" :aria-expanded="menu" aria-label="Outros destinos">&hellip;</button>
                                                <div x-show="menu" x-cloak @click.away="menu = false" class="k-menu" style="min-width:200px">
                                                    @foreach($demais as $destino)
                                                        <form method="POST" action="{{ route('os.transicionar', $os) }}">
                                                            @csrf
                                                            <input type="hidden" name="status" value="{{ $destino }}">
                                                            <button type="submit">{{ StatusOS::numero($destino) !== 'XX' ? StatusOS::numero($destino).' · ' : '' }}{{ StatusOS::label($destino) }}</button>
                                                        </form>
                                                    @endforeach
                                                </div>
                                            </div>
                                        @endif
                                    </div>
                                @else
                                    <div class="mono muted" style="font-size:11px">Etapa final</div>
                                @endif
                            </article>
                        @empty
                            <div class="kanban-vazio">
                                <p style="margin:0 0 10px">Nenhuma OS nesta estação</p>
                                @can('create', \App\Models\OrdemServico::class)
                                    <a href="{{ route('os.create') }}" class="btn btn-sec btn-sm">Nova OS</a>
                                @endcan
                            </div>
                        @endforelse
                    </div>
                </section>
            @endforeach
        </div>
    </div>
</div>
@endsection
