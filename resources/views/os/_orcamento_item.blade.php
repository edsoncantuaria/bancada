<fieldset class="item-linha" data-item>
    <legend class="sr-only">{{ __('Quote item') }}</legend>
    <div class="grid-2">
        <div class="campo">
            <span class="rotulo">{{ __('Type') }}</span>
            <x-combobox name="itens[{{ $i }}][tipo]" id="item-{{ $i }}-tipo" :label="__('Type')" :options="['servico' => __('Service'), 'peca' => __('Part')]" :value="$item['tipo'] ?? 'servico'" />
        </div>
        <div class="campo">
            <span class="rotulo">{{ __('Stock part (optional)') }}</span>
            <x-combobox name="itens[{{ $i }}][peca_id]" id="item-{{ $i }}-peca" :label="__('Stock part (optional)')" :options="$pecasOpcoes" :value="$item['peca_id'] ?? ''" :search="true" input-attrs="data-peca-select" />
        </div>
        <div class="campo">
            <label for="item-{{ $i }}-desc">{{ __('Description') }}</label>
            <input id="item-{{ $i }}-desc" name="itens[{{ $i }}][descricao]" type="text" class="input" required value="{{ $item['descricao'] ?? '' }}">
        </div>
        <div class="campo">
            <label for="item-{{ $i }}-qtd">{{ __('Qty') }}</label>
            <input id="item-{{ $i }}-qtd" name="itens[{{ $i }}][quantidade]" type="number" class="input mono" min="1" value="{{ $item['quantidade'] ?? 1 }}" required>
        </div>
        <div class="campo">
            <label for="item-{{ $i }}-unit">{{ __('Unit price (R$)') }}</label>
            <input id="item-{{ $i }}-unit" name="itens[{{ $i }}][valor_unitario]" type="text" class="input mono" required placeholder="0,00" data-mask="money" value="{{ $item['valor_unitario'] ?? '' }}">
        </div>
        <div class="campo">
            <label for="item-{{ $i }}-custo">{{ __('Cost (R$, optional)') }}</label>
            <input id="item-{{ $i }}-custo" name="itens[{{ $i }}][custo]" type="text" class="input mono" placeholder="0,00" data-mask="money" value="{{ $item['custo'] ?? '' }}">
        </div>
    </div>
    <button type="button" class="btn btn-sec btn-sm" data-item-remover>{{ __('Remove item') }}</button>
</fieldset>
