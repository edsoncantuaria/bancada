@php
    use App\Domain\OS\StatusOS;
    use App\Domain\Pagamento\CalculadoraParcelas;
    use App\Domain\Pagamento\Moeda;
    use App\Models\Parcela;

    $pagosTotal = $os->totalPagoCentavos();
    $totalOS = $os->totalAPagarCentavos() ?: $pagosTotal;
    $falta = $os->saldoRestanteCentavos();
    $encerrada = in_array($os->status, [StatusOS::ENTREGUE, StatusOS::CANCELADO, StatusOS::RECUSADO], true);
    $podeCobrar = $totalOS > 0 && $falta > 0 && ! $encerrada && auth()->user()->can('receber', $os);
    $parcelasPend = $os->parcelas->where('status', Parcela::STATUS_PENDENTE);
    $cancelada = $os->status === StatusOS::CANCELADO;
    $formas = array_map(fn ($rotulo) => __($rotulo), $formasPagamento);
@endphp

<section id="pagamentos" class="painel" aria-labelledby="sec-pagamentos">
    <div class="painel-topo">
        <h2 id="sec-pagamentos">{{ __('Payments') }}</h2>
        @if($cancelada && $pagosTotal > 0)
            <span class="selo st-alerta">{{ __('To refund :amount', ['amount' => Moeda::formatar($pagosTotal)]) }}</span>
        @elseif($totalOS > 0 && ! $cancelada)
            <span class="selo {{ $falta === 0 ? 'st-pronto' : 'st-alerta' }}">{{ $falta === 0 ? __('Fully paid') : __(':amount left', ['amount' => Moeda::formatar($falta)]) }}</span>
        @endif
    </div>

    @if($cancelada)
        <p class="muted">{{ $pagosTotal > 0 ? __('Cancelled order with :amount received. Return it to the customer and record the refund below.', ['amount' => Moeda::formatar($pagosTotal)]) : __('Cancelled order: nothing to charge. Refunded payments stay listed below.') }}</p>
    @elseif($totalOS > 0)
        <dl class="pagto-resumo">
            <div><dt>{{ __('Total') }}</dt><dd class="mono">{{ Moeda::formatar($totalOS) }}</dd></div>
            <div><dt>{{ __('Paid') }}</dt><dd class="mono">{{ Moeda::formatar($pagosTotal) }}</dd></div>
            <div><dt>{{ __('Balance') }}</dt><dd class="mono">{{ Moeda::formatar($falta) }}</dd></div>
        </dl>
        @if($os->plano_pagamento)
            <p class="muted">{{ __('Plan: :plan', ['plan' => __(CalculadoraParcelas::labelPlano($os->plano_pagamento))]) }}</p>
        @endif
    @else
        <p class="muted">{{ $os->status === StatusOS::RECUSADO ? __('Quote declined: nothing to charge; the device leaves free of charge.') : __('Approve a quote to take a deposit, split and settle. An order without value is handed over at R$ 0,00.') }}</p>
    @endif

    @if($podeCobrar)
        <div class="acoes">
            <button type="button" class="btn btn-sec" data-overlay-open="modal-pagamento">{{ __('Record payment') }}</button>
            <button type="button" class="btn btn-sec" data-overlay-open="modal-plano">{{ $parcelasPend->isNotEmpty() ? __('Redo plan') : __('Set plan') }}</button>
        </div>
    @endif

    @if($os->parcelas->isNotEmpty())
        <h3>{{ __('Instalments') }}</h3>
        <div class="table-wrap">
            <table class="tbl">
                <thead>
                    <tr><th>{{ __('Instalment') }}</th><th>{{ __('Due date') }}</th><th class="num">{{ __('Amount') }}</th><th>{{ __('State') }}</th><th>{{ __('Action') }}</th></tr>
                </thead>
                <tbody>
                    @foreach($os->parcelas as $parcela)
                        @php
                            $sit = $parcela->situacaoEfetiva();
                            $waCobranca = $sit === 'vencida' && $waBase
                                ? $waBase.'?text='.urlencode(__('Hello, :customer! This is :shop. Reminder about :number: instalment :instalment of :amount was due on :date. Payment can be arranged here.', ['customer' => $os->cliente->nome, 'shop' => $os->loja->nome, 'number' => $os->numeroFormatado(), 'instalment' => $parcela->rotuloCurto(), 'amount' => Moeda::formatar($parcela->valorAbertoCentavos()), 'date' => $parcela->vencimento->format('d/m/Y')]))
                                : null;
                        @endphp
                        <tr>
                            <td><strong>{{ $parcela->tipoLabel() }}</strong></td>
                            <td class="mono">{{ $parcela->vencimento->format('d/m/Y') }}</td>
                            <td class="num mono">
                                {{ Moeda::formatar($parcela->valor_centavos) }}
                                @if($sit !== 'paga' && $parcela->valorPagoCentavos() > 0)
                                    <span class="muted bloco">{{ __(':amount left', ['amount' => Moeda::formatar($parcela->valorAbertoCentavos())]) }}</span>
                                @endif
                            </td>
                            <td>
                                <span class="selo {{ $sit === 'paga' ? 'st-pronto' : ($sit === 'vencida' ? 'st-atrasado' : 'st-aberto') }}">{{ $parcela->situacaoLabel() }}@if($sit === 'vencida') · {{ __(':count d', ['count' => $parcela->diasAtraso()]) }}@endif</span>
                            </td>
                            <td>
                                @if($sit !== 'paga' && ! $encerrada)
                                    @can('receber', $os)
                                        <button type="button" class="btn btn-sec btn-sm" data-overlay-open="modal-parcela-{{ $parcela->id }}">{{ __('Mark as paid') }}</button>
                                    @endcan
                                    @if($waCobranca)
                                        <a class="btn btn-sec btn-sm" href="{{ $waCobranca }}" target="_blank" rel="noopener">{{ __('Remind on WhatsApp') }}</a>
                                    @endif
                                @elseif($sit === 'paga')
                                    <span class="muted mono">{{ $parcela->pago_em?->format('d/m/Y') }}</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    <h3>{{ __('Recorded payments') }}</h3>
    @if($os->pagamentos->isNotEmpty())
        <div class="table-wrap">
            <table class="tbl">
                <thead>
                    <tr><th>{{ __('Receipt') }}</th><th>{{ __('Date') }}</th><th>{{ __('Type') }}</th><th>{{ __('Method') }}</th><th class="num">{{ __('Amount') }}</th><th>{{ __('By') }}</th><th>{{ __('Actions') }}</th></tr>
                </thead>
                <tbody>
                    @foreach($os->pagamentos->sortBy('id') as $pg)
                        <tr class="{{ $pg->estaCancelado() ? 'pag-cancelado' : '' }}">
                            <td class="mono">{{ $pg->numeroReciboFormatado() }}</td>
                            <td class="mono">{{ $pg->recebido_em->format('d/m/Y') }}</td>
                            <td>
                                {{ $pg->tipoLabel() }}@if($pg->rotulo_parcela) <span class="mono muted">{{ $pg->rotulo_parcela }}</span>@endif
                                @if($pg->estaCancelado()) <span class="selo st-cancelado">{{ __('Cancelled') }}</span>@endif
                            </td>
                            <td>{{ $pg->formaLabel() }}</td>
                            <td class="num mono">{{ Moeda::formatar($pg->valor_centavos) }}</td>
                            <td>{{ $pg->criador->name ?? '—' }}</td>
                            <td>
                                <a href="{{ route('os.pagamentos.recibo', [$os, $pg]) }}" target="_blank" rel="noopener">{{ __('Receipt PDF') }}</a>
                                @if($pg->estaCancelado())
                                    <span class="muted bloco">{{ __('Reason: :reason', ['reason' => $pg->motivo_cancelamento]) }}</span>
                                @elseif($os->status !== StatusOS::ENTREGUE)
                                    @can('estornar', $os)
                                        <button type="button" class="btn btn-danger btn-sm" data-overlay-open="modal-estorno-{{ $pg->id }}">{{ __('Refund') }}</button>
                                    @endcan
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @else
        <p class="muted">{{ __('No payments recorded.') }}</p>
    @endif
