@extends('layouts.app', ['publicLayout' => true, 'publicBrand' => $loja->nome, 'hideAuthNav' => true, 'title' => 'Acompanhamento '.$os->numeroFormatado()])

@section('content')
@php
    use App\Domain\OS\StatusOS;
    $pct = $indiceAtual !== false ? (int) round((($indiceAtual + 1) / count($estacoes)) * 100) : 0;
    $waLoja = preg_replace('/\D/', '', (string) $loja->telefone_whatsapp);
@endphp

<div class="wrap main-enter" style="max-width:860px;padding-top:28px;padding-bottom:48px">
    <div style="display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;margin-bottom:14px">
        <div class="eyebrow" style="margin-bottom:0">
            <span>Acompanhamento ao vivo · página pública</span>
            <span class="info">
                <button type="button" class="info-btn" aria-expanded="false" aria-label="Sobre o acompanhamento público"><span aria-hidden="true">i</span></button>
                <span class="popover" hidden>
                    Você acompanha a etapa do seu aparelho em tempo real sem precisar instalar aplicativo. Notas internas da equipe nunca aparecem aqui.
                </span>
            </span>
        </div>
    </div>

    <article class="recibo-card">
        <div class="ficha-topo">
            <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap">
                <span class="os-codigo">{{ $os->numeroFormatado() }}</span>
                <span class="selo st-{{ $os->status }}">
                    @if(StatusOS::numero($os->status) !== 'XX')<span class="st-num">{{ StatusOS::numero($os->status) }}</span>@endif
                    {{ StatusOS::labelCurta($os->status) }}
                </span>
            </div>
            <span class="mono muted" style="font-size:12.5px">Cliente: <strong>{{ $clienteMascarado }}</strong></span>
        </div>

        <h1 style="font-size:clamp(24px,4vw,32px);margin-top:12px">{{ $os->aparelho->descricaoCurta() ?: 'Aparelho' }}</h1>
        <p style="margin-top:6px;font-weight:600;color:var(--accent)">
            @if(StatusOS::numero($os->status) !== 'XX')
                Estação {{ StatusOS::numero($os->status) }} de 07 —
            @endif
            {{ StatusOS::label($os->status) }}
        </p>
        <p class="muted" style="margin-top:4px">{{ $os->mensagem_ao_cliente ?: StatusOS::descricaoPublica($os->status) }}</p>

        <div class="trilho-wrap" style="margin-top:18px">
            <div class="trilho-progresso" aria-hidden="true">
                <div class="trilho-progresso-fill" style="--trilho-pct: {{ $pct }}%"></div>
            </div>
            <div class="trilho" aria-label="Posição atual no trilho">
                @foreach($estacoes as $idx => $estacao)
                    @php
                        $cls = $indiceAtual !== false ? ($idx < $indiceAtual ? 'feita' : ($idx === $indiceAtual ? 'atual' : '')) : '';
                    @endphp
                    <div class="estacao {{ $cls }}" aria-current="{{ $idx === $indiceAtual ? 'step' : 'false' }}">
                        <span class="estacao-head">
                            <span class="estacao-num">{{ StatusOS::numero($estacao) }}</span>
                            <span class="estacao-dot" aria-hidden="true"></span>
                        </span>
                        <span class="estacao-nome">{{ StatusOS::labelCurta($estacao) }}</span>
                    </div>
                @endforeach
            </div>
        </div>

        <hr class="picote">

        <div class="grid-2">
            <div class="kv-list">
                <div class="kv">
                    <span class="k">Prazo previsto</span>
                    <span class="v mono">{{ $os->prazo_estimado?->format('d/m/Y') ?: 'A confirmar' }}</span>
                </div>
                <div class="kv">
                    <span class="k">Orçamento</span>
                    <span class="v mono">
                        @if($ultimaVersao)
                            R$&nbsp;{{ number_format($ultimaVersao->total_centavos / 100, 2, ',', '.') }} ({{ $ultimaVersao->status }})
                        @else
                            Em avaliação
                        @endif
                    </span>
                </div>
                <div class="kv">
                    <span class="k">Oficina</span>
                    <span class="v">{{ $loja->nome }}@if($loja->telefone_whatsapp) · {{ $loja->telefone_whatsapp }}@endif</span>
                </div>
            </div>

            <div style="display:flex;flex-direction:column;gap:10px;justify-content:center">
                @if($os->status === StatusOS::AGUARDANDO_APROVACAO && $versaoVigente && $versaoVigente->token_publico)
                    <a href="{{ route('orcamento.publico', $versaoVigente->token_publico) }}" class="btn btn-block">Abrir orçamento para aprovar</a>
                @endif
                @if($waLoja)
                    <a href="https://wa.me/55{{ $waLoja }}" target="_blank" rel="noopener" class="btn btn-sec btn-block">Falar com a oficina no WhatsApp</a>
                @endif
            </div>
        </div>

        @if(filled($os->diagnostico_tecnico))
            <hr class="picote">
            <h2 style="font-size:18px;margin-bottom:8px">Diagnóstico do técnico</h2>
            <p style="white-space:pre-line">{{ $os->diagnostico_tecnico }}</p>
        @endif

        <hr class="picote">

        <h2 style="font-size:18px;margin-bottom:14px">Linha do tempo pública</h2>
        <ul class="timeline">
            @foreach($eventosPublicos as $i => $ev)
                <li class="{{ $i === 0 ? 'atual' : '' }}">
                    <div class="tl-head"><span>{{ $ev['label'] }}</span></div>
                    <div class="tl-meta">{{ $ev['quando'] }}</div>
                    <div class="tl-nota">{{ $ev['descricao'] }}</div>
                </li>
            @endforeach
        </ul>
    </article>
</div>
@endsection
