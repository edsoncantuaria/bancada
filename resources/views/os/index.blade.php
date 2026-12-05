@extends('layouts.app')
@section('content')
<div>
    <h1>Ordens de serviço</h1>
    <a href="{{ route('os.create') }}">Nova OS</a>

    <form method="GET" action="{{ route('os.index') }}">
        <label for="q">Busca</label>
        <input id="q" name="q" type="search" value="{{ $filtros['q'] }}">
        <label for="status">Status</label>
        <select id="status" name="status">
            <option value="">Todos</option>
            @foreach(\App\Domain\OS\StatusOS::todos() as $s)
                <option value="{{ $s }}" @selected($filtros['status']===$s)>{{ \App\Domain\OS\StatusOS::label($s) }}</option>
            @endforeach
        </select>
        <label for="prioridade">Prioridade</label>
        <select id="prioridade" name="prioridade">
            <option value="">Todas</option>
            <option value="normal" @selected($filtros['prioridade']==='normal')>Normal</option>
            <option value="urgente" @selected($filtros['prioridade']==='urgente')>Urgente</option>
        </select>
        <label for="tecnico">Técnico</label>
        <select id="tecnico" name="tecnico">
            <option value="">Todos</option>
            @foreach($tecnicos as $t)
                <option value="{{ $t->id }}" @selected((string)$filtros['tecnico']===(string)$t->id)>{{ $t->name }}</option>
            @endforeach
        </select>
        <button type="submit">Filtrar</button>
    </form>

    <div class="table-wrap"><table class="data">
        <thead>
            <tr><th>OS</th><th>Cliente</th><th>Aparelho</th><th>Status</th><th>Prioridade</th><th>Dias</th></tr>
        </thead>
        <tbody>
            @forelse($ordens as $os)
                <tr>
                    <td><a href="{{ route('os.show', $os) }}">{{ $os->numeroFormatado() }}</a></td>
                    <td>{{ $os->cliente->nome }}</td>
                    <td>{{ $os->aparelho->descricaoCurta() ?: '—' }}</td>
                    <td>{{ $os->statusLabel() }}</td>
                    <td>{{ $os->prioridade === 'urgente' ? 'Urgente' : 'Normal' }}</td>
                    <td>{{ $os->diasNaBancada() }}</td>
                </tr>
            @empty
                <tr><td colspan="6">Nenhuma OS encontrada.</td></tr>
            @endforelse
        </tbody>
    </table>
    </div>

    {{ $ordens->links() }}
</div>
@endsection
