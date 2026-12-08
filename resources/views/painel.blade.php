@extends('layouts.app')

@section('content')
@php
    use App\Domain\OS\StatusOS;
    $user = auth()->user();
@endphp

<div class="page-head">
    <div>
        <div class="eyebrow">Hoje na bancada · {{ now()->format('d/m/Y') }}</div>
        <h1>Painel</h1>
        <p class="page-lead">Quantas ordens estão em cada estação agora, o que pede atenção e o que está pronto para retirada.</p>
    </div>
    <div class="head-actions">
        <a href="{{ route('os.index') }}" class="btn btn-sec">Abrir quadro</a>
        @can('create', \App\Models\OrdemServico::class)
            <a href="{{ route('os.create') }}" class="btn">+ Nova OS</a>
        @endcan
    </div>
</div>

<section aria-label="Trilho da bancada">
    <div class="sec-title">
        <h2>
            Trilho da bancada
            <span class="info">
                <button type="button" class="info-btn" aria-expanded="false" aria-label="Como ler o trilho"><span aria-hidden="true">i</span></button>
                <span class="popover" hidden>
                    Cada aparelho percorre as 7 estações numeradas. Clique em qualquer estação para abrir o quadro filtrado.
                </span>
            </span>
        </h2>
        <span class="mono muted" style="font-size:12.5px">
            {{ $totalOrdens }} OS ({{ $totalNoTrilho }} no trilho · {{ $totalEncerradas }} encerradas)
        </span>
    </div>

    <div class="trilho">
        @foreach($colunas as $estacao)
            @php
                $qtd = $contagensPorEstacao[$estacao] ?? 0;
                $cls = $estacao === StatusOS::EM_CONSERTO ? 'atual' : (in_array($estacao, [StatusOS::PRONTO, StatusOS::ENTREGUE], true) ? 'feita' : '');
            @endphp
            <a href="{{ route('os.index', ['status' => $estacao]) }}" class="estacao {{ $cls }}">
                <span class="estacao-head">
                    <span class="estacao-num">{{ StatusOS::numero($estacao) }}</span>
                    <span class="estacao-dot" aria-hidden="true"></span>
                </span>
                <span class="estacao-val tnum" data-count-up="{{ $qtd }}">{{ $qtd }}</span>
                <span class="estacao-nome">{{ StatusOS::labelCurta($estacao) }}</span>
            </a>
        @endforeach
    </div>
</section>

<section class="kpi-grid" style="margin-top:20px" aria-label="Indicadores do dia">
    <div class="kpi destaque">
        <div class="kpi-rot">Urgentes na bancada</div>
        <div class="kpi-num accent tnum" data-count-up="{{ $urgentes->count() }}">{{ $urgentes->count() }}</div>
        <div class="kpi-sub">
            @if($urgentes->isNotEmpty())
                {{ $urgentes->take(2)->map(fn($o) => $o->numeroFormatado())->join(', ') }} em fila prioritária
            @else
                Nenhuma OS urgente aberta
            @endif
        </div>
    </div>

    <div class="kpi destaque">
        <div class="kpi-rot">Atrasadas</div>
        <div class="kpi-num accent tnum" data-count-up="{{ $atrasadas->count() }}">{{ $atrasadas->count() }}</div>
        <div class="kpi-sub">Prazo estimado vencido</div>
    </div>

    <div class="kpi pronto-box">
        <div class="kpi-rot">Prontas p/ entrega</div>
        <div class="kpi-num tnum" data-count-up="{{ $prontas->count() }}">{{ $prontas->count() }}</div>
        <div class="kpi-sub">
            @if($prontas->isNotEmpty())
                {{ $prontas->first()->numeroFormatado() }} aguardando retirada
            @else
                Nenhuma aguardando retirada
            @endif
        </div>
    </div>

    @if($user && $user->ehDono())
        <div class="kpi">
            <div class="kpi-rot">
                Receita do dia
                <span class="info dir">
                    <button type="button" class="info-btn" aria-expanded="false" aria-label="Sobre a receita do dia"><span aria-hidden="true">i</span></button>
                    <span class="popover" hidden>
                        Soma dos pagamentos recebidos hoje (entrada, parcelas e restante), sem os estornados. Visível somente para o perfil Dono.
                    </span>
                </span>
            </div>
            <div class="kpi-num tnum">R$&nbsp;{{ number_format($receitaHojeCentavos / 100, 2, ',', '.') }}</div>
            <div class="kpi-sub">{{ $entregasHoje }} entrega(s) hoje · <span class="mono">{{ $pecasAlerta->count() }}</span> peça(s) em alerta</div>
        </div>
    @else
        <div class="kpi">
            <div class="kpi-rot">Peças em alerta</div>
            <div class="kpi-num {{ $pecasAlerta->count() > 0 ? 'accent' : '' }} tnum" data-count-up="{{ $pecasAlerta->count() }}">{{ $pecasAlerta->count() }}</div>
            <div class="kpi-sub">Abaixo do mínimo no estoque</div>
        </div>
    @endif
