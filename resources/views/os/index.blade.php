@extends('layouts.app', ['wideMain' => true, 'title' => __('Service orders')])

@section('content')
@php
    use App\Domain\OS\StatusOS;
    use App\Domain\Pagamento\Moeda;

    $etapasOpcoes = ['' => __('All stages')];
    foreach (StatusOS::todos() as $st) { $etapasOpcoes[$st] = __(StatusOS::label($st)); }
    $prioridades = ['' => __('All priorities'), 'urgente' => __('Urgent'), 'atrasada' => __('Late'), 'normal' => __('Normal')];
    $filtrado = $filtros['q'] || $filtros['status'] || $filtros['tecnico'] || $filtros['prioridade'];
    $podeAbrir = auth()->user()->can('create', \App\Models\OrdemServico::class);
    $movida = session('movida');
@endphp

<div class="page-head">
    <h1>{{ __('Service orders') }}</h1>
    <div class="head-actions">
        <div class="seg" role="group" aria-label="{{ __('View') }}">
            <a href="{{ request()->fullUrlWithQuery(['view' => null]) }}" @if($visao === 'board') aria-current="true" @endif>{{ __('Board') }}</a>
            <a href="{{ request()->fullUrlWithQuery(['view' => 'list']) }}" @if($visao === 'list') aria-current="true" @endif>{{ __('List') }}</a>
        </div>
    </div>
</div>

<form method="GET" action="{{ route('os.index') }}" class="filtros-bar" aria-label="{{ __('Filter service orders') }}">
    <label for="q" class="sr-only">{{ __('Filter by order, customer, device or IMEI') }}</label>
    <input id="q" name="q" type="search" class="input" data-filtro-busca value="{{ $filtros['q'] }}" placeholder="{{ __('Order, customer, device or IMEI') }}">
    <x-combobox name="status" :label="__('Stage')" :options="$etapasOpcoes" :value="$filtros['status']" :autosubmit="true" />
    <x-combobox name="prioridade" id="filtro-prioridade" :label="__('Priority')" :options="$prioridades" :value="$filtros['prioridade']" :autosubmit="true" />
    @if($mostrarEncerradas)<input type="hidden" name="encerradas" value="1">@endif
    @if($visao === 'list')<input type="hidden" name="view" value="list">@endif
    @if($filtros['tecnico'])<input type="hidden" name="tecnico" value="{{ $filtros['tecnico'] }}">@endif
    @if($filtrado)<a href="{{ route('os.index', array_filter(['view' => $visao === 'list' ? 'list' : null])) }}" class="btn btn-sec btn-sm">{{ __('Clear filters') }}</a>@endif
    <a href="{{ request()->fullUrlWithQuery(['encerradas' => $mostrarEncerradas ? null : 1]) }}" class="filtros-link">{{ $mostrarEncerradas ? __('Hide declined and cancelled') : __('Show declined and cancelled') }}</a>
    <span class="mono muted filtros-total">{{ __(':count order(s)', ['count' => $ordens->count()]) }}</span>
</form>

@if($ordens->isEmpty())
    <div class="vazio">
        <p>{{ $filtrado ? __('No order matches these filters.') : __('No service orders yet.') }}</p>
        @if($filtrado)
            <a href="{{ route('os.index') }}" class="btn btn-sec">{{ __('Clear filters') }}</a>
        @elseif($podeAbrir)
            <a href="{{ route('os.create') }}" class="btn btn-sec">{{ __('New service order') }}</a>
        @endif
    </div>
