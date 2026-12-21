@php
    use App\Domain\OS\StatusOS;
    use App\Domain\Pagamento\CalculadoraParcelas;
    use App\Domain\Pagamento\Moeda;
    use App\Models\Parcela;

    $pagosTotal = $os->totalPagoCentavos();
    $totalOS = $os->totalAPagarCentavos() ?: $pagosTotal;
    $falta = $os->saldoRestanteCentavos();
    $encerrada = in_array($os->status, [StatusOS::ENTREGUE, StatusOS::CANCELADO, StatusOS::RECUSADO], true);
    $podeCobrar = $totalOS > 0 && $falta > 0 && ! $encerrada;
    $parcelasPend = $os->parcelas->where('status', Parcela::STATUS_PENDENTE);
    $cancelada = $os->status === StatusOS::CANCELADO;
@endphp

<section id="pagamentos" class="ficha" aria-labelledby="sec-pagamentos">
    <div class="sec-title">
        <h2 id="sec-pagamentos">
            Pagamentos
            <span class="info">
                <button type="button" class="info-btn" aria-expanded="false" aria-label="Como funcionam os pagamentos"><span aria-hidden="true">i</span></button>
                <span class="popover" hidden>
                    Receba entrada ou parcial a qualquer momento depois da aprovação. O <strong>plano</strong> divide o saldo em parcelas sem juros (a soma fecha com o total). A entrega só é liberada com <strong>saldo zero</strong>. Pagamentos não são apagados: são estornados com motivo.
                </span>
            </span>
        </h2>
        @if($cancelada && $pagosTotal > 0)
            <span class="selo st-alerta">A ESTORNAR {{ Moeda::formatar($pagosTotal) }}</span>
        @elseif($totalOS > 0 && ! $cancelada)
            <span class="selo {{ $falta === 0 ? 'st-pronto' : 'st-alerta' }}">{{ $falta === 0 ? 'QUITADA' : 'FALTA '.Moeda::formatar($falta) }}</span>
        @endif
    </div>

    @if($cancelada)
        <p class="muted" style="font-size:14px">
            @if($pagosTotal > 0) OS cancelada com {{ Moeda::formatar($pagosTotal) }} recebido. Devolva ao cliente e registre o estorno abaixo.
            @else OS cancelada: nada a cobrar. Os pagamentos estornados ficam registrados abaixo.
            @endif
        </p>
    @elseif($totalOS > 0)
        <div class="pagto-resumo" role="group" aria-label="Resumo do pagamento">
            <div><span class="k">Total</span><strong class="mono">{{ Moeda::formatar($totalOS) }}</strong></div>
            <div><span class="k">Pago</span><strong class="mono">{{ Moeda::formatar($pagosTotal) }}</strong></div>
            <div><span class="k">Falta</span><strong class="mono {{ $falta > 0 ? 'accent' : '' }}">{{ Moeda::formatar($falta) }}</strong></div>
        </div>
        @if($os->plano_pagamento)
            <p class="muted" style="font-size:13px;margin:8px 0 0">Plano: {{ CalculadoraParcelas::labelPlano($os->plano_pagamento) }}</p>
        @endif
    @else
        <p class="muted" style="font-size:14px">
            @if($os->status === StatusOS::RECUSADO) Orçamento recusado: nada a cobrar; a retirada é sem custo.
            @else Aprove um orçamento para receber entrada, parcelar e quitar. OS sem valor é entregue com R$ 0,00.
            @endif
        </p>
    @endif

    @if($os->parcelas->isNotEmpty())
        <h3 style="font-size:14px;margin:18px 0 8px">Parcelas</h3>
        <div class="table-wrap" tabindex="0" style="border:none">
            <table class="tbl">
                <thead>
                    <tr><th>Parcela</th><th>Vencimento</th><th class="num">Valor</th><th>Situação</th><th>Ação</th></tr>
                </thead>
                <tbody>
                    @foreach($os->parcelas as $parcela)
                        @php
                            $sit = $parcela->situacaoEfetiva();
                            $waCobranca = $sit === 'vencida' && $waBase
                                ? $waBase.'?text='.urlencode("Olá, {$os->cliente->nome}! Aqui é da {$os->loja->nome}. Lembrete da {$os->numeroFormatado()}: a parcela {$parcela->rotuloCurto()} de ".Moeda::formatar($parcela->valorAbertoCentavos()).' venceu em '.$parcela->vencimento->format('d/m/Y').'. O pagamento pode ser combinado por aqui.')
                                : null;
                        @endphp
                        <tr>
                            <td><strong>{{ $parcela->tipoLabel() }}</strong></td>
                            <td class="mono">{{ $parcela->vencimento->format('d/m/Y') }}</td>
                            <td class="num mono">
                                {{ Moeda::formatar($parcela->valor_centavos) }}
                                @if($sit !== 'paga' && $parcela->valorPagoCentavos() > 0)
                                    <div class="muted" style="font-size:12px">falta {{ Moeda::formatar($parcela->valorAbertoCentavos()) }}</div>
                                @endif
                            </td>
                            <td>
                                <span class="selo {{ $sit === 'paga' ? 'st-pronto' : ($sit === 'vencida' ? 'st-atrasado' : 'st-aberto') }}">
                                    {{ $parcela->situacaoLabel() }}@if($sit === 'vencida') · {{ $parcela->diasAtraso() }} d @endif
                                </span>
                            </td>
                            <td>
                                @if($sit !== 'paga' && ! $encerrada)
                                    @can('receber', $os)
                                        <form method="POST" action="{{ route('os.pagamentos.store', $os) }}" class="stack" style="gap:6px;min-width:150px">
                                            @csrf
                                            <input type="hidden" name="parcela_id" value="{{ $parcela->id }}">
                                            <x-combobox name="forma" id="forma-p{{ $parcela->id }}" label="Forma da parcela {{ $parcela->rotuloCurto() }}" :options="$formasPagamento" :value="array_key_first($formasPagamento)" />
                                            <button type="submit" class="btn btn-sm" style="white-space:nowrap">Dar baixa</button>
                                        </form>
                                    @endcan
                                    @if($waCobranca)
                                        <a class="btn btn-sec btn-sm" style="margin-top:6px" href="{{ $waCobranca }}" target="_blank" rel="noopener">Cobrar no WhatsApp</a>
                                    @endif
                                @elseif($sit === 'paga')
                                    <span class="muted mono" style="font-size:12px">{{ $parcela->pago_em?->format('d/m/Y') }}</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    @if($podeCobrar)
        @can('receber', $os)
            <div class="pagto-acoes">
                <div x-data="{ aberto: false }">
                    <button type="button" class="btn btn-sec btn-sm disclosure-btn" :aria-expanded="aberto" @click="aberto = !aberto">Registrar pagamento <x-icon name="chevron-down" /></button><div x-show="aberto" x-cloak>
                    <form method="POST" action="{{ route('os.pagamentos.store', $os) }}" class="stack" style="margin-top:14px">
                        @csrf
                        <div class="grid-2">
                            <div class="campo" style="margin:0">
                                <label for="pg-valor">Valor (R$)</label>
                                <input id="pg-valor" name="valor" type="text" class="input mono" inputmode="decimal" required value="{{ old('valor') }}" placeholder="{{ Moeda::formatarInput($falta) }}">
                                <p class="field-hint">Até {{ Moeda::formatar($falta) }}.</p>
                            </div>
                            <div class="campo" style="margin:0">
                                <label for="pg-forma">Forma</label>
                                <x-combobox name="forma" id="pg-forma" label="Forma" :options="$formasPagamento" :value="old('forma', array_key_first($formasPagamento))" />
                            </div>
                            <div class="campo" style="margin:0">
                                <label for="pg-data">Data</label>
                                <input id="pg-data" name="recebido_em" type="text" inputmode="numeric" autocomplete="off" placeholder="dd/mm/aaaa" data-date-br class="input mono" value="{{ now()->format('d/m/Y') }}">
                            </div>
                            <div class="campo" style="margin:0">
                                <label for="pg-obs">Observação</label>
                                <input id="pg-obs" name="observacao" type="text" class="input" maxlength="500">
                            </div>
                        </div>
                        <div><button type="submit" class="btn btn-sm">Registrar</button></div>
                    </form>
                </div></div>

                <div x-data="{ aberto: false }">
                    <button type="button" class="btn btn-sec btn-sm disclosure-btn" :aria-expanded="aberto" @click="aberto = !aberto">{{ $parcelasPend->isNotEmpty() ? 'Refazer plano' : 'Definir plano' }} <x-icon name="chevron-down" /></button><div x-show="aberto" x-cloak>
                    <form method="POST" action="{{ route('os.pagamentos.plano', $os) }}" class="stack" style="margin-top:14px" x-data="{ plano: '{{ CalculadoraParcelas::PLANO_A_VISTA }}' }">
                        @csrf
                        <p class="muted" style="font-size:13px;margin:0">O plano cobre o saldo de {{ Moeda::formatar($falta) }}. Parcelas ainda pendentes são substituídas.</p>
                        <div class="grid-2">
                            <div class="campo" style="margin:0">
                                <label for="pl-plano">Plano</label>
                                @php
                                    $planosOpcoes = [];
                                    foreach (CalculadoraParcelas::planos() as $p) { $planosOpcoes[$p] = CalculadoraParcelas::labelPlano($p); }
                                @endphp
                                <x-combobox name="plano" id="pl-plano" label="Plano" :options="$planosOpcoes" :value="CalculadoraParcelas::PLANO_A_VISTA" input-attrs='x-model="plano"' />
                            </div>
                            <div class="campo" style="margin:0" x-show="plano === '{{ CalculadoraParcelas::PLANO_PARCELADO }}'">
                                <label for="pl-n">Parcelas (2 a 12)</label>
                                <input id="pl-n" name="num_parcelas" type="number" min="2" max="12" value="3" class="input mono">
                            </div>
                            <div class="campo" style="margin:0">
                                <label for="pl-venc">Primeiro vencimento</label>
                                <input id="pl-venc" name="primeiro_vencimento" type="text" inputmode="numeric" autocomplete="off" placeholder="dd/mm/aaaa" data-date-br class="input mono" required value="{{ now()->format('d/m/Y') }}">
                            </div>
                        </div>
                        <div><button type="submit" class="btn btn-sm">Gerar parcelas</button></div>
                    </form>
                </div></div>
            </div>
        @endcan
    @endif

    <h3 style="font-size:14px;margin:18px 0 8px">Pagamentos registrados</h3>
    @if($os->pagamentos->isNotEmpty())
        <div class="table-wrap" tabindex="0" style="border:none">
            <table class="tbl">
                <thead>
                    <tr><th>Recibo</th><th>Data</th><th>Tipo</th><th>Forma</th><th class="num">Valor</th><th>Por</th><th>Ações</th></tr>
                </thead>
                <tbody>
                    @foreach($os->pagamentos->sortBy('id') as $pg)
                        <tr class="{{ $pg->estaCancelado() ? 'pag-cancelado' : '' }}">
                            <td class="mono">{{ $pg->numeroReciboFormatado() }}</td>
                            <td class="mono">{{ $pg->recebido_em->format('d/m/Y') }}</td>
                            <td>
                                {{ $pg->tipoLabel() }}@if($pg->rotulo_parcela) <span class="mono muted">{{ $pg->rotulo_parcela }}</span>@endif
                                @if($pg->estaCancelado()) <span class="selo st-aberto">CANCELADO</span>@endif
                            </td>
                            <td>{{ $pg->formaLabel() }}</td>
                            <td class="num mono">{{ Moeda::formatar($pg->valor_centavos) }}</td>
                            <td>{{ $pg->criador->name ?? '—' }}</td>
                            <td>
                                <a href="{{ route('os.pagamentos.recibo', [$os, $pg]) }}" target="_blank" rel="noopener" class="mono" style="font-size:12px">RECIBO PDF</a>
                                @if($pg->estaCancelado())
                                    <div class="muted" style="font-size:12px">Motivo: {{ $pg->motivo_cancelamento }}</div>
                                @elseif($os->status !== StatusOS::ENTREGUE)
                                    @can('estornar', $os)
                                        <div x-data="{ aberto: false }" style="margin-top:6px">
                                            <button type="button" class="mono disclosure-btn" style="font-size:12px;color:var(--accent);background:none;border:0;padding:0" :aria-expanded="aberto" @click="aberto = !aberto">ESTORNAR <x-icon name="chevron-down" /></button><div x-show="aberto" x-cloak>
                                            <form method="POST" action="{{ route('os.pagamentos.cancelar', [$os, $pg]) }}" class="stack" style="margin-top:8px">
                                                @csrf
                                                <label class="sr-only" for="motivo-{{ $pg->id }}">Motivo do estorno</label>
                                                <input id="motivo-{{ $pg->id }}" name="motivo_cancelamento" type="text" class="input" required minlength="3" maxlength="500" placeholder="Motivo do estorno">
                                                <button type="submit" class="btn btn-danger btn-sm">Confirmar estorno</button>
                                            </form>
                                        </div></div>
                                    @endcan
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @else
        <p class="muted" style="font-size:14px">Nenhum pagamento registrado.</p>
    @endif
</section>