</section>

@if($aReceber)
<section class="ficha" style="margin-top:22px" aria-labelledby="sec-areceber">
    <div class="sec-title">
        <h2 id="sec-areceber">
            A receber
            <span class="info">
                <button type="button" class="info-btn" aria-expanded="false" aria-label="Sobre o a receber"><span aria-hidden="true">i</span></button>
                <span class="popover" hidden>
                    Saldo das OS aprovadas ainda não pagas. <strong>Vencido</strong> são parcelas pendentes com a data passada; <strong>a vencer</strong> são as dos próximos 7 dias.
                </span>
            </span>
        </h2>
        <span class="mono muted" style="font-size:12.5px">{{ $aReceber['ordens_pendentes']->count() }} OS com saldo</span>
    </div>
    <div class="pagto-resumo" role="group" aria-label="Resumo a receber">
        <div><span class="k">Pendente</span><strong class="mono">R$&nbsp;{{ number_format($aReceber['total_pendente_centavos'] / 100, 2, ',', '.') }}</strong></div>
        <div><span class="k">Vencido ({{ $aReceber['parcelas_vencidas_count'] }})</span><strong class="mono {{ $aReceber['total_vencido_centavos'] > 0 ? 'accent' : '' }}">R$&nbsp;{{ number_format($aReceber['total_vencido_centavos'] / 100, 2, ',', '.') }}</strong></div>
        <div><span class="k">A vencer em 7 dias ({{ $aReceber['parcelas_7_dias_count'] }})</span><strong class="mono">R$&nbsp;{{ number_format($aReceber['vencer_7_dias_centavos'] / 100, 2, ',', '.') }}</strong></div>
    </div>
    @if($aReceber['ordens_pendentes']->isNotEmpty())
        <div class="table-wrap" style="border:none;margin-top:12px">
            <table class="tbl">
                <thead><tr><th>OS</th><th>Cliente</th><th>Próx. vencimento</th><th class="num">Pago</th><th class="num">Falta</th></tr></thead>
                <tbody>
                    @foreach($aReceber['ordens_pendentes']->take(6) as $linha)
                        <tr>
                            <td class="mono"><a href="{{ route('os.show', $linha['os']) }}#pagamentos"><strong>{{ $linha['os']->numeroFormatado() }}</strong></a></td>
                            <td>{{ $linha['os']->cliente->nome }}</td>
                            <td class="mono">
                                {{ $linha['proximo_vencimento']?->format('d/m/Y') ?? '—' }}
                                @if($linha['tem_vencida'])<span class="selo st-atrasado">VENCIDA</span>@endif
                            </td>
                            <td class="num mono">R$&nbsp;{{ number_format($linha['pago_centavos'] / 100, 2, ',', '.') }}</td>
                            <td class="num mono"><strong>R$&nbsp;{{ number_format($linha['saldo_centavos'] / 100, 2, ',', '.') }}</strong></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @else
        <p class="muted" style="font-size:14px;margin-top:12px">Nenhum saldo pendente.</p>
    @endif
</section>
@endif

