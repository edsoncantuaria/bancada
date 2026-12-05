@extends('layouts.app')
@section('content')
<div>
    <h1>Nova OS</h1>
    <form method="POST" action="{{ route('os.store') }}" enctype="multipart/form-data">
        @csrf

        <fieldset>
            <legend>1. Cliente</legend>
            <label for="cliente_id">Cliente existente (opcional)</label>
            <select id="cliente_id" name="cliente_id">
                <option value="">Novo cliente</option>
                @foreach($clientes as $cliente)
                    <option value="{{ $cliente->id }}" @selected(old('cliente_id') == $cliente->id)>{{ $cliente->nome }} — {{ $cliente->whatsapp }}</option>
                @endforeach
            </select>

            <p>Ou cadastre um novo cliente:</p>
            <label for="cliente_nome">Nome do cliente</label>
            <input id="cliente_nome" name="cliente_nome" type="text" value="{{ old('cliente_nome') }}">

            <label for="cliente_whatsapp">WhatsApp</label>
            <input id="cliente_whatsapp" name="cliente_whatsapp" type="text" value="{{ old('cliente_whatsapp') }}" placeholder="(11) 99999-9999">

            <label for="cliente_email">E-mail (opcional)</label>
            <input id="cliente_email" name="cliente_email" type="email" value="{{ old('cliente_email') }}">
        </fieldset>

        <fieldset>
            <legend>2. Aparelho</legend>
            <label for="tipo">Tipo</label>
            <input id="tipo" name="tipo" type="text" value="{{ old('tipo') }}" required placeholder="Celular, notebook, TV...">

            <label for="marca">Marca</label>
            <input id="marca" name="marca" type="text" value="{{ old('marca') }}">

            <label for="modelo">Modelo</label>
            <input id="modelo" name="modelo" type="text" value="{{ old('modelo') }}">

            <label for="serie_imei">Série / IMEI</label>
            <input id="serie_imei" name="serie_imei" type="text" value="{{ old('serie_imei') }}">

            <label for="cor">Cor</label>
            <input id="cor" name="cor" type="text" value="{{ old('cor') }}">

            <label for="acessorios">Acessórios entregues</label>
            <textarea id="acessorios" name="acessorios" rows="2">{{ old('acessorios') }}</textarea>
        </fieldset>

        <fieldset>
            <legend>3. Defeito e estado</legend>
            <label for="defeito_relatado">Defeito relatado</label>
            <textarea id="defeito_relatado" name="defeito_relatado" rows="4" required>{{ old('defeito_relatado') }}</textarea>

            <p>Checklist de estado de entrada</p>
            @foreach($checklistOpcoes as $chave => $label)
                <label>
                    <input type="checkbox" name="checklist_estado[{{ $chave }}]" value="1" @checked(old("checklist_estado.$chave"))>
                    {{ $label }}
                </label>
            @endforeach

            <label>
                <input type="checkbox" name="informou_senha" value="1" @checked(old('informou_senha'))>
                Cliente informou senha/padrão (não será registrada)
            </label>

            <label for="prioridade">Prioridade</label>
            <select id="prioridade" name="prioridade">
                <option value="normal" @selected(old('prioridade','normal')==='normal')>Normal</option>
                <option value="urgente" @selected(old('prioridade')==='urgente')>Urgente</option>
            </select>

            <label for="tecnico_id">Técnico responsável</label>
            <select id="tecnico_id" name="tecnico_id">
                <option value="">Sem técnico definido</option>
                @foreach($tecnicos as $t)
                    <option value="{{ $t->id }}" @selected(old('tecnico_id') == $t->id)>{{ $t->name }}</option>
                @endforeach
            </select>

            <label for="prazo_estimado">Prazo estimado</label>
            <input id="prazo_estimado" name="prazo_estimado" type="date" value="{{ old('prazo_estimado') }}">

            <label for="garantia_dias">Garantia (dias)</label>
            <input id="garantia_dias" name="garantia_dias" type="number" min="0" max="3650" value="{{ old('garantia_dias') }}">

            <label for="observacoes_internas">Observações internas (não vão ao cliente)</label>
            <textarea id="observacoes_internas" name="observacoes_internas" rows="3">{{ old('observacoes_internas') }}</textarea>

            <label for="mensagem_ao_cliente">Mensagem ao cliente</label>
            <textarea id="mensagem_ao_cliente" name="mensagem_ao_cliente" rows="2">{{ old('mensagem_ao_cliente') }}</textarea>
        </fieldset>

        <fieldset>
            <legend>4. Fotos (até 4)</legend>
            <label for="fotos">Fotos do aparelho</label>
            <input id="fotos" name="fotos[]" type="file" accept="image/jpeg,image/png,image/webp" multiple>
        </fieldset>

        <button type="submit">Abrir OS</button>
    </form>
</div>
@endsection
