@extends('layouts.app')
@section('content')
<div class="container-page" style="padding:48px 0;">
    <div class="ficha ficha-pad" style="max-width:560px;">
        <p class="eyebrow">Erro 429</p>
        <h1 class="page-title" style="font-size:1.8rem;">Muitas tentativas.</h1>
        <p class="muted" style="margin:12px 0 20px;">Aguarde um momento antes de tentar novamente.</p>
        <a class="btn btn-primary" href="{{ url('/') }}">Voltar ao início</a>
    </div>
</div>
@endsection
