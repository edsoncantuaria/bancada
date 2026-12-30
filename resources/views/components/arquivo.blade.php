@props(['name', 'id', 'label', 'multiple' => false, 'hint' => null])
<div class="campo">
    <span class="rotulo" id="{{ $id }}-rotulo">{{ $label }}</span>
    <label class="arquivo" for="{{ $id }}">
        <input id="{{ $id }}" name="{{ $name }}" type="file" class="sr-only" accept="image/jpeg,image/png,image/webp" @if($multiple) multiple @endif aria-labelledby="{{ $id }}-rotulo" data-arquivo>
        <span class="btn btn-sec" aria-hidden="true"><x-icon name="camera" />{{ $multiple ? __('Choose photos') : __('Choose photo') }}</span>
        <span class="arquivo-nomes" data-arquivo-nomes data-vazio="{{ __('No file chosen') }}">{{ __('No file chosen') }}</span>
    </label>
    @if($hint)<p class="field-hint">{{ $hint }}</p>@endif
</div>
