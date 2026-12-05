@extends('layouts.app')
@section('content')
<div class="container-page">
    <div class="page-header">
        <div>
            <p class="eyebrow">Gestão</p>
            <h1 class="page-title">Relatórios</h1>
        </div>
        <a class="btn btn-secondary" href="{{ route('relatorios.csv') }}">Exportar CSV</a>
    </div>

    <div class="stack">
        <section class="ficha ficha-pad" aria-labelledby="sec-etapas">
            <h2 id="sec-etapas" class="section-title">OS por etapa</h2>
            @php $maxEtapa = max(1, collect($porEtapa)->max('total')); @endphp
            <div style="display:grid; gap:10px; margin-bottom:16px;" aria-hidden="true">
                @foreach($porEtapa as $linha)
                    <div style="display:grid; grid-template-columns: minmax(120px, 220px) 1fr auto; gap:10px; align-items:center;">
                        <span style="font-size:0.9rem;">{{ $linha['label'] }}</span>
                        <div style="background:var(--canvas); border:1px solid var(--hairline); border-radius:2px; height:18px; overflow:hidden;">
                            <div style="height:100%; width: {{ ($linha['total'] / $maxEtapa) * 100 }}%; background: var(--info); min-width: {{ $linha['total'] > 0 ? '2px' : '0' }};"></div>
                        </div>
                        <span class="mono" style="font-size:0.85rem; min-width:24px; text-align:right;">{{ $linha['total'] }}</span>
                    </div>
                @endforeach
            </div>
            <div class="table-wrap">
                <table class="data">
                    <caption class="sr-only" style="position:absolute;left:-9999px;">Ordens de serviço por etapa</caption>
                    <thead><tr><th>Etapa</th><th class="valor">Quantidade</th></tr></thead>
                    <tbody>
                        @foreach($porEtapa as $linha)
                            <tr><td>{{ $linha['label'] }}</td><td class="valor">{{ $linha['total'] }}</td></tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>

        <section class="ficha ficha-pad" aria-labelledby="sec-financeiro">
            <h2 id="sec-financeiro" class="section-title">Resumo financeiro</h2>
            <ul style="list-style:none; padding:0; margin:0; display:grid; gap:8px;">
                <li>Receita do mês: <span class="valor">R$&nbsp;{{ number_format($receitaMes / 100, 2, ',', '.') }}</span></li>
                <li>Receita do ano: <span class="valor">R$&nbsp;{{ number_format($receitaAno / 100, 2, ',', '.') }}</span></li>
                <li>Ticket médio (entregues): <span class="valor">R$&nbsp;{{ number_format($ticketMedio / 100, 2, ',', '.') }}</span></li>
                <li>Taxa de aprovação de orçamento: <span class="valor">{{ $taxaAprovacao }}%</span></li>
            </ul>
        </section>

        <section class="ficha ficha-pad" aria-labelledby="sec-tempo">
            <h2 id="sec-tempo" class="section-title">Tempo médio na bancada por técnico</h2>
            @if(count($tempoPorTecnico) === 0)
                <p class="muted" style="margin:0;">Sem dados ainda. Quando houver entregas, o tempo médio aparece aqui.</p>
            @else
                <div class="table-wrap">
                    <table class="data">
                        <thead><tr><th>Técnico</th><th class="valor">OS entregues</th><th class="valor">Média (dias)</th></tr></thead>
                        <tbody>
                            @foreach($tempoPorTecnico as $linha)
                                <tr><td>{{ $linha['nome'] }}</td><td class="valor">{{ $linha['quantidade'] }}</td><td class="valor">{{ $linha['media_dias'] }}</td></tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>

        <section class="ficha ficha-pad" aria-labelledby="sec-itens">
            <h2 id="sec-itens" class="section-title">Peças e serviços mais usados</h2>
            @if(count($itensMaisUsados) === 0)
                <p class="muted" style="margin:0;">Sem dados ainda. Os itens dos orçamentos aprovados aparecem aqui.</p>
            @else
                <div class="table-wrap">
                    <table class="data">
                        <thead><tr><th>Tipo</th><th class="col-desc">Descrição</th><th class="valor">Quantidade</th></tr></thead>
                        <tbody>
                            @foreach($itensMaisUsados as $item)
                                <tr><td>{{ $item->tipo === 'peca' ? 'Peça' : 'Serviço' }}</td><td class="col-desc">{{ $item->descricao }}</td><td class="valor">{{ $item->quantidade_total }}</td></tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    </div>
</div>
@endsection
