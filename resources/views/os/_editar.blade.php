<section class="ficha" aria-labelledby="sec-editar">
    <div x-data="{ aberto: false }">
        <button type="button" class="btn btn-sec btn-sm disclosure-btn" id="sec-editar" :aria-expanded="aberto" @click="aberto = !aberto">Editar dados da OS <x-icon name="chevron-down" /></button><div x-show="aberto" x-cloak>
        <form method="POST" action="{{ route('os.atualizar', $os) }}" class="stack" style="margin-top:14px">
            @csrf
            @method('PUT')
            <div class="grid-2">
                <div class="campo" style="margin:0">
                    <label for="ed-tipo">Tipo de aparelho</label>
                    <input id="ed-tipo" name="tipo" class="input" required maxlength="60" value="{{ old('tipo', $os->aparelho->tipo) }}">
                </div>
                <div class="campo" style="margin:0">
                    <label for="ed-marca">Marca</label>
                    <input id="ed-marca" name="marca" class="input" maxlength="80" value="{{ old('marca', $os->aparelho->marca) }}">
                </div>
                <div class="campo" style="margin:0">
                    <label for="ed-modelo">Modelo</label>
                    <input id="ed-modelo" name="modelo" class="input" maxlength="120" value="{{ old('modelo', $os->aparelho->modelo) }}">
                </div>
                <div class="campo" style="margin:0">
                    <label for="ed-serie">Série / IMEI</label>
                    <input id="ed-serie" name="serie_imei" class="input mono" maxlength="120" value="{{ old('serie_imei', $os->aparelho->serie_imei) }}">
                </div>
                <div class="campo" style="margin:0">
                    <label for="ed-acess">Acessórios</label>
                    <input id="ed-acess" name="acessorios" class="input" maxlength="500" value="{{ old('acessorios', $os->aparelho->acessorios) }}">
                </div>
                <div class="campo" style="margin:0">
                    <label for="ed-prazo">Prazo estimado</label>
                    <input id="ed-prazo" name="prazo_estimado" type="text" inputmode="numeric" autocomplete="off" placeholder="dd/mm/aaaa" data-date-br class="input mono" value="{{ old('prazo_estimado', $os->prazo_estimado?->format('d/m/Y')) }}">
                </div>
                <div class="campo" style="margin:0">
                    <label for="ed-prio">Prioridade</label>
                    <x-combobox name="prioridade" id="ed-prio" label="Prioridade" :options="['normal' => 'Normal', 'urgente' => 'Urgente']" :value="$os->prioridade" />
                </div>
                <div class="campo" style="margin:0">
                    <label for="ed-tec">Técnico</label>
                    @php
                        $tecnicosOpcoes = ['' => 'Sem técnico'];
                        foreach ($tecnicos as $t) { $tecnicosOpcoes[$t->id] = $t->name; }
                    @endphp
                    <x-combobox name="tecnico_id" id="ed-tec" label="Técnico" :options="$tecnicosOpcoes" :value="$os->tecnico_id" :search="true" />
                </div>
            </div>
            <div class="campo" style="margin:0">
                <label for="ed-defeito">Defeito relatado</label>
                <textarea id="ed-defeito" name="defeito_relatado" class="textarea" rows="2" required maxlength="3000">{{ old('defeito_relatado', $os->defeito_relatado) }}</textarea>
            </div>
            <div><button type="submit" class="btn btn-sm">Salvar alterações</button></div>
        </form>
    </div></div>
</section>
