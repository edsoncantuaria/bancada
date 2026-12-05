@extends('layouts.app')
@section('content')
<div class="container-page">
    <div class="page-header">
        <div>
            <p class="eyebrow">Bancada</p>
            <h1 class="page-title">Painel</h1>
        </div>
        <a class="btn btn-primary" href="{{ route('os.create') }}">Nova OS</a>
    </div>

    <form method="GET" action="{{ route('painel') }}" class="ficha ficha-pad" style="margin-bottom: 20px;">
        <div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 12px; align-items:end;">
            <div class="field" style="margin:0;">
                <label for="q">Busca</label>
                <input id="q" name="q" type="search" value="{{ $filtros['q'] }}" placeholder="Cliente, aparelho, defeito">
            </div>
            <div class="field" style="margin:0;">
                <label for="prioridade">Prioridade</label>
                <select id="prioridade" name="prioridade">
                    <option value="">Todas</option>
                    <option value="normal" @selected($filtros['prioridade']==='normal')>Normal</option>
                    <option value="urgente" @selected($filtros['prioridade']==='urgente')>Urgente</option>
                </select>
            </div>
            <div class="field" style="margin:0;">
                <label for="tecnico">Técnico</label>
                <select id="tecnico" name="tecnico">
                    <option value="">Todos</option>
                    @foreach($tecnicos as $t)
                        <option value="{{ $t->id }}" @selected((string)$filtros['tecnico']===(string)$t->id)>{{ $t->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="cluster">
                <button type="submit" class="btn btn-secondary">Filtrar</button>
                @if($filtros['q'] || $filtros['prioridade'] || $filtros['tecnico'])
                    <a class="btn btn-ghost" href="{{ route('painel') }}">Limpar</a>
                @endif
            </div>
        </div>
    </form>

    <div class="board" aria-label="Quadro de ordens de serviço">
        @foreach($colunas as $coluna)
            @php $lista = $ordensPorStatus->get($coluna, collect()); @endphp
            <section class="board-col" aria-labelledby="col-{{ $coluna }}">
                <div class="board-col-header">
                    <span id="col-{{ $coluna }}">{{ \App\Domain\OS\StatusOS::label($coluna) }}</span>
                    <span class="mono">{{ $lista->count() }}</span>
                </div>
                @forelse($lista as $os)
                    <article class="ficha os-card faixa-status faixa-{{ $os->status }}">
                        <div style="display:flex; justify-content:space-between; gap:8px; align-items:flex-start;">
                            <a href="{{ route('os.show', $os) }}" class="os-card-num" style="text-decoration:none;">{{ $os->numeroFormatado() }}</a>
                            @if($os->prioridade === 'urgente')
                                <span class="stamp" style="color:#121B17; border-color:#E5B80B; background: rgba(229,184,11,0.18);">Urgente</span>
                            @endif
                        </div>
                        <p class="os-card-title">{{ $os->aparelho->descricaoCurta() ?: 'Aparelho' }}</p>
                        <p class="os-card-meta" style="margin:0 0 4px;">{{ $os->cliente->nome }}</p>
                        <p class="os-card-meta" style="margin:0;"><span class="valor">{{ $os->diasNaBancada() }}&nbsp;dia(s)</span> na bancada</p>
                        @if(!empty(\App\Domain\OS\StatusOS::transicoes()[$os->status]))
                            <hr class="picote" style="margin:10px 0;">
                            <form method="POST" action="{{ route('os.transicionar', $os) }}">
                                @csrf
                                <label for="mover-{{ $os->id }}" class="field-label" style="font-size:0.78rem; color: var(--ink-muted);">Mover para...</label>
                                <div style="display:flex; gap:6px;">
                                    <select id="mover-{{ $os->id }}" name="status" style="min-height:36px; padding:6px 8px; font-size:0.85rem;">
                                        @foreach(\App\Domain\OS\StatusOS::transicoes()[$os->status] as $destino)
                                            <option value="{{ $destino }}">{{ \App\Domain\OS\StatusOS::label($destino) }}</option>
                                        @endforeach
                                    </select>
                                    <button type="submit" class="btn btn-secondary btn-sm">Mover</button>
                                </div>
                            </form>
                        @endif
                    </article>
                @empty
                    <div class="ficha ficha-pad" style="border-style:dashed;">
                        <p class="muted" style="margin:0; font-size:0.9rem;">Nenhuma OS nesta etapa.</p>
                    </div>
                @endforelse
            </section>
        @endforeach
    </div>
</div>
@endsection
