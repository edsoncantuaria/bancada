<section class="ficha" aria-labelledby="sec-editar">
    <details>
        <summary class="btn btn-sec btn-sm" style="display:inline-flex;cursor:pointer" id="sec-editar">Editar dados da OS</summary>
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
                    <input id="ed-prazo" name="prazo_estimado" type="date" class="input mono" value="{{ old('prazo_estimado', $os->prazo_estimado?->toDateString()) }}">
                </div>
                <div class="campo" style="margin:0">
                    <label for="ed-prio">Prioridade</label>
                    <select id="ed-prio" name="prioridade" class="select">
                        <option value="normal" @selected($os->prioridade === 'normal')>Normal</option>
                        <option value="urgente" @selected($os->prioridade === 'urgente')>Urgente</option>
                    </select>
                </div>
                <div class="campo" style="margin:0">
                    <label for="ed-tec">Técnico</label>
                    <select id="ed-tec" name="tecnico_id" class="select">
                        <option value="">Sem técnico</option>
                        @foreach($tecnicos as $t)<option value="{{ $t->id }}" @selected($os->tecnico_id === $t->id)>{{ $t->name }}</option>@endforeach
                    </select>
                </div>
            </div>
            <div class="campo" style="margin:0">
                <label for="ed-defeito">Defeito relatado</label>
                <textarea id="ed-defeito" name="defeito_relatado" class="textarea" rows="2" required maxlength="3000">{{ old('defeito_relatado', $os->defeito_relatado) }}</textarea>
            </div>
            <div><button type="submit" class="btn btn-sm">Salvar alterações</button></div>
        </form>
    </details>
</section>
