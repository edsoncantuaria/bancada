@extends('layouts.publico', ['emissor' => $loja->nome, 'title' => __('Tracking :number', ['number' => $os->numeroFormatado()]), 'semIndice' => true])

@section('content')
@php
    use App\Domain\OS\StatusOS;
    use App\Domain\Pagamento\Moeda;
    $waLoja = preg_replace('/\D/', '', (string) $loja->telefone_whatsapp);
    $situacoes = ['rascunho' => __('draft'), 'enviado' => __('sent'), 'aprovado' => __('approved'), 'recusado' => __('declined'), 'invalidado' => __('replaced')];
@endphp
<article class="painel">
    <div class="painel-topo">
        <span class="os-codigo">{{ $os->numeroFormatado() }}</span>
        <span class="selo st-{{ $os->status }}">{{ __(StatusOS::label($os->status)) }}</span>
    </div>
    <h1>{{ $os->aparelho->descricaoCurta() ?: __('Device') }}</h1>
    <p class="muted">{{ __('Customer') }}: <strong>{{ $clienteMascarado }}</strong></p>
    <p>{{ $os->mensagem_ao_cliente ?: __(StatusOS::descricaoPublica($os->status)) }}</p>

    <ol class="trilho" aria-label="{{ __('Current position') }}">
        @foreach($estacoes as $idx => $estacao)
            <li class="{{ $indiceAtual !== false ? ($idx < $indiceAtual ? 'feita' : ($idx === $indiceAtual ? 'atual' : '')) : '' }}" @if($idx === $indiceAtual) aria-current="step" @endif>{{ __(StatusOS::labelCurta($estacao)) }}</li>
        @endforeach
    </ol>

    <dl class="fatos">
        <div><dt>{{ __('Expected date') }}</dt><dd class="mono">{{ $os->prazo_estimado?->format('d/m/Y') ?: __('To be confirmed') }}</dd></div>
        <div><dt>{{ __('Quote') }}</dt><dd class="mono">{{ $ultimaVersao ? Moeda::formatar($ultimaVersao->total_centavos).' ('.($situacoes[$ultimaVersao->status] ?? $ultimaVersao->status).')' : __('Under assessment') }}</dd></div>
        <div><dt>{{ __('Workshop') }}</dt><dd>{{ $loja->nome }}@if($loja->telefone_whatsapp) · {{ \App\Support\Formato::telefone($loja->telefone_whatsapp) }}@endif</dd></div>
    </dl>

    <div class="decisoes">
        @if($os->status === StatusOS::AGUARDANDO_APROVACAO && $versaoVigente?->linkPublico())
            <a href="{{ $versaoVigente->linkPublico() }}" class="btn btn-block">{{ __('Open the quote to approve') }}</a>
        @endif
        @if($waLoja)
            <a href="https://wa.me/55{{ $waLoja }}" target="_blank" rel="noopener noreferrer" class="btn btn-sec btn-block">{{ __('Message the workshop on WhatsApp') }}</a>
        @endif
    </div>

    @if(filled($os->diagnostico_tecnico))
        <h2>{{ __('Technician diagnosis') }}</h2>
        <p class="pre">{{ $os->diagnostico_tecnico }}</p>
    @endif

    <h2>{{ __('Timeline') }}</h2>
    <ul class="timeline">
        @foreach($eventosPublicos as $i => $ev)
            <li class="{{ $i === 0 ? 'atual' : '' }}">
                <div class="tl-head">{{ $ev['label'] }}</div>
                <div class="tl-meta mono">{{ $ev['quando'] }}</div>
                <div class="tl-nota">{{ $ev['descricao'] }}</div>
            </li>
        @endforeach
    </ul>
</article>
@endsection
