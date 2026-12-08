@extends('layouts.app')

@section('content')
@php
    use App\Domain\OS\StatusOS;
@endphp

<div class="page-head">
    <div>
        <div class="eyebrow">Exclusivo do dono</div>
        <h1>Relatórios</h1>
        <p class="page-lead">Receita registrada, ticket médio, taxa de aprovação, tempo por técnico e peças mais usadas.</p>
    </div>
    <div class="head-actions">
        <a href="{{ route('relatorios.csv') }}" class="btn btn-sec">Exportar CSV (UTF-8)</a>
    </div>
</div>

<section class="kpi-grid" aria-label="Resumo financeiro">
    <div class="kpi destaque">
        <div class="kpi-rot">Receita do mês</div>
        <div class="kpi-num tnum">R$&nbsp;{{ number_format($receitaMes / 100, 2, ',', '.') }}</div>
        <div class="kpi-sub">Pagamentos recebidos no mês (sem estornos)</div>
    </div>
    <div class="kpi">
        <div class="kpi-rot">Receita do ano</div>
        <div class="kpi-num tnum">R$&nbsp;{{ number_format($receitaAno / 100, 2, ',', '.') }}</div>
        <div class="kpi-sub">Acumulado em {{ now()->year }}</div>
    </div>
    <div class="kpi">
        <div class="kpi-rot">Ticket médio</div>
        <div class="kpi-num tnum">R$&nbsp;{{ number_format($ticketMedio / 100, 2, ',', '.') }}</div>
        <div class="kpi-sub">Média nas OS entregues</div>
    </div>
    <div class="kpi pronto-box">
        <div class="kpi-rot">Taxa de aprovação</div>
        <div class="kpi-num tnum">{{ $taxaAprovacao }}%</div>
        <div class="kpi-sub">Orçamentos aprovados vs. decididos</div>
    </div>
</section>

<section class="ficha" style="margin-top:22px" aria-labelledby="sec-receber">
    <div class="sec-title">
        <h2 id="sec-receber">Recebido e a receber</h2>
        <span class="mono muted" style="font-size:12.5px">MÊS DE {{ strtoupper(now()->translatedFormat('F/Y')) }}</span>
    </div>
    <div class="grid-2">
        <div>
            <h3 style="font-size:14px;margin-bottom:8px">Recebido por forma</h3>
            @if(!empty($recebidoPorForma))
                <table class="tbl">
                    <thead><tr><th>Forma</th><th class="num">Pagamentos</th><th class="num">Total</th></tr></thead>
                    <tbody>
                        @foreach($recebidoPorForma as $f)
                            <tr><td>{{ $f['forma'] }}</td><td class="num mono">{{ $f['quantidade'] }}</td><td class="num mono"><strong>R$&nbsp;{{ number_format($f['total'] / 100, 2, ',', '.') }}</strong></td></tr>
                        @endforeach
                    </tbody>
                </table>
            @else
                <p class="muted" style="font-size:14px">Nenhum pagamento recebido neste mês.</p>
            @endif
        </div>
        <div>
            <h3 style="font-size:14px;margin-bottom:8px">A receber</h3>
            <div class="kv-list">
                <div class="kv"><span class="k">Pendente</span><span class="v mono">R$&nbsp;{{ number_format($aReceber['total_pendente_centavos'] / 100, 2, ',', '.') }}</span></div>
                <div class="kv"><span class="k">Vencido ({{ $aReceber['parcelas_vencidas_count'] }} parcela(s))</span><span class="v mono" style="{{ $aReceber['total_vencido_centavos'] > 0 ? 'color:var(--accent)' : '' }}">R$&nbsp;{{ number_format($aReceber['total_vencido_centavos'] / 100, 2, ',', '.') }}</span></div>
                <div class="kv"><span class="k">A vencer em 7 dias</span><span class="v mono">R$&nbsp;{{ number_format($aReceber['vencer_7_dias_centavos'] / 100, 2, ',', '.') }}</span></div>
            </div>
        </div>
    </div>
</section>

