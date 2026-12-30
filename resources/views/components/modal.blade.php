@props(['id', 'title', 'wide' => false])
{{-- O conteúdo traz .modal-body (único trecho que rola) e .modal-foot. --}}
<div id="{{ $id }}" class="overlay modal-overlay" data-overlay hidden @if(old('_modal') === $id && $errors->any()) data-overlay-reopen @endif>
    <div class="overlay-backdrop" data-overlay-close></div>
    <div class="overlay-panel modal {{ $wide ? 'modal-wide' : '' }}" role="dialog" aria-modal="true" aria-labelledby="{{ $id }}-titulo" tabindex="-1">
        <div class="modal-head">
            <h2 id="{{ $id }}-titulo">{{ $title }}</h2>
            <button type="button" class="btn-icone" data-overlay-close aria-label="{{ __('Close') }}"><x-icon name="dismiss" /></button>
        </div>
        {{ $slot }}
    </div>
</div>