</section>

@if($podeCobrar)
    <x-modal id="modal-pagamento" :title="__('Record payment')">
        <form method="POST" action="{{ route('os.pagamentos.store', $os) }}" class="modal-form">
            @csrf
            <input type="hidden" name="_modal" value="modal-pagamento">
            <div class="modal-body">
                <div class="campo">
                    <label for="pg-valor">{{ __('Amount (R$)') }}</label>
                    <input id="pg-valor" name="valor" type="text" class="input mono" data-mask="money" required value="{{ old('valor') }}" placeholder="{{ Moeda::formatarInput($falta) }}">
                    <p class="field-hint">{{ __('Up to :amount.', ['amount' => Moeda::formatar($falta)]) }}</p>
                </div>
                <div class="campo">
                    <span class="rotulo">{{ __('Method') }}</span>
                    <x-combobox name="forma" id="pg-forma" :label="__('Method')" :options="$formas" :value="old('forma', array_key_first($formas))" />
                </div>
                <div class="campo">
                    <label for="pg-data">{{ __('Date') }}</label>
                    <input id="pg-data" name="recebido_em" type="text" inputmode="numeric" autocomplete="off" placeholder="{{ __('dd/mm/yyyy') }}" data-date-br class="input mono" value="{{ old('recebido_em', now()->format('d/m/Y')) }}">
                </div>
                <div class="campo">
                    <label for="pg-obs">{{ __('Note') }}</label>
                    <input id="pg-obs" name="observacao" type="text" class="input" maxlength="500" value="{{ old('observacao') }}">
                </div>
            </div>
            <div class="modal-foot">
                <button type="button" class="btn btn-sec" data-overlay-close>{{ __('Cancel') }}</button>
                <button type="submit" class="btn">{{ __('Record') }}</button>
            </div>
        </form>
    </x-modal>

    <x-modal id="modal-plano" :title="__('Payment plan')">
        @php
            $planosOpcoes = [];
            foreach (CalculadoraParcelas::planos() as $p) { $planosOpcoes[$p] = __(CalculadoraParcelas::labelPlano($p)); }
            $planoAtual = old('plano', CalculadoraParcelas::PLANO_A_VISTA);
        @endphp
        <form method="POST" action="{{ route('os.pagamentos.plano', $os) }}" class="modal-form" x-data="{ plano: @js($planoAtual) }">
            @csrf
            <input type="hidden" name="_modal" value="modal-plano">
            <div class="modal-body">
                <p class="muted">{{ __('The plan covers the balance of :amount. Pending instalments are replaced.', ['amount' => Moeda::formatar($falta)]) }}</p>
                <div class="campo">
                    <span class="rotulo">{{ __('Plan') }}</span>
                    <x-combobox name="plano" id="pl-plano" :label="__('Plan')" :options="$planosOpcoes" :value="$planoAtual" input-attrs='x-model="plano"' />
                </div>
                <div class="campo" x-show="plano === '{{ CalculadoraParcelas::PLANO_PARCELADO }}'">
                    <label for="pl-n">{{ __('Instalments (2 to 12)') }}</label>
                    <input id="pl-n" name="num_parcelas" type="number" min="2" max="12" value="{{ old('num_parcelas', 3) }}" class="input mono">
                </div>
                <div class="campo">
                    <label for="pl-venc">{{ __('First due date') }}</label>
                    <input id="pl-venc" name="primeiro_vencimento" type="text" inputmode="numeric" autocomplete="off" placeholder="{{ __('dd/mm/yyyy') }}" data-date-br class="input mono" required value="{{ old('primeiro_vencimento', now()->format('d/m/Y')) }}">
                </div>
            </div>
            <div class="modal-foot">
                <button type="button" class="btn btn-sec" data-overlay-close>{{ __('Cancel') }}</button>
                <button type="submit" class="btn">{{ __('Create instalments') }}</button>
            </div>
        </form>
    </x-modal>
