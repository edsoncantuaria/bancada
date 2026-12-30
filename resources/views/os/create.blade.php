@extends('layouts.app', ['title' => __('New service order')])

@section('content')
@php
    $porCampo = ['cliente_id' => 1, 'cliente_nome' => 1, 'cliente_whatsapp' => 1, 'cliente_email' => 1, 'tipo' => 2, 'marca' => 2, 'modelo' => 2, 'serie_imei' => 2, 'cor' => 2, 'acessorios' => 2, 'fotos' => 4, 'fotos.0' => 4];
    $passoInicial = $errors->any() ? min(array_map(fn ($campo) => $porCampo[$campo] ?? 3, $errors->keys())) : 1;
@endphp
<div class="page-head">
    <h1>{{ __('New service order') }}</h1>
</div>

<div class="assistente" x-data="novaOS(@js($passoInicial))">
<form method="POST" action="{{ route('os.store') }}" enctype="multipart/form-data" class="painel" novalidate @input="resumir()" @change="resumir()">
    @csrf
    <p class="muted">{{ __('Step') }} <span x-text="passo">{{ $passoInicial }}</span> {{ __('of 4') }}</p>
    <div class="stepper" role="group" aria-label="{{ __('Order opening steps') }}">
        @foreach([__('Customer'), __('Device'), __('Issue and condition'), __('Photos')] as $i => $titulo)
            <button type="button" class="step-btn" @click="ir({{ $i + 1 }})" :class="{ 'atual': passo === {{ $i + 1 }}, 'feito': passo > {{ $i + 1 }} }" :aria-current="passo === {{ $i + 1 }} ? 'step' : false">{{ $titulo }}</button>
        @endforeach
    </div>

    <fieldset x-ref="passo1" x-show="passo === 1" class="passo">
        <legend>{{ __('Customer') }}</legend>
        <div class="campo">
            <span class="rotulo">{{ __('Existing customer (optional)') }}</span>
            @php
                $clientesOpcoes = ['' => __('New customer')];
                foreach ($clientes as $cliente) { $clientesOpcoes[$cliente->id] = $cliente->nome.($cliente->whatsapp ? ' — '.\App\Support\Formato::telefone($cliente->whatsapp) : ''); }
            @endphp
            <x-combobox name="cliente_id" id="cliente_id" :label="__('Existing customer (optional)')" :options="$clientesOpcoes" :value="old('cliente_id')" :search="true" />
        </div>
        <div class="campo">
            <label for="cliente_nome">{{ __('Customer name') }}</label>
            <input id="cliente_nome" name="cliente_nome" type="text" class="input" value="{{ old('cliente_nome') }}" autocomplete="name">
        </div>
        <div class="grid-2">
            <div class="campo">
                <label for="cliente_whatsapp">WhatsApp</label>
                <input id="cliente_whatsapp" name="cliente_whatsapp" type="tel" class="input mono" data-mask="phone" value="{{ old('cliente_whatsapp') }}" placeholder="(11) 91234-5678">
            </div>
            <div class="campo">
                <label for="cliente_email">{{ __('E-mail (optional)') }}</label>
                <input id="cliente_email" name="cliente_email" type="email" class="input" value="{{ old('cliente_email') }}" autocomplete="email">
            </div>
        </div>
    </fieldset>

    <fieldset x-ref="passo2" x-show="passo === 2" x-cloak class="passo">
        <legend>{{ __('Device') }}</legend>
        <div class="grid-2">
            <div class="campo">
                <label for="tipo">{{ __('Type') }}</label>
                <input id="tipo" name="tipo" type="text" class="input" value="{{ old('tipo') }}" required placeholder="{{ __('Phone, laptop, TV…') }}">
            </div>
            <div class="campo">
                <label for="marca">{{ __('Brand') }}</label>
                <input id="marca" name="marca" type="text" class="input" value="{{ old('marca') }}">
            </div>
            <div class="campo">
                <label for="modelo">{{ __('Model') }}</label>
                <input id="modelo" name="modelo" type="text" class="input" value="{{ old('modelo') }}">
            </div>
            <div class="campo">
                <label for="serie_imei">{{ __('Serial / IMEI') }}</label>
                <input id="serie_imei" name="serie_imei" type="text" class="input mono" value="{{ old('serie_imei') }}">
            </div>
            <div class="campo">
                <label for="cor">{{ __('Colour') }}</label>
                <input id="cor" name="cor" type="text" class="input" value="{{ old('cor') }}">
            </div>
        </div>
        <div class="campo">
            <label for="acessorios">{{ __('Accessories left with the device') }}</label>
            <textarea id="acessorios" name="acessorios" class="textarea" rows="2">{{ old('acessorios') }}</textarea>
        </div>
    </fieldset>

    <fieldset x-ref="passo3" x-show="passo === 3" x-cloak class="passo">
        <legend>{{ __('Issue and condition') }}</legend>
        <div class="campo">
            <label for="defeito_relatado">{{ __('Reported issue') }}</label>
            <textarea id="defeito_relatado" name="defeito_relatado" class="textarea" rows="3" required>{{ old('defeito_relatado') }}</textarea>
        </div>
        <p class="rotulo">{{ __('Condition at intake') }}</p>
        <div class="check-grid">
            @foreach($checklistOpcoes as $chave => $label)
                <label class="check-item">
                    <input type="checkbox" name="checklist_estado[{{ $chave }}]" value="1" @checked(old("checklist_estado.$chave"))>
                    <span>{{ __($label) }}</span>
                </label>
            @endforeach
        </div>
        <label class="check-item">
            <input type="checkbox" name="informou_senha" value="1" @checked(old('informou_senha'))>
            <span>{{ __('Customer gave the passcode (never stored)') }}</span>
        </label>
        <div class="grid-2">
            <div class="campo">
                <span class="rotulo">{{ __('Priority') }}</span>
                <x-combobox name="prioridade" id="prioridade" :label="__('Priority')" :options="['normal' => __('Normal'), 'urgente' => __('Urgent')]" :value="old('prioridade', 'normal')" />
            </div>
            <div class="campo">
                <span class="rotulo">{{ __('Technician in charge') }}</span>
                @php
                    $tecnicosOpcoes = ['' => __('Not assigned yet')];
                    foreach ($tecnicos as $t) { $tecnicosOpcoes[$t->id] = $t->name; }
                @endphp
                <x-combobox name="tecnico_id" id="tecnico_id" :label="__('Technician in charge')" :options="$tecnicosOpcoes" :value="old('tecnico_id')" :search="true" />
            </div>
            <div class="campo">
                <label for="prazo_estimado">{{ __('Due date') }}</label>
                <input id="prazo_estimado" name="prazo_estimado" type="text" inputmode="numeric" autocomplete="off" placeholder="{{ __('dd/mm/yyyy') }}" data-date-br class="input mono" value="{{ old('prazo_estimado') }}">
            </div>
            <div class="campo">
                <label for="garantia_dias">{{ __('Warranty (days)') }}</label>
                <input id="garantia_dias" name="garantia_dias" type="number" class="input mono" min="0" max="3650" value="{{ old('garantia_dias') }}">
            </div>
        </div>
        <div class="grid-2">
            <div class="campo">
                <label for="observacoes_internas">{{ __('Internal notes (team only)') }}</label>
                <textarea id="observacoes_internas" name="observacoes_internas" class="textarea" rows="2">{{ old('observacoes_internas') }}</textarea>
            </div>
            <div class="campo">
                <label for="mensagem_ao_cliente">{{ __('Message to the customer (public)') }}</label>
                <textarea id="mensagem_ao_cliente" name="mensagem_ao_cliente" class="textarea" rows="2">{{ old('mensagem_ao_cliente') }}</textarea>
            </div>
        </div>
    </fieldset>

    <fieldset x-ref="passo4" x-show="passo === 4" x-cloak class="passo">
        <legend>{{ __('Photos') }}</legend>
        <x-arquivo name="fotos[]" id="fotos" :label="__('Device photos')" :multiple="true" :hint="__('Up to 4 photos (JPG, PNG or WEBP, 2 MB each). Visible only to the team.')" />
    </fieldset>

    <div class="assistente-acoes">
        <button type="button" class="btn btn-sec" @click="voltar()" x-show="passo > 1" x-cloak>{{ __('Back') }}</button>
        <span class="empurra"></span>
        <button type="button" class="btn" @click="proximo()" x-show="passo < 4">{{ __('Next') }}</button>
        <button type="submit" class="btn" x-show="passo === 4" x-cloak>{{ __('Open order') }}</button>
    </div>
</form>

<aside class="painel assistente-resumo" :class="{ 'no-ultimo': passo === 4 }" aria-labelledby="resumo-titulo">
    <h2 id="resumo-titulo">{{ __('Summary') }}</h2>
    <dl class="fatos">
        <div><dt>{{ __('Customer') }}</dt><dd x-text="resumo.cliente || '—'">—</dd></div>
        <div><dt>{{ __('Device') }}</dt><dd x-text="resumo.aparelho || '—'">—</dd></div>
        <div><dt>{{ __('Reported issue') }}</dt><dd x-text="resumo.defeito || '—'">—</dd></div>
        <div><dt>{{ __('Photos') }}</dt><dd class="mono" x-text="resumo.fotos">0</dd></div>
    </dl>
</aside>
</div>
@endsection
