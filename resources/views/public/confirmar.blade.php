@extends('layouts.publico', ['emissor' => $loja->nome, 'title' => $documento, 'semIndice' => true])

@section('content')
@php
    $pergunta = [
        'whatsapp' => __('Last 4 digits of the WhatsApp number on file'),
        'documento' => __('Last 4 digits of the CPF/CNPJ on file'),
        'pin' => __('6-digit PIN given by the workshop'),
        'email' => __('E-mail address that received the invitation'),
    ][$tipo];
@endphp
<section class="painel">
    <h1>{{ $documento }}</h1>
    <dl class="fatos">
        <div><dt>{{ __('Issued by') }}</dt><dd>{{ $loja->nome }}</dd></div>
        @if($loja->telefone_whatsapp)
            <div><dt>{{ __('Contact') }}</dt><dd>{{ \App\Support\Formato::telefone($loja->telefone_whatsapp) }}</dd></div>
        @endif
        @if($validade)
            <div><dt>{{ __('Valid until') }}</dt><dd class="mono">{{ $validade }}</dd></div>
        @endif
    </dl>
    <form method="POST" action="{{ $action }}">
        @csrf
        <div class="campo">
            <label for="codigo">{{ $pergunta }}</label>
            @if($tipo === 'email')
                <input id="codigo" name="codigo" type="email" class="input" required autocomplete="off">
            @else
                <input id="codigo" name="codigo" type="text" class="input mono" required inputmode="numeric" autocomplete="off"
                    pattern="\d{{ $tipo === 'pin' ? '{6}' : '{4}' }}" maxlength="{{ $tipo === 'pin' ? 6 : 4 }}">
            @endif
            <p class="field-hint">{{ __('This confirms who is opening the link.') }}</p>
        </div>
        <button type="submit" class="btn btn-block">{{ __('Confirm identity') }}</button>
    </form>
</section>
@endsection
