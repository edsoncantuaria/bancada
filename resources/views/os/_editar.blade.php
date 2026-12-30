<x-modal id="modal-editar" :title="__('Edit order details')" :wide="true">
    <form method="POST" action="{{ route('os.atualizar', $os) }}" class="modal-form">
        @csrf
        @method('PUT')
        <input type="hidden" name="_modal" value="modal-editar">
        <div class="modal-body">
            <div class="grid-2">
                <div class="campo">
                    <label for="ed-tipo">{{ __('Device type') }}</label>
                    <input id="ed-tipo" name="tipo" class="input" required maxlength="60" value="{{ old('tipo', $os->aparelho->tipo) }}">
                </div>
                <div class="campo">
                    <label for="ed-marca">{{ __('Brand') }}</label>
                    <input id="ed-marca" name="marca" class="input" maxlength="80" value="{{ old('marca', $os->aparelho->marca) }}">
                </div>
                <div class="campo">
                    <label for="ed-modelo">{{ __('Model') }}</label>
                    <input id="ed-modelo" name="modelo" class="input" maxlength="120" value="{{ old('modelo', $os->aparelho->modelo) }}">
                </div>
                <div class="campo">
                    <label for="ed-serie">{{ __('Serial / IMEI') }}</label>
                    <input id="ed-serie" name="serie_imei" class="input mono" maxlength="120" value="{{ old('serie_imei', $os->aparelho->serie_imei) }}">
                </div>
                <div class="campo">
                    <label for="ed-acess">{{ __('Accessories') }}</label>
                    <input id="ed-acess" name="acessorios" class="input" maxlength="500" value="{{ old('acessorios', $os->aparelho->acessorios) }}">
                </div>
                <div class="campo">
                    <label for="ed-prazo">{{ __('Due date') }}</label>
                    <input id="ed-prazo" name="prazo_estimado" type="text" inputmode="numeric" autocomplete="off" placeholder="{{ __('dd/mm/yyyy') }}" data-date-br class="input mono" value="{{ old('prazo_estimado', $os->prazo_estimado?->format('d/m/Y')) }}">
                </div>
                <div class="campo">
                    <span class="rotulo">{{ __('Priority') }}</span>
                    <x-combobox name="prioridade" id="ed-prio" :label="__('Priority')" :options="['normal' => __('Normal'), 'urgente' => __('Urgent')]" :value="old('prioridade', $os->prioridade)" />
                </div>
                <div class="campo">
                    <span class="rotulo">{{ __('Technician') }}</span>
                    @php
                        $tecnicosOpcoes = ['' => __('No technician')];
                        foreach ($tecnicos as $t) { $tecnicosOpcoes[$t->id] = $t->name; }
                    @endphp
                    <x-combobox name="tecnico_id" id="ed-tec" :label="__('Technician')" :options="$tecnicosOpcoes" :value="old('tecnico_id', $os->tecnico_id)" :search="true" />
                </div>
            </div>
            <div class="campo">
                <label for="ed-defeito">{{ __('Reported issue') }}</label>
                <textarea id="ed-defeito" name="defeito_relatado" class="textarea" rows="3" required maxlength="3000">{{ old('defeito_relatado', $os->defeito_relatado) }}</textarea>
            </div>
        </div>
        <div class="modal-foot">
            <button type="button" class="btn btn-sec" data-overlay-close>{{ __('Cancel') }}</button>
            <button type="submit" class="btn">{{ __('Save changes') }}</button>
        </div>
    </form>
</x-modal>
