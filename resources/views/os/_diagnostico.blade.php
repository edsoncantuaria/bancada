<section id="diagnostico" class="ficha" aria-labelledby="sec-diagnostico">
    <div class="sec-title">
        <h2 id="sec-diagnostico">
            Diagnóstico técnico
            <span class="info">
                <button type="button" class="info-btn" aria-expanded="false" aria-label="Sobre o diagnóstico"><span aria-hidden="true">i</span></button>
                <span class="popover" hidden>
                    O que o técnico encontrou na bancada. É obrigatório para enviar o orçamento e aparece no acompanhamento público do cliente.
                </span>
            </span>
        </h2>
        <span class="selo {{ filled($os->diagnostico_tecnico) ? 'st-pronto' : 'st-aberto' }}">{{ filled($os->diagnostico_tecnico) ? 'REGISTRADO' : 'PENDENTE' }}</span>
    </div>
    @if($os->podeEditarDados())
        <form method="POST" action="{{ route('os.diagnostico.salvar', $os) }}" class="stack">
            @csrf
            <div class="campo" style="margin:0">
                <label for="diagnostico_tecnico">O que foi encontrado</label>
                <textarea id="diagnostico_tecnico" name="diagnostico_tecnico" class="textarea" rows="3" required minlength="5" maxlength="3000">{{ old('diagnostico_tecnico', $os->diagnostico_tecnico) }}</textarea>
            </div>
            <div><button type="submit" class="btn btn-ink btn-sm">Salvar diagnóstico</button></div>
        </form>
    @elseif(filled($os->diagnostico_tecnico))
        <p style="white-space:pre-line">{{ $os->diagnostico_tecnico }}</p>
    @else
        <p class="muted" style="font-size:14px">Sem diagnóstico registrado.</p>
    @endif
</section>
