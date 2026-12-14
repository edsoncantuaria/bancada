@props([
    'name',
    'id' => null,
    'label' => '',
    'options' => [],
    'value' => '',
    'placeholder' => 'Selecionar',
    'search' => false,
    'autosubmit' => false,
    'required' => false,
    'inputAttrs' => '',
])
@php
    $comboId = $id ?? $name;
    $rotuloAtual = $placeholder;
    foreach ($options as $chave => $opcao) {
        $v = is_array($opcao) ? ($opcao['value'] ?? $chave) : $chave;
        $l = is_array($opcao) ? ($opcao['label'] ?? $opcao['value'] ?? '') : $opcao;
        if ((string) $v === (string) $value) { $rotuloAtual = $l; break; }
    }
@endphp
<div class="combo" data-combo data-autosubmit="{{ $autosubmit ? '1' : '' }}" @if($label) data-field-label="{{ $label }}" @endif>
    <input type="hidden" @if($name !== "") name="{{ $name }}" @endif id="{{ $comboId }}" value="{{ $value }}" data-label="{{ $rotuloAtual }}" @if($required) required @endif {!! $inputAttrs !!}>
    <button type="button" class="combo-btn" data-combo-btn aria-haspopup="listbox" aria-expanded="false" @if($label) aria-label="{{ $label }}: {{ $rotuloAtual }}" @endif>
        <span data-combo-label>{{ $rotuloAtual }}</span>
        <svg width="12" height="12" viewBox="0 0 24 24" aria-hidden="true"><path data-morph-chev data-morph-down="M4 8l8 8 8-8" data-morph-up="M4 16l8-8 8 8" d="M4 8l8 8 8-8" fill="none" stroke="currentColor" stroke-width="3.2" stroke-linecap="round" stroke-linejoin="round"/></svg>
    </button>
    <div class="combo-menu" data-combo-menu role="listbox" hidden>
        @if($search)
            <input type="search" class="input combo-search" data-combo-search placeholder="Buscar..." aria-label="Buscar opções">
        @endif
        @foreach($options as $chave => $opcao)
            @php
                $v = is_array($opcao) ? ($opcao['value'] ?? $chave) : $chave;
                $l = is_array($opcao) ? ($opcao['label'] ?? $opcao['value'] ?? '') : $opcao;
            @endphp
            <button type="button" role="option" aria-selected="{{ (string) $v === (string) $value ? 'true' : 'false' }}" data-combo-option data-value="{{ $v }}" class="{{ (string) $v === (string) $value ? 'active' : '' }}">{{ $l }}</button>
        @endforeach
    </div>
</div>
