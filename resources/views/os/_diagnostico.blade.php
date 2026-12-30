<section id="diagnostico" class="painel" aria-labelledby="sec-diagnostico">
    <div class="painel-topo">
        <h2 id="sec-diagnostico">{{ __('Technician diagnosis') }}</h2>
        <span class="selo {{ filled($os->diagnostico_tecnico) ? 'st-pronto' : 'st-aberto' }}">{{ filled($os->diagnostico_tecnico) ? __('Recorded') : __('Pending') }}</span>
    </div>
    @if($os->podeEditarDados() && auth()->user()->can('diagnosticar', $os))
        <form method="POST" action="{{ route('os.diagnostico.salvar', $os) }}">
            @csrf
            <div class="campo">
                <label for="diagnostico_tecnico">{{ __('What was found') }}</label>
                <textarea id="diagnostico_tecnico" name="diagnostico_tecnico" class="textarea" rows="3" required minlength="5" maxlength="3000">{{ old('diagnostico_tecnico', $os->diagnostico_tecnico) }}</textarea>
                <p class="field-hint">{{ __('Required before the quote is sent. The customer sees it on the tracking page.') }}</p>
            </div>
            <button type="submit" class="btn btn-sec">{{ __('Save diagnosis') }}</button>
        </form>
    @elseif(filled($os->diagnostico_tecnico))
        <p class="pre">{{ $os->diagnostico_tecnico }}</p>
    @else
        <p class="muted">{{ __('No diagnosis recorded.') }}</p>
    @endif
</section>
