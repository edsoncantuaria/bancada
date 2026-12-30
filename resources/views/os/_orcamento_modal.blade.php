@php
    $pecasOpcoes = ['' => __('No stock link')];
    foreach ($pecas as $peca) {
        $pecasOpcoes[$peca->id] = $peca->sku.' — '.$peca->nome.' ('.$peca->saldo.')';
    }
    $itens = old('itens', [[]]);
@endphp
<x-modal id="modal-orcamento" :title="__('New quote / new version')" :wide="true">
    <form method="POST" action="{{ route('os.orcamento.salvar', $os) }}" class="modal-form">
        @csrf
        <input type="hidden" name="_modal" value="modal-orcamento">
        <div class="modal-body">
            <div data-itens data-proximo="{{ count($itens) }}">
                @foreach(array_values($itens) as $i => $item)
                    @include('os._orcamento_item', ['i' => $i, 'item' => $item])
                @endforeach
            </div>
            <template data-item-modelo>
                @include('os._orcamento_item', ['i' => '__i__', 'item' => []])
            </template>
            <button type="button" class="btn btn-sec btn-sm" data-item-adicionar><x-icon name="add" />{{ __('Add item') }}</button>

            @can('create', \App\Models\Peca::class)
                <details class="rapido" data-peca-rapida data-url="{{ route('pecas.store') }}" data-t-error="{{ __('The part could not be saved.') }}" data-t-saved="{{ __('Part saved and selected.') }}">
                    <summary>{{ $pecas->isEmpty() ? __('No parts yet. Register a part') : __('Register a part') }}</summary>
                    <div class="grid-2">
                        <div class="campo"><label for="rp-sku">{{ __('Code (SKU)') }}</label><input id="rp-sku" class="input mono" data-campo="sku" maxlength="40"></div>
                        <div class="campo"><label for="rp-nome">{{ __('Part name') }}</label><input id="rp-nome" class="input" data-campo="nome" maxlength="160"></div>
                        <div class="campo"><label for="rp-saldo">{{ __('Opening stock') }}</label><input id="rp-saldo" class="input mono" data-campo="saldo" type="number" min="0" value="1"></div>
                        <div class="campo"><label for="rp-venda">{{ __('Sale price (R$)') }}</label><input id="rp-venda" class="input mono" data-campo="venda" data-mask="money"></div>
                    </div>
                    <p class="field-hint" role="status" aria-live="polite" data-peca-status></p>
                    <button type="button" class="btn btn-sec btn-sm" data-peca-salvar>{{ __('Save part') }}</button>
                </details>
            @else
                @if($pecas->isEmpty())
                    <p class="field-hint">{{ __('No parts in stock yet. The owner or the front desk can register them under Parts.') }}</p>
                @endif
            @endcan

            <div class="grid-2">
                <div class="campo">
                    <span class="rotulo">{{ __('Discount') }}</span>
                    <x-combobox name="desconto_tipo" id="desconto_tipo" :label="__('Discount')" :options="['' => __('No discount'), 'valor' => __('Amount (R$)'), 'percentual' => __('Percentage (%)')]" :value="old('desconto_tipo', '')" />
                </div>
                <div class="campo">
                    <label for="desconto_valor">{{ __('Discount value') }}</label>
                    <input id="desconto_valor" name="desconto_valor" type="text" class="input mono" inputmode="decimal" value="{{ old('desconto_valor') }}">
                </div>
                <div class="campo">
                    <label for="garantia_dias">{{ __('Warranty (days)') }}</label>
                    <input id="garantia_dias" name="garantia_dias" type="number" class="input mono" min="0" value="{{ old('garantia_dias', $os->garantia_dias ?? $os->loja->garantia_padrao_dias) }}">
                </div>
                <div class="campo">
                    <label for="prazo_entrega_dias">{{ __('Turnaround (days)') }}</label>
                    <input id="prazo_entrega_dias" name="prazo_entrega_dias" type="number" class="input mono" min="0" value="{{ old('prazo_entrega_dias') }}">
                </div>
            </div>
            <div class="campo">
                <label for="observacoes_orcamento">{{ __('Notes') }}</label>
                <textarea id="observacoes_orcamento" name="observacoes" class="textarea" rows="2">{{ old('observacoes') }}</textarea>
            </div>
        </div>
        <div class="modal-foot">
            <button type="button" class="btn btn-sec" data-overlay-close>{{ __('Cancel') }}</button>
            <button type="submit" class="btn">{{ __('Save quote') }}</button>
        </div>
    </form>
</x-modal>