<section class="grid-os" style="margin-top:22px">
    <div class="ficha">
        <div class="sec-title">
            <h2>Atenção imediata e próximas entregas</h2>
            <a href="{{ route('os.index') }}" class="mono" style="font-size:12px">VER TODAS &rarr;</a>
        </div>
        @if($atencaoImediata->isNotEmpty())
            <div class="table-wrap" style="border:none">
                <table class="tbl">
                    <thead>
                        <tr>
                            <th>OS</th>
                            <th>Aparelho / Cliente</th>
                            <th>Situação</th>
                            <th>Prazo</th>
                            <th class="num">Valor</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($atencaoImediata as $os)
                            @php $orc = $os->ultimaVersaoOrcamento(); @endphp
                            <tr>
                                <td class="mono"><a href="{{ route('os.show', $os) }}"><strong>{{ $os->numeroFormatado() }}</strong></a></td>
                                <td>
                                    <strong>{{ $os->aparelho->descricaoCurta() ?: 'Aparelho' }}</strong>
                                    <div class="muted" style="font-size:12.5px">{{ $os->cliente->nome }}</div>
                                </td>
                                <td>
                                    <div style="display:flex;gap:4px;flex-wrap:wrap">
                                        <span class="selo st-{{ $os->status }}">
                                            <span class="st-num">{{ StatusOS::numero($os->status) }}</span>
                                            {{ StatusOS::labelCurta($os->status) }}
                                        </span>
                                        @if($os->prioridade === 'urgente')
                                            <span class="flag-urgente">URGENTE</span>
                                        @endif
                                        @if($os->estaAtrasada())
                                            <span class="selo st-atrasado">ATRASADO</span>
                                        @endif
                                    </div>
                                </td>
                                <td class="mono">{{ $os->prazo_estimado?->format('d/m') ?? '—' }}</td>
                                <td class="num mono">{{ $orc ? 'R$ '.number_format($orc->total_centavos / 100, 2, ',', '.') : '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <p class="muted" style="font-size:14px;">Nenhuma OS urgente, atrasada ou pronta no momento.</p>
        @endif
    </div>

    <div class="stack">
        <div class="ficha">
            <div class="sec-title">
                <h2>OS ativas por técnico</h2>
                @if($user && $user->ehDono())
                    <a href="{{ route('relatorios.index') }}" class="mono" style="font-size:12px">TEMPO MÉDIO &rarr;</a>
                @endif
            </div>
            @php $maxTec = max(1, (int) ($porTecnico->max('total') ?? 1)); @endphp
            @forelse($porTecnico as $idx => $tec)
                <div class="bar-row">
                    <div class="bar-meta">
                        <strong>{{ $tec['nome'] }}</strong>
                        <span class="mono">{{ $tec['total'] }} OS ativa(s)</span>
                    </div>
                    <div class="bar-track">
                        <div class="bar-fill {{ $idx === 0 ? 'accent' : '' }}" style="width:{{ round(($tec['total'] / $maxTec) * 100) }}%"></div>
                    </div>
                </div>
            @empty
                <p class="muted" style="font-size:14px;">Nenhuma OS ativa no momento.</p>
            @endforelse
        </div>

        <div class="ficha" style="border-left:4px solid {{ $pecasAlerta->isNotEmpty() ? 'var(--accent)' : 'var(--ink)' }}">
            <div class="sec-title">
                <h3>Estoque de peças</h3>
                @if($pecasAlerta->isNotEmpty())
                    <span class="selo st-alerta">{{ $pecasAlerta->count() }} EM ALERTA</span>
                @else
                    <span class="selo st-pronto">EM DIA</span>
                @endif
            </div>
            <p class="muted" style="font-size:14px;margin-bottom:12px">
                @if($pecasAlerta->isNotEmpty())
                    {{ $pecasAlerta->take(2)->pluck('nome')->join(', ') }} abaixo do mínimo configurado.
                @else
                    Todas as peças cadastradas estão dentro do mínimo.
                @endif
            </p>
            <a href="{{ route('pecas.index', $pecasAlerta->isNotEmpty() ? ['filtro' => 'alerta'] : []) }}" class="btn btn-sec btn-sm">Revisar estoque de peças</a>
        </div>
    </div>
</section>
@endsection
