@extends('layouts.app')
@section('content')
<div>
    <h1>Convite expirado</h1>
    <p>Este convite para {{ $convite->loja->nome }} expirou. Peça ao dono da loja para enviar um novo convite.</p>
</div>
@endsection
