@props([
    'name',
    'id' => null,
    'label' => '',
    'options' => [],
    'value' => '',
    'placeholder' => null,
    'search' => false,
    'autosubmit' => false,
    'required' => false,
    'inputAttrs' => '',
])
@php
    $comboId = $id ?? $name;
    $opcoes = [];
    foreach ($options as $chave => $opcao) {
        $opcoes[] = is_array($opcao)
            ? [(string) ($opcao['value'] ?? $chave), $opcao['label'] ?? $opcao['value'] ?? '']
            : [(string) $chave, $opcao];
    }
    $rotuloAtual = $placeholder ?? __('Select');
    foreach ($opcoes as [$v, $l]) {
        if ($v === (string) $value) { $rotuloAtual = $l; break; }
    }
@endphp
<div class="combo" data-combo data-autosubmit="{{ $autosubmit ? '1' : '' }}" @if($label) data-field-label="{{ $label }}" @endif>
    <input type="hidden" @if($name !== "") name="{{ $name }}" @endif id="{{ $comboId }}" value="{{ $value }}" data-label="{{ $rotuloAtual }}" @if($required) required @endif {!! $inputAttrs !!}>
    <button type="button" class="combo-btn" data-combo-btn aria-haspopup="listbox" aria-expanded="false" @if($label) aria-label="{{ $label }}: {{ $rotuloAtual }}" @endif>
        <span data-combo-label>{{ $rotuloAtual }}</span>
        <x-icon name="chevron-down" class="icon combo-chev" />
    </button>
    <div class="combo-menu" data-combo-menu hidden>
        @if($search)
            <input type="search" class="input combo-search" data-combo-search placeholder="{{ __('Search…') }}" aria-label="{{ __('Search options') }}">
        @endif
        <div class="combo-lista" role="listbox" @if($label) aria-label="{{ $label }}" @endif>
            @foreach($opcoes as [$v, $l])
                <button type="button" role="option" aria-selected="{{ $v === (string) $value ? 'true' : 'false' }}" data-combo-option data-value="{{ $v }}" class="{{ $v === (string) $value ? 'active' : '' }}">{{ $l }}</button>
            @endforeach
        </div>
        @if($search)
            <p class="combo-vazio" data-combo-empty hidden>{{ __('No matches.') }}</p>
        @endif
    </div>
</div>
