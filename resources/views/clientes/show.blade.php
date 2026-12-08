@extends('layouts.app')

@section('content')
@php
    use App\Domain\OS\StatusOS;
    $wa = $cliente->whatsappSomenteDigitos();
@endphp

<div class="page-head">
    <div>
        <div class="eyebrow"><a href="{{ route('clientes.index') }}" style="color:inherit">Clientes</a> / Ficha do cliente</div>
        <h1>{{ $cliente->nome }}</h1>
        <p class="page-lead">
            <span class="mono">{{ $cliente->whatsapp ?: 'Sem WhatsApp' }}</span>
            @if($cliente->cpf_cnpj) · <span class="mono">{{ $cliente->cpf_cnpj }}</span> @endif
            @if($cliente->email) · {{ $cliente->email }} @endif
        </p>
    </div>
    <div class="head-actions">
        @if($wa)
            <a href="https://wa.me/55{{ $wa }}" target="_blank" rel="noopener" class="btn btn-sec btn-sm">WhatsApp</a>
        @endif
        <a href="{{ route('os.create') }}" class="btn btn-sm">+ Nova OS</a>
    </div>
</div>

<div class="grid-split">
    <section class="ficha" aria-labelledby="sec-dados-cli">
        <div class="sec-title">
            <h2 id="sec-dados-cli">Dados cadastrais</h2>
        </div>
        <form method="POST" action="{{ route('clientes.update', $cliente) }}" class="stack">
            @csrf
            @method('PUT')
            <div class="campo" style="margin:0">
                <label for="nome">Nome</label>
                <input id="nome" name="nome" type="text" class="input" value="{{ old('nome', $cliente->nome) }}" required>
            </div>
            <div class="campo" style="margin:0">
                <label for="whatsapp">WhatsApp</label>
                <input id="whatsapp" name="whatsapp" type="text" class="input mono" value="{{ old('whatsapp', $cliente->whatsapp) }}">
            </div>
            <div class="campo" style="margin:0">
                <label for="cpf_cnpj">CPF / CNPJ</label>
                <input id="cpf_cnpj" name="cpf_cnpj" type="text" class="input mono" value="{{ old('cpf_cnpj', $cliente->cpf_cnpj) }}">
            </div>
            <div class="campo" style="margin:0">
                <label for="email">E-mail</label>
                <input id="email" name="email" type="email" class="input" value="{{ old('email', $cliente->email) }}">
            </div>
            <div>
                <button type="submit" class="btn btn-ink btn-sm">Salvar alterações</button>
            </div>
        </form>
    </section>

    <section class="ficha" aria-labelledby="sec-historico-imei">
        <div class="sec-title">
            <h2 id="sec-historico-imei">
                Histórico por aparelho (IMEI / Série)
                <span class="info">
                    <button type="button" class="info-btn" aria-expanded="false" aria-label="Sobre o histórico por IMEI"><span aria-hidden="true">i</span></button>
                    <span class="popover" hidden>
                        As ordens de serviço do cliente são agrupadas automaticamente pelo <strong>IMEI ou número de série</strong> do aparelho, facilitando ver retornos e histórico de consertos.
                    </span>
                </span>
            </h2>
            <span class="mono muted" style="font-size:12px">{{ $aparelhosAgrupados->count() }} aparelho(s) · {{ $cliente->ordensServico->count() }} OS</span>
        </div>

        <div class="stack">
            @forelse($aparelhosAgrupados as $ap)
                <div class="ficha" style="padding:16px;background:var(--bg)">
                    <div class="ficha-topo">
                        <strong>
                            {{ trim($ap['marca'].' '.$ap['modelo']) ?: $ap['tipo'] }}
                            <span class="muted" style="font-weight:400">({{ $ap['tipo'] }}@if($ap['cor']) · {{ $ap['cor'] }}@endif)</span>
                        </strong>
                        <span class="selo st-aberto">
                            {{ $ap['serie_imei'] ? 'IMEI/SÉRIE '.$ap['serie_imei'] : 'SEM SÉRIE' }}
                        </span>
                    </div>

                    <ul class="timeline" style="margin-top:12px">
                        @foreach($ap['ordens'] as $idx => $os)
                            @php $orc = $os->ultimaVersaoOrcamento(); @endphp
                            <li class="{{ $idx === 0 ? 'atual' : '' }}">
                                <div class="tl-head">
                                    <a href="{{ route('os.show', $os) }}" class="mono">{{ $os->numeroFormatado() }}</a>
                                    <span class="selo st-{{ $os->status }}">
                                        @if(StatusOS::numero($os->status) !== 'XX')<span class="st-num">{{ StatusOS::numero($os->status) }}</span>@endif
                                        {{ StatusOS::labelCurta($os->status) }}
                                    </span>
                                    @if($orc)
                                        <span class="mono" style="margin-left:auto">R$&nbsp;{{ number_format($orc->total_centavos / 100, 2, ',', '.') }}</span>
                                    @endif
                                </div>
                                <div class="tl-meta">{{ $os->created_at->format('d/m/Y') }}</div>
                                <div class="tl-nota">{{ $os->defeito_relatado }}</div>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @empty
                <p class="muted">Nenhuma ordem de serviço registrada para este cliente.</p>
            @endforelse
        </div>
    </section>
</div>
@endsection
