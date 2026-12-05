@extends('layouts.app')
@section('content')
<div class="container-page">
    <p style="margin:16px 0 0;"><a class="nav-link" href="{{ route('clientes.index') }}" style="padding-left:0;">&larr; Voltar para clientes</a></p>
    <div class="page-header">
        <div>
            <p class="eyebrow">Cliente</p>
            <h1 class="page-title">{{ $cliente->nome }}</h1>
        </div>
    </div>

    <div class="stack">
        <form method="POST" action="{{ route('clientes.update', $cliente) }}" class="ficha ficha-pad stack">
            @csrf
            @method('PUT')
            <div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap:12px;">
                <div class="field" style="margin:0;"><label for="nome">Nome</label><input id="nome" name="nome" type="text" value="{{ old('nome', $cliente->nome) }}" required></div>
                <div class="field" style="margin:0;"><label for="cpf_cnpj">CPF/CNPJ</label><input id="cpf_cnpj" name="cpf_cnpj" type="text" value="{{ old('cpf_cnpj', $cliente->cpf_cnpj) }}"></div>
                <div class="field" style="margin:0;"><label for="whatsapp">WhatsApp</label><input id="whatsapp" name="whatsapp" type="text" value="{{ old('whatsapp', $cliente->whatsapp) }}"></div>
                <div class="field" style="margin:0;"><label for="email">E-mail</label><input id="email" name="email" type="email" value="{{ old('email', $cliente->email) }}"></div>
            </div>
            <div><button type="submit" class="btn btn-primary">Salvar</button></div>
        </form>

        <section class="ficha ficha-pad" aria-labelledby="sec-historico">
            <h2 id="sec-historico" class="section-title">Histórico de OS</h2>
            @if($cliente->ordensServico->isEmpty())
                <p class="muted" style="margin:0;">Nenhuma OS para este cliente.</p>
            @else
                <ul style="list-style:none; padding:0; margin:0; display:grid; gap:8px;">
                    @foreach($cliente->ordensServico as $os)
                        <li style="padding:10px 0; border-bottom:1px solid var(--hairline); display:flex; gap:10px; flex-wrap:wrap; align-items:baseline;">
                            <a class="mono" href="{{ route('os.show', $os) }}">{{ $os->numeroFormatado() }}</a>
                            <span>{{ $os->aparelho->descricaoCurta() ?: 'Aparelho' }}</span>
                            <span class="stamp stamp-{{ $os->status }}">{{ $os->statusLabel() }}</span>
                            <span class="muted" style="font-size:0.85rem;">{{ $os->created_at->format('d/m/Y') }}</span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    </div>
</div>
@endsection