@endif

@can('receber', $os)
    @foreach($parcelasPend as $parcela)
        <x-modal :id="'modal-parcela-'.$parcela->id" :title="__('Mark :instalment as paid', ['instalment' => $parcela->tipoLabel()])">
            <form method="POST" action="{{ route('os.pagamentos.store', $os) }}" class="modal-form">
                @csrf
                <input type="hidden" name="_modal" value="modal-parcela-{{ $parcela->id }}">
                <input type="hidden" name="parcela_id" value="{{ $parcela->id }}">
                <div class="modal-body">
                    <p class="mono">{{ Moeda::formatar($parcela->valorAbertoCentavos()) }}</p>
                    <div class="campo">
                        <span class="rotulo">{{ __('Method') }}</span>
                        <x-combobox name="forma" id="forma-p{{ $parcela->id }}" :label="__('Method')" :options="$formas" :value="array_key_first($formas)" />
                    </div>
                </div>
                <div class="modal-foot">
                    <button type="button" class="btn btn-sec" data-overlay-close>{{ __('Cancel') }}</button>
                    <button type="submit" class="btn">{{ __('Confirm payment') }}</button>
                </div>
            </form>
        </x-modal>
    @endforeach
@endcan

@can('estornar', $os)
    @foreach($os->pagamentos->reject->estaCancelado() as $pg)
        <x-modal :id="'modal-estorno-'.$pg->id" :title="__('Refund :receipt', ['receipt' => $pg->numeroReciboFormatado()])">
            <form method="POST" action="{{ route('os.pagamentos.cancelar', [$os, $pg]) }}" class="modal-form">
                @csrf
                <input type="hidden" name="_modal" value="modal-estorno-{{ $pg->id }}">
                <div class="modal-body">
                    <p>{{ __('The payment of :amount stays on record as refunded and the balance reopens.', ['amount' => Moeda::formatar($pg->valor_centavos)]) }}</p>
                    <div class="campo">
                        <label for="motivo-{{ $pg->id }}">{{ __('Refund reason') }}</label>
                        <input id="motivo-{{ $pg->id }}" name="motivo_cancelamento" type="text" class="input" required minlength="3" maxlength="500">
                    </div>
                </div>
                <div class="modal-foot">
                    <button type="button" class="btn btn-sec" data-overlay-close>{{ __('Cancel') }}</button>
                    <button type="submit" class="btn btn-danger">{{ __('Confirm refund') }}</button>
                </div>
            </form>
        </x-modal>
    @endforeach
@endcan
