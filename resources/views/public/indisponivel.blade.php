@extends('layouts.publico', ['emissor' => $loja?->nome, 'title' => __('Link unavailable'), 'semIndice' => true])

@section('content')
<section class="painel">
    <h1>{{ $status === 429 ? __('Too many attempts') : __('Link unavailable') }}</h1>
    <p>
        @if($status === 429)
            {{ __('Wait 15 minutes before trying again.') }}
        @elseif($status === 410)
            {{ __('This link has expired. Ask the workshop for a new one.') }}
        @else
            {{ __('This link is not valid. Ask the workshop for a new one.') }}
        @endif
    </p>
    @if($loja)
        <dl class="fatos">
            <div><dt>{{ __('Issued by') }}</dt><dd>{{ $loja->nome }}</dd></div>
            @if($loja->telefone_whatsapp)
                <div><dt>{{ __('Contact') }}</dt><dd>{{ \App\Support\Formato::telefone($loja->telefone_whatsapp) }}</dd></div>
            @endif
        </dl>
    @endif
</section>
@endsection
