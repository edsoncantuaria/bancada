@extends('layouts.app', ['title' => __('Dashboard')])

@section('content')
@php
    use App\Domain\OS\StatusOS;
    use App\Domain\Pagamento\Moeda;
    $user = auth()->user();
    $excecoes = [];
    if ($atrasadas->isNotEmpty()) $excecoes[] = ['falha', __(':count late', ['count' => $atrasadas->count()]), route('os.index', ['prioridade' => 'atrasada'])];
    if ($urgentes->isNotEmpty()) $excecoes[] = ['aguardando', __(':count urgent', ['count' => $urgentes->count()]), route('os.index', ['prioridade' => 'urgente'])];
    if ($prontas->isNotEmpty()) $excecoes[] = ['ok', __(':count ready for handover', ['count' => $prontas->count()]), route('os.index', ['status' => StatusOS::PRONTO])];
    if ($pecasAlerta->isNotEmpty()) $excecoes[] = ['aguardando', __(':count part(s) below minimum', ['count' => $pecasAlerta->count()]), route('pecas.index', ['filtro' => 'alerta'])];
@endphp

<div class="page-head">
    <h1>{{ __('Dashboard') }}</h1>
    <div class="head-actions">
        <a href="{{ route('os.index') }}" class="btn btn-sec">{{ __('Open board') }}</a>
    </div>
</div>

<section class="excecoes" aria-label="{{ __('Needs attention') }}">
    @forelse($excecoes as [$tom, $rotulo, $url])
        <a class="excecao tom-{{ $tom }}" href="{{ $url }}">{{ $rotulo }} <x-icon name="arrow-right" /></a>
    @empty
        <p class="muted">{{ __('Nothing urgent, late or below minimum right now.') }}</p>
    @endforelse
</section>

@if($totalOrdens === 0)
    <div class="vazio">
        <p>{{ __('No service orders yet.') }}</p>
        @can('create', \App\Models\OrdemServico::class)
            <a href="{{ route('os.create') }}" class="btn btn-sec">{{ __('New service order') }}</a>
        @endcan
    </div>
@else
    <section class="painel" aria-labelledby="sec-atencao">
        <div class="painel-topo">
            <h2 id="sec-atencao">{{ __('Priority orders') }}</h2>
            <a href="{{ route('os.index') }}">{{ __('See all') }}</a>
        </div>
        @if($atencaoImediata->isNotEmpty())
            <div class="table-wrap">
                <table class="tbl tbl-cartoes">
                    <thead><tr><th>{{ __('Order') }}</th><th>{{ __('Device / Customer') }}</th><th>{{ __('State') }}</th><th>{{ __('Due date') }}</th><th class="num">{{ __('Quote') }}</th></tr></thead>
                    <tbody>
                        @foreach($atencaoImediata as $os)
                            @php $orc = $os->ultimaVersaoOrcamento(); @endphp
                            <tr>
                                <td class="c-ordem mono"><a href="{{ route('os.show', $os) }}"><strong>{{ $os->numeroFormatado() }}</strong></a></td>
                                <td class="c-aparelho"><strong>{{ $os->aparelho->descricaoCurta() ?: __('Device') }}</strong><span class="muted bloco">{{ $os->cliente->nome }}</span></td>
                                <td class="c-estado">
                                    <span class="selo st-{{ $os->status }}">{{ __(StatusOS::labelCurta($os->status)) }}</span>
                                    @if($os->prioridade === 'urgente')<span class="selo st-urgente">{{ __('Urgent') }}</span>@endif
                                    @if($os->estaAtrasada())<span class="selo st-atrasado">{{ __('Late') }}</span>@endif
                                </td>
                                <td class="c-prazo mono" data-rotulo="{{ __('Due date') }}">{{ $os->prazo_estimado?->format('d/m/Y') ?? '—' }}</td>
                                <td class="c-orcamento num mono" data-rotulo="{{ __('Quote') }}">{{ $orc ? Moeda::formatar($orc->total_centavos) : '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <p class="muted">{{ __('No urgent, late or ready order right now.') }}</p>
        @endif
    </section>

    <section class="painel" aria-labelledby="sec-etapas">
        <div class="painel-topo">
            <h2 id="sec-etapas">{{ __('Orders by stage') }}</h2>
            <span class="mono muted">{{ __(':total orders, :open in progress', ['total' => $totalOrdens, 'open' => $totalNoTrilho]) }}</span>
        </div>
        <ul class="etapas-contagem">
            @foreach($colunas as $estacao)
                <li><a href="{{ route('os.index', ['status' => $estacao]) }}"><span>{{ __(StatusOS::labelCurta($estacao)) }}</span><strong class="mono">{{ $contagensPorEstacao[$estacao] ?? 0 }}</strong></a></li>
            @endforeach
        </ul>
    </section>

    @if($aReceber)
        <section class="painel" aria-labelledby="sec-areceber">
            <div class="painel-topo">
                <h2 id="sec-areceber">{{ __('Receivables') }}</h2>
                @if($user->ehDono())
                    <span class="muted">{{ __('Received today: :amount · :count handover(s)', ['amount' => Moeda::formatar($receitaHojeCentavos), 'count' => $entregasHoje]) }}</span>
                @endif
            </div>
            <dl class="pagto-resumo">
                <div><dt>{{ __('Pending') }}</dt><dd class="mono">{{ Moeda::formatar($aReceber['total_pendente_centavos']) }}</dd></div>
                <div><dt>{{ __('Overdue (:count)', ['count' => $aReceber['parcelas_vencidas_count']]) }}</dt><dd class="mono">{{ Moeda::formatar($aReceber['total_vencido_centavos']) }}</dd></div>
                <div><dt>{{ __('Due in 7 days (:count)', ['count' => $aReceber['parcelas_7_dias_count']]) }}</dt><dd class="mono">{{ Moeda::formatar($aReceber['vencer_7_dias_centavos']) }}</dd></div>
            </dl>
            @if($aReceber['ordens_pendentes']->isNotEmpty())
                <details>
                    <summary>{{ __('Orders with a balance (:count)', ['count' => $aReceber['ordens_pendentes']->count()]) }}</summary>
                    <div class="table-wrap">
                        <table class="tbl">
                            <thead><tr><th>{{ __('Order') }}</th><th>{{ __('Customer') }}</th><th>{{ __('Next due date') }}</th><th class="num">{{ __('Paid') }}</th><th class="num">{{ __('Balance') }}</th></tr></thead>
                            <tbody>
                                @foreach($aReceber['ordens_pendentes']->take(6) as $linha)
                                    <tr>
                                        <td class="mono"><a href="{{ route('os.show', [$linha['os'], 'tab' => 'payments']) }}"><strong>{{ $linha['os']->numeroFormatado() }}</strong></a></td>
                                        <td>{{ $linha['os']->cliente->nome }}</td>
                                        <td class="mono">{{ $linha['proximo_vencimento']?->format('d/m/Y') ?? '—' }} @if($linha['tem_vencida'])<span class="selo st-atrasado">{{ __('Overdue') }}</span>@endif</td>
                                        <td class="num mono">{{ Moeda::formatar($linha['pago_centavos']) }}</td>
                                        <td class="num mono"><strong>{{ Moeda::formatar($linha['saldo_centavos']) }}</strong></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </details>
            @endif
        </section>
    @endif
@endif
@endsection
