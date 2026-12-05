@extends('layouts.app')
@section('content')
<div>
    <div>
        <h1>Painel</h1>
        <a href="{{ route('os.create') }}">Nova OS</a>
    </div>

    <form method="GET" action="{{ route('painel') }}">
        <label for="q">Busca</label>
        <input id="q" name="q" type="search" value="{{ $filtros['q'] }}">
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

    <div class="quadro" style="display:flex;gap:16px;overflow-x:auto;">
        @foreach($colunas as $coluna)
            @php $lista = $ordensPorStatus->get($coluna, collect()); @endphp
            <section style="min-width:260px;flex:1;">
                <h2>{{ \App\Domain\OS\StatusOS::label($coluna) }} <span>({{ $lista->count() }})</span></h2>
                @forelse($lista as $os)
                    <article style="border:1px solid #ccc;padding:8px;margin-bottom:8px;">
                        <p><a href="{{ route('os.show', $os) }}"><strong>{{ $os->numeroFormatado() }}</strong></a>
                            @if($os->prioridade === 'urgente') <span>Urgente</span> @endif
                        </p>
                        <p>{{ $os->aparelho->descricaoCurta() ?: 'Aparelho' }}</p>
                        <p>{{ $os->cliente->nome }}</p>
                        <p>{{ $os->diasNaBancada() }} dia(s) na bancada</p>
                        <form method="POST" action="{{ route('os.transicionar', $os) }}">
                            @csrf
                            <label for="mover-{{ $os->id }}">Mover para...</label>
                            <select id="mover-{{ $os->id }}" name="status">
                                @foreach(\App\Domain\OS\StatusOS::transicoes()[$os->status] ?? [] as $destino)
                                    <option value="{{ $destino }}">{{ \App\Domain\OS\StatusOS::label($destino) }}</option>
                                @endforeach
                            </select>
                            <button type="submit">Mover</button>
                        </form>
                    </article>
                @empty
                    <p>Nenhuma OS.</p>
                @endforelse
            </section>
        @endforeach
    </div>
</div>
@endsection
