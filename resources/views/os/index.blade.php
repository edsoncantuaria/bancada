@extends('layouts.app')
@section('content')
<div class="container-page">
    <div class="page-header">
        <div>
            <p class="eyebrow">Bancada</p>
            <h1 class="page-title">Ordens de serviço</h1>
        </div>
        <a class="btn btn-primary" href="{{ route('os.create') }}">Nova OS</a>
    </div>

    <form method="GET" action="{{ route('os.index') }}" class="ficha ficha-pad" style="margin-bottom:20px;">
        <div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap:12px; align-items:end;">
            <div class="field" style="margin:0;">
                <label for="q">Busca</label>
                <input id="q" name="q" type="search" value="{{ $filtros['q'] }}" placeholder="Cliente, aparelho, defeito">
            </div>
            <div class="field" style="margin:0;">
                <label for="status">Status</label>
                <select id="status" name="status">
                    <option value="">Todos</option>
                    @foreach(\App\Domain\OS\StatusOS::todos() as $s)
                        <option value="{{ $s }}" @selected($filtros['status']===$s)>{{ \App\Domain\OS\StatusOS::label($s) }}</option>
                    @endforeach
                </select>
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
                @if($filtros['q'] || $filtros['status'] || $filtros['prioridade'] || $filtros['tecnico'])
                    <a class="btn btn-ghost" href="{{ route('os.index') }}">Limpar</a>
                @endif
            </div>
        </div>
    </form>

    <div class="ficha ficha-pad">
        <div class="table-wrap">
            <table class="data">
                <thead>
                    <tr><th>OS</th><th>Cliente</th><th>Aparelho</th><th>Status</th><th>Prioridade</th><th class="valor">Dias</th></tr>
                </thead>
                <tbody>
                    @forelse($ordens as $os)
                        <tr>
                            <td><a class="mono" href="{{ route('os.show', $os) }}">{{ $os->numeroFormatado() }}</a></td>
                            <td>{{ $os->cliente->nome }}</td>
                            <td>{{ $os->aparelho->descricaoCurta() ?: '—' }}</td>
                            <td><span class="stamp stamp-{{ $os->status }}">{{ $os->statusLabel() }}</span></td>
                            <td>{{ $os->prioridade === 'urgente' ? 'Urgente' : 'Normal' }}</td>
                            <td class="valor">{{ $os->diasNaBancada() }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="muted">Nenhuma OS encontrada.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div style="margin-top:12px;">{{ $ordens->links() }}</div>
    </div>
</div>
@endsection
