@extends('layouts.app')
@section('content')
<div>
    <p>Ordens de serviço para assistência técnica</p>
    <h1>A ficha da bancada, do balcão à entrega.</h1>
    <p>Receba o aparelho, registre o estado, envie o orçamento por link, acompanhe o conserto e entregue com termo e garantia. Tudo em português, no seu navegador.</p>
    <p>
        <a href="{{ route('register') }}">Criar minha conta</a>
        <a href="{{ route('login') }}">Entrar</a>
    </p>

    <h2>Como funciona</h2>
    <ol>
        <li><strong>Entrada.</strong> Cadastre o cliente, o aparelho e o checklist de estado. Gere o comprovante.</li>
        <li><strong>Orçamento.</strong> Monte o orçamento, envie o link e receba a aprovação pelo celular.</li>
        <li><strong>Conserto.</strong> Acompanhe o status na bancada, do diagnóstico à entrega.</li>
        <li><strong>Entrega.</strong> Registre o pagamento, entregue com termo e garantia.</li>
    </ol>

    <h2>O que a Bancada não faz</h2>
    <ul>
        <li>Não emite nota fiscal.</li>
        <li>Não cobra online.</li>
        <li>Não integra com ERP.</li>
    </ul>

    <p>Feita para assistência técnica de celular, informática, eletrodomésticos e oficinas leves.</p>
</div>
@endsection
