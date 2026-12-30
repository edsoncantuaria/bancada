<div class="campo" data-cnpj data-preencher="{{ $preencher ?? '' }}"
     data-t-loading="{{ __('Looking up…') }}" data-t-found="{{ __('Found:') }}" data-t-error="{{ __('The lookup failed. Fill in the details manually.') }}">
    <label for="cnpj_cpf">{{ $rotulo }}</label>
    <div class="input-row">
        <input id="cnpj_cpf" name="cnpj_cpf" type="text" class="input mono" data-mask="doc" value="{{ $valor }}">
        <button type="button" class="btn btn-sec" data-cnpj-buscar>{{ __('Look up CNPJ') }}</button>
    </div>
    <p role="status" aria-live="polite" class="field-hint" data-cnpj-status></p>
    <button type="button" class="btn btn-sec btn-sm" data-cnpj-repetir hidden>{{ __('Try again') }}</button>
</div>
