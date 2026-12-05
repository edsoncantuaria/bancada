@extends('layouts.app')
@section('content')
<div class="container-page">
    <p style="margin:16px 0 0;"><a class="nav-link" href="{{ route('painel') }}" style="padding-left:0;">&larr; Voltar ao painel</a></p>

    <div class="page-header">
        <div>
            <p class="eyebrow">Ordem de serviço</p>
            <h1 class="page-title">Nova OS</h1>
        </div>
    </div>

    <form method="POST" action="{{ route('os.store') }}" enctype="multipart/form-data" class="ficha ficha-pad"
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

        <div style="margin-bottom:20px;">
            <div style="display:flex; justify-content:space-between; gap:8px; align-items:center; margin-bottom:8px; flex-wrap:wrap;">
                <p class="eyebrow" style="margin:0;">Passo <span x-text="passo"></span> de <span x-text="total"></span></p>
                <p class="muted" style="margin:0; font-size:0.9rem;" x-text="titulos[passo]"></p>
            </div>
            <div style="display:grid; grid-template-columns: repeat(4, 1fr); gap:6px;" aria-label="Progresso">
                <template x-for="n in total" :key="n">
                    <button type="button" @click="ir(n)"
                        :aria-label="'Ir para passo ' + n + ': ' + titulos[n]"
                        :aria-current="passo === n ? 'step' : null"
                        style="height:6px; border:0; border-radius:2px; padding:0; cursor:pointer;"
                        :style="n <= passo ? 'background: var(--copper);' : 'background: var(--hairline);'"></button>
                </template>
            </div>
            <ol style="display:flex; gap:8px; list-style:none; padding:0; margin:10px 0 0; flex-wrap:wrap;">
                <template x-for="n in total" :key="'l'+n">
                    <li>
                        <button type="button" @click="ir(n)" class="btn btn-sm" :class="passo === n ? 'btn-primary' : 'btn-secondary'" style="min-height:32px;">
                            <span class="mono" style="font-size:0.75rem;" x-text="n"></span>
                            <span x-text="titulos[n]"></span>
                        </button>
                    </li>
                </template>
            </ol>
        </div>

        <div x-ref="passo1" x-show="passo === 1">
            <fieldset style="border:0; padding:0; margin:0;">
                <legend class="section-title">1. Cliente</legend>

                <div class="field">
                    <label for="cliente_id">Cliente existente (opcional)</label>
                    <select id="cliente_id" name="cliente_id">
                        <option value="">Novo cliente</option>
                        @foreach($clientes as $cliente)
                            <option value="{{ $cliente->id }}" @selected(old('cliente_id') == $cliente->id)>{{ $cliente->nome }} — {{ $cliente->whatsapp }}</option>
                        @endforeach
                    </select>
                    <p class="field-hint">Selecione um cliente já cadastrado ou preencha os dados abaixo.</p>
                </div>

                <hr class="picote">
                <p class="eyebrow">Novo cliente</p>

                <div class="field">
                    <label for="cliente_nome">Nome do cliente</label>
                    <input id="cliente_nome" name="cliente_nome" type="text" value="{{ old('cliente_nome') }}" autocomplete="name">
                </div>

                <div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap:12px;">
                    <div class="field">
                        <label for="cliente_whatsapp">WhatsApp</label>
                        <input id="cliente_whatsapp" name="cliente_whatsapp" type="text" value="{{ old('cliente_whatsapp') }}" placeholder="(11) 99999-9999" inputmode="tel">
                    </div>
                    <div class="field">
                        <label for="cliente_email">E-mail (opcional)</label>
                        <input id="cliente_email" name="cliente_email" type="email" value="{{ old('cliente_email') }}" autocomplete="email">
                    </div>
                </div>
            </fieldset>
        </div>

        <div x-ref="passo2" x-show="passo === 2" x-cloak>
            <fieldset style="border:0; padding:0; margin:0;">
                <legend class="section-title">2. Aparelho</legend>
                <div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap:12px;">
                    <div class="field">
                        <label for="tipo">Tipo</label>
                        <input id="tipo" name="tipo" type="text" value="{{ old('tipo') }}" required placeholder="Celular, notebook, TV...">
                    </div>
                    <div class="field">
                        <label for="marca">Marca</label>
                        <input id="marca" name="marca" type="text" value="{{ old('marca') }}">
                    </div>
                    <div class="field">
                        <label for="modelo">Modelo</label>
                        <input id="modelo" name="modelo" type="text" value="{{ old('modelo') }}">
                    </div>
                    <div class="field">
                        <label for="serie_imei">Série / IMEI</label>
                        <input id="serie_imei" name="serie_imei" type="text" value="{{ old('serie_imei') }}">
                    </div>
                    <div class="field">
                        <label for="cor">Cor</label>
                        <input id="cor" name="cor" type="text" value="{{ old('cor') }}">
                    </div>
                </div>
                <div class="field">
                    <label for="acessorios">Acessórios entregues</label>
                    <textarea id="acessorios" name="acessorios" rows="2">{{ old('acessorios') }}</textarea>
                </div>
            </fieldset>
        </div>

        <div x-ref="passo3" x-show="passo === 3" x-cloak>
            <fieldset style="border:0; padding:0; margin:0;">
                <legend class="section-title">3. Defeito e estado</legend>
                <div class="field">
                    <label for="defeito_relatado">Defeito relatado</label>
                    <textarea id="defeito_relatado" name="defeito_relatado" rows="4" required>{{ old('defeito_relatado') }}</textarea>
                </div>

                <p class="field-label" style="margin-bottom:8px;">Checklist de estado de entrada</p>
                <div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 8px; margin-bottom:16px;">
                    @foreach($checklistOpcoes as $chave => $label)
                        <label style="display:flex; gap:8px; align-items:flex-start; min-height:44px;">
                            <input type="checkbox" name="checklist_estado[{{ $chave }}]" value="1" @checked(old("checklist_estado.$chave")) style="width:20px; min-height:20px; margin-top:2px;">
                            <span>{{ $label }}</span>
                        </label>
                    @endforeach
                </div>

                <label style="display:flex; gap:8px; align-items:flex-start; min-height:44px; margin-bottom:16px;">
                    <input type="checkbox" name="informou_senha" value="1" @checked(old('informou_senha')) style="width:20px; min-height:20px; margin-top:2px;">
                    <span>Cliente informou senha/padrão (não será registrada)</span>
                </label>

                <div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap:12px;">
                    <div class="field">
                        <label for="prioridade">Prioridade</label>
                        <select id="prioridade" name="prioridade">
                            <option value="normal" @selected(old('prioridade','normal')==='normal')>Normal</option>
                            <option value="urgente" @selected(old('prioridade')==='urgente')>Urgente</option>
                        </select>
                    </div>
                    <div class="field">
                        <label for="tecnico_id">Técnico responsável</label>
                        <select id="tecnico_id" name="tecnico_id">
                            <option value="">Sem técnico definido</option>
                            @foreach($tecnicos as $t)
                                <option value="{{ $t->id }}" @selected(old('tecnico_id') == $t->id)>{{ $t->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="field">
                        <label for="prazo_estimado">Prazo estimado</label>
                        <input id="prazo_estimado" name="prazo_estimado" type="date" value="{{ old('prazo_estimado') }}">
                    </div>
                    <div class="field">
                        <label for="garantia_dias">Garantia (dias)</label>
                        <input id="garantia_dias" name="garantia_dias" type="number" min="0" max="3650" value="{{ old('garantia_dias') }}">
                    </div>
                </div>

                <div class="field">
                    <label for="observacoes_internas">Observações internas (não vão ao cliente)</label>
                    <textarea id="observacoes_internas" name="observacoes_internas" rows="3">{{ old('observacoes_internas') }}</textarea>
                </div>
                <div class="field">
                    <label for="mensagem_ao_cliente">Mensagem ao cliente</label>
                    <textarea id="mensagem_ao_cliente" name="mensagem_ao_cliente" rows="2">{{ old('mensagem_ao_cliente') }}</textarea>
                </div>
            </fieldset>
        </div>

        <div x-ref="passo4" x-show="passo === 4" x-cloak>
            <fieldset style="border:0; padding:0; margin:0;">
                <legend class="section-title">4. Fotos</legend>
                <div class="field">
                    <label for="fotos">Fotos do aparelho</label>
                    <input id="fotos" name="fotos[]" type="file" accept="image/jpeg,image/png,image/webp" multiple>
                    <p class="field-hint">Até 4 fotos. JPG, PNG ou WEBP, até 2 MB cada. Opcional.</p>
                </div>
            </fieldset>
        </div>

        <div class="cluster" style="justify-content:space-between; margin-top:24px; border-top:1px solid var(--hairline); padding-top:16px;">
            <button type="button" class="btn btn-secondary" @click="voltar()" x-show="passo > 1" x-cloak>Voltar</button>
            <span x-show="passo === 1" aria-hidden="true"></span>
            <div class="cluster">
                <button type="button" class="btn btn-primary" @click="proximo()" x-show="passo < total">Próximo</button>
                <button type="submit" class="btn btn-primary" x-show="passo === total" x-cloak>Abrir OS</button>
            </div>
        </div>
    </form>
</div>
@endsection
