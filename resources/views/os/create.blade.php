@extends('layouts.app')

@section('content')
<div class="page-head">
    <div>
        <div class="eyebrow"><a href="{{ route('os.index') }}" style="color:inherit">Quadro</a> / Abertura de ficha</div>
        <h1>Nova OS</h1>
        <p class="page-lead">Abertura rápida em 4 passos: cliente, aparelho, defeito/estado e fotos de entrada.</p>
    </div>
</div>

<form method="POST" action="{{ route('os.store') }}" enctype="multipart/form-data" class="ficha"
      x-data="{
        passo: 1,
        total: 4,
        erros: {},
        titulos: {1:'Cliente',2:'Aparelho',3:'Defeito e estado',4:'Fotos'},
        validarPasso(p) {
            this.erros = {};
            const el = this.$refs['passo'+p];
            if (!el) return true;
            const campos = [...el.querySelectorAll('input, select, textarea')];
            let ok = true;
            for (const c of campos) {
                if (!c.checkValidity()) {
                    this.erros[c.id || c.name] = c.validationMessage || 'Revise este campo.';
                    c.reportValidity();
                    c.focus();
                    ok = false;
                    break;
                }
            }
            return ok;
        },
        proximo() { if (this.validarPasso(this.passo)) this.passo = Math.min(this.total, this.passo + 1); },
        voltar() { this.passo = Math.max(1, this.passo - 1); },
        ir(p) { if (p < this.passo) { this.passo = p; return; } if (this.validarPasso(this.passo)) this.passo = p; }
      }">
    @csrf

    <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;flex-wrap:wrap;margin-bottom:12px">
        <p class="eyebrow" style="margin:0">Passo <span x-text="passo">1</span> de <span x-text="total">4</span></p>
        <span class="mono muted" style="font-size:12px" x-text="titulos[passo]">Cliente</span>
    </div>

    <div class="stepper" role="group" aria-label="Passos da abertura de OS">
        <template x-for="n in total" :key="n">
            <button type="button" class="step-btn"
                @click="ir(n)"
                :class="{ 'atual': passo === n, 'feito': n < passo }"
                :aria-current="passo === n ? 'step' : 'false'">
                <span class="sn" x-text="'0' + n"></span>
                <span x-text="titulos[n]"></span>
            </button>
        </template>
    </div>

    <div x-ref="passo1" x-show="passo === 1" class="panel-reveal">
        <fieldset style="border:0; padding:0; margin:0;">
            <legend class="section-title">1. Cliente</legend>

            <div class="campo">
                <label for="cliente_id">Cliente existente (opcional)</label>
                @php
                    $clientesOpcoes = ['' => 'Novo cliente'];
                    foreach ($clientes as $cliente) { $clientesOpcoes[$cliente->id] = $cliente->nome.' — '.$cliente->whatsapp; }
                @endphp
                <x-combobox name="cliente_id" id="cliente_id" label="Cliente existente (opcional)" :options="$clientesOpcoes" :value="old('cliente_id')" :search="true" />
                <p class="field-hint">Selecione um cliente já cadastrado ou preencha os dados abaixo.</p>
            </div>

            <hr class="picote">

            <div class="campo">
                <label for="cliente_nome">Nome do cliente</label>
                <input id="cliente_nome" name="cliente_nome" type="text" class="input" value="{{ old('cliente_nome') }}" autocomplete="name">
            </div>

            <div class="grid-2">
                <div class="campo">
                    <label for="cliente_whatsapp">WhatsApp</label>
                    <input id="cliente_whatsapp" name="cliente_whatsapp" type="text" class="input mono" value="{{ old('cliente_whatsapp') }}" placeholder="(11) 99999-9999" inputmode="tel">
                </div>
                <div class="campo">
                    <label for="cliente_email">E-mail (opcional)</label>
                    <input id="cliente_email" name="cliente_email" type="email" class="input" value="{{ old('cliente_email') }}" autocomplete="email">
                </div>
            </div>
        </fieldset>
    </div>

    <div x-ref="passo2" x-show="passo === 2" x-cloak class="panel-reveal">
        <fieldset style="border:0; padding:0; margin:0;">
            <legend class="section-title">2. Aparelho</legend>
            <div class="grid-2">
                <div class="campo">
                    <label for="tipo">Tipo</label>
                    <input id="tipo" name="tipo" type="text" class="input" value="{{ old('tipo') }}" required placeholder="Celular, notebook, TV...">
                </div>
                <div class="campo">
                    <label for="marca">Marca</label>
                    <input id="marca" name="marca" type="text" class="input" value="{{ old('marca') }}">
                </div>
                <div class="campo">
                    <label for="modelo">Modelo</label>
                    <input id="modelo" name="modelo" type="text" class="input" value="{{ old('modelo') }}">
                </div>
                <div class="campo">
                    <label for="serie_imei">Série / IMEI</label>
                    <input id="serie_imei" name="serie_imei" type="text" class="input mono" value="{{ old('serie_imei') }}">
                </div>
                <div class="campo">
                    <label for="cor">Cor</label>
                    <input id="cor" name="cor" type="text" class="input" value="{{ old('cor') }}">
                </div>
            </div>
            <div class="campo">
                <label for="acessorios">Acessórios entregues</label>
                <textarea id="acessorios" name="acessorios" class="textarea" rows="2">{{ old('acessorios') }}</textarea>
            </div>
        </fieldset>
    </div>

    <div x-ref="passo3" x-show="passo === 3" x-cloak class="panel-reveal">
        <fieldset style="border:0; padding:0; margin:0;">
            <legend class="section-title">3. Defeito e estado</legend>
            <div class="campo">
                <label for="defeito_relatado">Defeito relatado</label>
                <textarea id="defeito_relatado" name="defeito_relatado" class="textarea" rows="3" required>{{ old('defeito_relatado') }}</textarea>
            </div>

            <p class="field-label" style="margin-bottom:8px;">Checklist de estado de entrada</p>
            <div class="check-grid" style="margin-bottom:16px;">
                @foreach($checklistOpcoes as $chave => $label)
                    <label class="check-item">
                        <input type="checkbox" name="checklist_estado[{{ $chave }}]" value="1" @checked(old("checklist_estado.$chave"))>
                        <span>{{ $label }}</span>
                    </label>
                @endforeach
            </div>

            <label class="check-item" style="margin-bottom:16px;">
                <input type="checkbox" name="informou_senha" value="1" @checked(old('informou_senha'))>
                <span>Cliente informou senha/padrão (nunca armazenada)</span>
            </label>

            <div class="grid-2">
                <div class="campo">
                    <label for="prioridade">Prioridade</label>
                    <x-combobox name="prioridade" id="prioridade" label="Prioridade" :options="['normal' => 'Normal', 'urgente' => 'Urgente']" :value="old('prioridade', 'normal')" />
                </div>
                <div class="campo">
                    <label for="tecnico_id">Técnico responsável</label>
                    @php
                        $tecnicosOpcoes = ['' => 'Sem técnico definido'];
                        foreach ($tecnicos as $t) { $tecnicosOpcoes[$t->id] = $t->name; }
                    @endphp
                    <x-combobox name="tecnico_id" id="tecnico_id" label="Técnico responsável" :options="$tecnicosOpcoes" :value="old('tecnico_id')" :search="true" />
                </div>
                <div class="campo">
                    <label for="prazo_estimado">Prazo estimado</label>
                    <input id="prazo_estimado" name="prazo_estimado" type="text" inputmode="numeric" autocomplete="off" placeholder="dd/mm/aaaa" data-date-br class="input mono" value="{{ old('prazo_estimado') }}">
                </div>
                <div class="campo">
                    <label for="garantia_dias">Garantia (dias)</label>
                    <input id="garantia_dias" name="garantia_dias" type="number" class="input mono" min="0" max="3650" value="{{ old('garantia_dias') }}">
                </div>
            </div>

            <div class="grid-2">
                <div class="campo">
                    <label for="observacoes_internas">Observações internas (só equipe)</label>
                    <textarea id="observacoes_internas" name="observacoes_internas" class="textarea" rows="2">{{ old('observacoes_internas') }}</textarea>
                </div>
                <div class="campo">
                    <label for="mensagem_ao_cliente">Mensagem ao cliente (pública)</label>
                    <textarea id="mensagem_ao_cliente" name="mensagem_ao_cliente" class="textarea" rows="2">{{ old('mensagem_ao_cliente') }}</textarea>
                </div>
            </div>
        </fieldset>
    </div>

    <div x-ref="passo4" x-show="passo === 4" x-cloak class="panel-reveal">
        <fieldset style="border:0; padding:0; margin:0;">
            <legend class="section-title">4. Fotos de entrada</legend>
            <div class="campo">
                <label for="fotos">Fotos do aparelho</label>
                <input id="fotos" name="fotos[]" type="file" class="input" accept="image/jpeg,image/png,image/webp" multiple>
                <p class="field-hint">Até 4 fotos (JPG, PNG ou WEBP, até 2 MB cada). Acesso exclusivo autenticado.</p>
            </div>
        </fieldset>
    </div>

    <div class="cluster" style="justify-content:space-between; margin-top:22px; border-top:1px dashed var(--line-strong); padding-top:16px;">
        <button type="button" class="btn btn-sec" @click="voltar()" x-show="passo > 1" x-cloak>Voltar</button>
        <span x-show="passo === 1" aria-hidden="true"></span>
        <div class="cluster">
            <button type="button" class="btn" @click="proximo()" x-show="passo < total">Próximo</button>
            <button type="submit" class="btn" x-show="passo === total" x-cloak>Abrir OS</button>
        </div>
    </div>
</form>
@endsection