<div class="grid-2" style="margin-top:22px">
    <section class="ficha" aria-labelledby="sec-etapas">
        <div class="sec-title">
            <h2 id="sec-etapas">OS por etapa</h2>
        </div>
        @php $maxEtapa = max(1, (int) collect($porEtapa)->max('total')); @endphp
        @foreach($porEtapa as $linha)
            <div class="bar-row">
                <div class="bar-meta">
                    <span>
                        @if(StatusOS::numero($linha['status']) !== 'XX')
                            <span class="mono muted">{{ StatusOS::numero($linha['status']) }}</span>
                        @endif
                        {{ $linha['label'] }}
                    </span>
                    <strong class="mono">{{ $linha['total'] }}</strong>
                </div>
                <div class="bar-track">
                    <div class="bar-fill {{ $linha['status'] === StatusOS::EM_CONSERTO ? 'accent' : '' }}" style="width:{{ round(($linha['total'] / $maxEtapa) * 100) }}%"></div>
                </div>
            </div>
        @endforeach
    </section>

    <div class="stack">
        <section class="ficha" aria-labelledby="sec-tecnicos">
            <div class="sec-title">
                <h2 id="sec-tecnicos">Tempo médio por técnico</h2>
            </div>
            @if(!empty($tempoPorTecnico))
                <div class="table-wrap" style="border:none">
                    <table class="tbl">
                        <thead>
                            <tr>
                                <th>Técnico</th>
                                <th class="num">Entregues</th>
                                <th class="num">Média (dias)</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($tempoPorTecnico as $t)
                                <tr>
                                    <td><strong>{{ $t['nome'] }}</strong></td>
                                    <td class="num mono">{{ $t['quantidade'] }}</td>
                                    <td class="num mono">{{ number_format($t['media_dias'], 1, ',', '.') }} d</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <p class="muted" style="font-size:14px">Nenhuma OS entregue com técnico atribuído ainda.</p>
            @endif
        </section>

        <section class="ficha" aria-labelledby="sec-itens">
            <div class="sec-title">
                <h2 id="sec-itens">Peças e serviços mais usados</h2>
            </div>
            @if($itensMaisUsados->isNotEmpty())
                <div class="table-wrap" style="border:none">
                    <table class="tbl">
                        <thead>
                            <tr>
                                <th>Tipo</th>
                                <th>Descrição</th>
                                <th class="num">Qtd.</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($itensMaisUsados as $item)
                                <tr>
                                    <td><span class="selo st-aberto">{{ $item->tipo === 'peca' ? 'PEÇA' : 'SERVIÇO' }}</span></td>
                                    <td>{{ $item->descricao }}</td>
                                    <td class="num mono"><strong>{{ $item->quantidade_total }}</strong></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <p class="muted" style="font-size:14px">Nenhum item orçado ainda.</p>
            @endif
        </section>

        @if(isset($pecasMaisUsadas) && $pecasMaisUsadas->isNotEmpty())
            <section class="ficha" aria-labelledby="sec-pecas-baixas">
                <div class="sec-title">
                    <h2 id="sec-pecas-baixas">Peças mais baixadas do estoque</h2>
                    <a href="{{ route('pecas.index') }}" class="mono" style="font-size:12px">VER ESTOQUE &rarr;</a>
                </div>
                @php $maxP = max(1, (int) ($pecasMaisUsadas->max('quantidade_total') ?? 1)); @endphp
                @foreach($pecasMaisUsadas as $i => $pm)
                    <div class="bar-row">
                        <div class="bar-meta">
                            <span><span class="mono muted">{{ $pm->sku }}</span> {{ $pm->nome }}</span>
                            <span class="mono">{{ $pm->quantidade_total }} un.</span>
                        </div>
                        <div class="bar-track">
                            <div class="bar-fill {{ $i === 0 ? 'accent' : '' }}" style="width:{{ round(($pm->quantidade_total / $maxP) * 100) }}%"></div>
                        </div>
                    </div>
                @endforeach
            </section>
        @endif
    </div>
</div>
@endsection