@elseif($visao === 'list')
    <div class="table-wrap">
        <table class="tbl">
            <thead>
                <tr><th>{{ __('Order') }}</th><th>{{ __('Device / Customer') }}</th><th>{{ __('Stage') }}</th><th>{{ __('Technician') }}</th><th>{{ __('Due date') }}</th><th class="num">{{ __('Quote') }}</th></tr>
            </thead>
            <tbody>
                @foreach($ordens as $os)
                    @php $orc = $os->ultimaVersaoOrcamento(); @endphp
                    <tr>
                        <td class="mono"><a href="{{ route('os.show', $os) }}"><strong>{{ $os->numeroFormatado() }}</strong></a></td>
                        <td><strong>{{ $os->aparelho->descricaoCurta() ?: __('Device') }}</strong><span class="muted bloco">{{ $os->cliente->nome }}</span></td>
                        <td>
                            <span class="selo st-{{ $os->status }}">{{ __(StatusOS::labelCurta($os->status)) }}</span>
                            @if($os->prioridade === 'urgente')<span class="selo st-urgente">{{ __('Urgent') }}</span>@endif
                            @if($os->estaAtrasada())<span class="selo st-atrasado">{{ __('Late') }}</span>@endif
                        </td>
                        <td>{{ $os->tecnico->name ?? __('No technician') }}</td>
                        <td class="mono">{{ $os->prazo_estimado?->format('d/m/Y') ?? '—' }}</td>
                        <td class="num mono">{{ $orc ? Moeda::formatar($orc->total_centavos) : '—' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@else
    @php $primeiraCheia = collect($colunas)->first(fn ($c) => $ordensPorStatus->has($c)) ?? $colunas[0]; @endphp
    <div data-etapa-quadro>
        <div class="campo etapa-seletor">
            <span class="rotulo">{{ __('Stage shown') }}</span>
            @php
                $colunasOpcoes = [];
                foreach ($colunas as $c) { $colunasOpcoes[$c] = __(StatusOS::labelCurta($c)).' ('.$ordensPorStatus->get($c, collect())->count().')'; }
            @endphp
            <x-combobox name="" id="etapa-visivel" :label="__('Stage shown')" :options="$colunasOpcoes" :value="$primeiraCheia" input-attrs="data-etapa-select" />
        </div>
        <div class="kanban-scroll" tabindex="0" role="region" aria-label="{{ __('Board by stage') }}">
            <div class="kanban-board">
                @foreach($colunas as $coluna)
                    @php $lista = $ordensPorStatus->get($coluna, collect()); @endphp
                    <section class="kanban-col {{ $coluna === $primeiraCheia ? 'is-active' : '' }}" data-coluna="{{ $coluna }}" aria-labelledby="col-{{ $coluna }}">
                        <header class="kanban-col-head">
                            <h2 id="col-{{ $coluna }}">{{ __(StatusOS::labelCurta($coluna)) }}</h2>
                            <span class="mono muted">{{ $lista->count() }}</span>
                        </header>
                        @forelse($lista as $os)
                            @php
                                $orc = $os->ultimaVersaoOrcamento();
                                $proximas = StatusOS::transicoes()[$os->status] ?? [];
                                $avancar = $proximas[0] ?? null;
                            @endphp
                            <article class="k-card {{ (int) $movida === $os->id ? 'movida' : '' }}">
                                <div class="k-card-topo">
                                    <a href="{{ route('os.show', $os) }}" class="os-codigo">{{ $os->numeroFormatado() }}</a>
                                    <span class="mono muted">{{ __(':count d', ['count' => $os->diasNaBancada()]) }}</span>
                                </div>
                                <p class="k-card-title">{{ $os->aparelho->descricaoCurta() ?: __('Device') }}</p>
                                <p class="muted">{{ $os->cliente->nome }} · {{ \Illuminate\Support\Str::limit($os->defeito_relatado, 54) }}</p>
                                @if($os->prioridade === 'urgente' || $os->estaAtrasada())
                                    <p>
                                        @if($os->prioridade === 'urgente')<span class="selo st-urgente">{{ __('Urgent') }}</span>@endif
                                        @if($os->estaAtrasada())<span class="selo st-atrasado">{{ __('Late') }}</span>@endif
                                    </p>
                                @endif
                                <p class="k-card-meta"><span>{{ $os->tecnico->name ?? __('No technician') }}</span><span class="mono">{{ $orc ? Moeda::formatar($orc->total_centavos) : __('No quote') }}</span></p>
                                @if($avancar && $avancar !== StatusOS::ENTREGUE && auth()->user()->can('transicionar', $os))
                                    <form method="POST" action="{{ route('os.transicionar', $os) }}">
                                        @csrf
                                        <input type="hidden" name="status" value="{{ $avancar }}">
                                        <input type="hidden" name="origem" value="quadro">
                                        <button type="submit" class="btn btn-sec btn-sm">{{ __('Move to :stage', ['stage' => __(StatusOS::labelCurta($avancar))]) }}</button>
                                    </form>
                                @endif
                            </article>
                        @empty
                            <p class="kanban-vazio">{{ __('No orders at this stage.') }}</p>
                        @endforelse
                    </section>
                @endforeach
            </div>
        </div>
    </div>
@endif
@endsection
