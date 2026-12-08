@extends('layouts.app', ['wideMain' => true])

@section('content')
@php
    use App\Domain\OS\StatusOS;
@endphp

<div class="page-head">
    <div>
        <div class="eyebrow">Quadro da oficina</div>
        <h1>Quadro de ordens</h1>
        <p class="page-lead">Acompanhe cada ficha por estação, filtre por técnico ou urgência e avance etapas direto do cartão.</p>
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

<form method="GET" action="{{ route('os.index') }}" class="filtros-bar" aria-label="Filtrar ordens de serviço">
    <label for="q" class="sr-only">Buscar OS</label>
    <input id="q" name="q" type="search" class="input" value="{{ $filtros['q'] }}" placeholder="Buscar OS, cliente, aparelho ou IMEI...">

    <label for="status" class="sr-only">Etapa</label>
    <select id="status" name="status" class="select">
        <option value="">Todas as etapas</option>
        @foreach(StatusOS::todos() as $st)
            <option value="{{ $st }}" @selected($filtros['status'] === $st)>{{ StatusOS::numero($st) !== 'XX' ? StatusOS::numero($st).' · ' : '' }}{{ StatusOS::label($st) }}</option>
        @endforeach
    </select>

    <label for="tecnico" class="sr-only">Técnico</label>
    <select id="tecnico" name="tecnico" class="select">
        <option value="">Todos os técnicos</option>
        @foreach($tecnicos as $t)
            <option value="{{ $t->id }}" @selected((string) $filtros['tecnico'] === (string) $t->id)>{{ $t->name }}</option>
        @endforeach
    </select>

    <label for="prioridade" class="sr-only">Prioridade</label>
    <select id="prioridade" name="prioridade" class="select">
        <option value="">Todas as prioridades</option>
        <option value="urgente" @selected($filtros['prioridade'] === 'urgente')>Urgentes</option>
        <option value="atrasada" @selected($filtros['prioridade'] === 'atrasada')>Atrasadas</option>
        <option value="normal" @selected($filtros['prioridade'] === 'normal')>Normal</option>
    </select>

    @if($mostrarEncerradas)
        <input type="hidden" name="encerradas" value="1">
    @endif

    <button type="submit" class="btn btn-sec">Filtrar</button>
    @if($filtros['q'] || $filtros['status'] || $filtros['tecnico'] || $filtros['prioridade'])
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
                                    <form method="POST" action="{{ route('os.transicionar', $os) }}" style="display:flex;gap:6px;align-items:center">
                                        @csrf
                                        <label class="sr-only" for="mv-{{ $os->id }}">Mover {{ $os->numeroFormatado() }} para</label>
                                        <select id="mv-{{ $os->id }}" name="status" class="mover-select">
                                            @foreach($proximas as $destino)
                                                <option value="{{ $destino }}">{{ StatusOS::numero($destino) !== 'XX' ? StatusOS::numero($destino).' · ' : '' }}{{ StatusOS::label($destino) }}</option>
                                            @endforeach
                                        </select>
                                        <button type="submit" class="btn btn-sec btn-sm">Mover</button>
                                    </form>
                                @else
                                    <div class="mono muted" style="font-size:11px">Etapa final</div>
                                @endif
                            </article>
                        @empty
                            <div class="kanban-vazio">Nenhuma OS nesta estação</div>
                        @endforelse
                    </div>
                </section>
            @endforeach
        </div>
    </div>
</div>
@endsection
