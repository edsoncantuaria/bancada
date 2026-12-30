@extends('layouts.app', ['title' => __('Reports')])

@section('content')
@php
    use App\Domain\OS\StatusOS;
    use App\Domain\Pagamento\Moeda;
@endphp
<div class="page-head">
    <h1>{{ __('Reports') }}</h1>
    <div class="head-actions">
        <a href="{{ route('relatorios.csv') }}" class="btn btn-sec"><x-icon name="arrow-download" />{{ __('Export CSV') }}</a>
    </div>
</div>

<div data-tabs data-url-param="tab">
    @php $aba = in_array(request('tab'), ['finances', 'parts'], true) ? request('tab') : 'orders'; @endphp
    <div class="abas" role="tablist" aria-label="{{ __('Report sections') }}">
        @foreach(['orders' => __('Service orders'), 'finances' => __('Finances'), 'parts' => __('Parts and services')] as $chave => $rotulo)
            <button type="button" role="tab" id="aba-{{ $chave }}" aria-controls="painel-{{ $chave }}" data-tab="{{ $chave }}" aria-selected="{{ $aba === $chave ? 'true' : 'false' }}">{{ $rotulo }}</button>
        @endforeach
    </div>

    <div id="painel-orders" role="tabpanel" aria-labelledby="aba-orders" data-panel="orders" class="aba-painel stack {{ $aba === 'orders' ? 'is-active' : '' }}">
        <section class="painel" aria-labelledby="sec-etapas">
            <h2 id="sec-etapas">{{ __('Orders by stage') }}</h2>
            @php $maxEtapa = max(1, (int) collect($porEtapa)->max('total')); @endphp
            @foreach($porEtapa as $linha)
                <div class="bar-row">
                    <div class="bar-meta"><span>{{ __($linha['label']) }}</span><strong class="mono">{{ $linha['total'] }}</strong></div>
                    <div class="bar-track"><div class="bar-fill" style="width:{{ round(($linha['total'] / $maxEtapa) * 100) }}%"></div></div>
                </div>
            @endforeach
        </section>
        <section class="painel" aria-labelledby="sec-tecnicos">
            <h2 id="sec-tecnicos">{{ __('Average days in the workshop by technician') }}</h2>
            @if(! empty($tempoPorTecnico))
                <div class="table-wrap">
                    <table class="tbl">
                        <thead><tr><th>{{ __('Technician') }}</th><th class="num">{{ __('Delivered orders') }}</th><th class="num">{{ __('Average (days)') }}</th></tr></thead>
                        <tbody>
                            @foreach($tempoPorTecnico as $t)
                                <tr><td><strong>{{ $t['nome'] }}</strong></td><td class="num mono">{{ $t['quantidade'] }}</td><td class="num mono">{{ number_format($t['media_dias'], 1, ',', '.') }}</td></tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <p class="muted">{{ __('No delivered order with a technician yet.') }}</p>
            @endif
        </section>
    </div>

    <div id="painel-finances" role="tabpanel" aria-labelledby="aba-finances" data-panel="finances" class="aba-painel stack {{ $aba === 'finances' ? 'is-active' : '' }}">
        <section class="painel" aria-labelledby="sec-resumo-fin">
            <h2 id="sec-resumo-fin">{{ __('Financial summary') }}</h2>
            <dl class="pagto-resumo">
                <div><dt>{{ __('Revenue this month') }}</dt><dd class="mono">{{ Moeda::formatar($receitaMes) }}</dd></div>
                <div><dt>{{ __('Revenue this year') }}</dt><dd class="mono">{{ Moeda::formatar($receitaAno) }}</dd></div>
                <div><dt>{{ __('Average ticket (delivered)') }}</dt><dd class="mono">{{ Moeda::formatar($ticketMedio) }}</dd></div>
                <div><dt>{{ __('Quote approval rate') }}</dt><dd class="mono">{{ $taxaAprovacao }}%</dd></div>
            </dl>
        </section>
        <section class="painel" aria-labelledby="sec-receber">
            <h2 id="sec-receber">{{ __('Received and receivable') }}</h2>
            <div class="grid-2">
                <div>
                    <h3>{{ __('Received by method this month') }}</h3>
                    @if(! empty($recebidoPorForma))
                        <div class="table-wrap">
                            <table class="tbl">
                                <thead><tr><th>{{ __('Method') }}</th><th class="num">{{ __('Payments') }}</th><th class="num">{{ __('Total') }}</th></tr></thead>
                                <tbody>
                                    @foreach($recebidoPorForma as $f)
                                        <tr><td>{{ $f['forma'] }}</td><td class="num mono">{{ $f['quantidade'] }}</td><td class="num mono"><strong>{{ Moeda::formatar($f['total']) }}</strong></td></tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <p class="muted">{{ __('No payment received this month.') }}</p>
                    @endif
                </div>
                <dl class="fatos">
                    <div><dt>{{ __('Pending') }}</dt><dd class="mono">{{ Moeda::formatar($aReceber['total_pendente_centavos']) }}</dd></div>
                    <div><dt>{{ __('Overdue (:count)', ['count' => $aReceber['parcelas_vencidas_count']]) }}</dt><dd class="mono">{{ Moeda::formatar($aReceber['total_vencido_centavos']) }}</dd></div>
                    <div><dt>{{ __('Due within 7 days') }}</dt><dd class="mono">{{ Moeda::formatar($aReceber['vencer_7_dias_centavos']) }}</dd></div>
                </dl>
            </div>
        </section>
    </div>

    <div id="painel-parts" role="tabpanel" aria-labelledby="aba-parts" data-panel="parts" class="aba-painel stack {{ $aba === 'parts' ? 'is-active' : '' }}">
        <section class="painel" aria-labelledby="sec-itens">
            <h2 id="sec-itens">{{ __('Most used parts and services') }}</h2>
            @if($itensMaisUsados->isNotEmpty())
                <div class="table-wrap">
                    <table class="tbl">
                        <thead><tr><th>{{ __('Type') }}</th><th>{{ __('Description') }}</th><th class="num">{{ __('Qty') }}</th></tr></thead>
                        <tbody>
                            @foreach($itensMaisUsados as $item)
                                <tr><td>{{ $item->tipo === 'peca' ? __('Part') : __('Service') }}</td><td>{{ $item->descricao }}</td><td class="num mono"><strong>{{ $item->quantidade_total }}</strong></td></tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <p class="muted">{{ __('No quoted items yet.') }}</p>
            @endif
        </section>
        @if($pecasMaisUsadas->isNotEmpty())
            <section class="painel" aria-labelledby="sec-baixas">
                <div class="painel-topo">
                    <h2 id="sec-baixas">{{ __('Parts most deducted from stock') }}</h2>
                    <a href="{{ route('pecas.index') }}">{{ __('See stock') }}</a>
                </div>
                @php $maxP = max(1, (int) ($pecasMaisUsadas->max('quantidade_total') ?? 1)); @endphp
                @foreach($pecasMaisUsadas as $pm)
                    <div class="bar-row">
                        <div class="bar-meta"><span><span class="mono muted">{{ $pm->sku }}</span> {{ $pm->nome }}</span><span class="mono">{{ __(':count units', ['count' => $pm->quantidade_total]) }}</span></div>
                        <div class="bar-track"><div class="bar-fill" style="width:{{ round(($pm->quantidade_total / $maxP) * 100) }}%"></div></div>
                    </div>
                @endforeach
            </section>
        @endif
    </div>
</div>
@endsection
