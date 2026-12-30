@extends('layouts.publico', ['emissor' => $loja->nome, 'title' => __('Quote :number', ['number' => $os->numeroFormatado()]), 'semIndice' => true])

@section('content')
@php
    use App\Domain\Pagamento\Moeda;
    use App\Models\VersaoOrcamento;
@endphp
<article class="painel">
    <div class="painel-topo">
        <h1>{{ __('Quote :number', ['number' => $os->numeroFormatado()]) }}</h1>
        <span class="selo st-aberto">v{{ $versao->numero_versao }}</span>
    </div>
    <p class="muted">{{ $os->aparelho?->descricaoCurta() ?: __('Device') }} · {{ $os->cliente->nome }}</p>

    @if($versao->decidida())
        <div class="decisao-banner {{ $versao->status === VersaoOrcamento::STATUS_RECUSADO ? 'recusado' : '' }}" role="status">
            <strong>{{ $versao->status === VersaoOrcamento::STATUS_APROVADO ? __('Quote approved.') : __('Quote declined.') }}</strong>
            {{ __('The workshop has been told.') }}
            <span class="mono">{{ __('Answered on :date.', ['date' => $versao->decidido_em?->format('d/m/Y H:i')]) }}</span>
        </div>
    @elseif($versao->status !== VersaoOrcamento::STATUS_ENVIADO)
        <div class="decisao-banner recusado" role="status">
            {{ $versao->status === VersaoOrcamento::STATUS_INVALIDADO
                ? __('This quote was updated. Ask the workshop for the new link to see the current version.')
                : __('This quote link is no longer valid.') }}
        </div>
    @endif

    <div class="table-wrap">
        <table class="tbl orcamento-table">
            <thead>
                <tr>
                    <th class="col-desc">{{ __('Description') }}</th>
                    <th class="num col-qtd">{{ __('Qty') }}</th>
                    <th class="num col-unit">{{ __('Unit price') }}</th>
                    <th class="num">{{ __('Total') }}</th>
                </tr>
            </thead>
            <tbody>
                @foreach($versao->itens as $item)
                    <tr>
                        <td class="col-desc">
                            <strong>{{ $item->descricao }}</strong>
                            <span class="muted">({{ $item->tipo === 'peca' ? __('Part') : __('Service') }})</span>
                            <span class="muted item-meta-mobile">{{ $item->quantidade }} &times; {{ Moeda::formatar($item->valor_unitario_centavos) }}</span>
                        </td>
                        <td class="num mono col-qtd">{{ $item->quantidade }}</td>
                        <td class="num mono col-unit">{{ Moeda::formatar($item->valor_unitario_centavos) }}</td>
                        <td class="num mono"><strong>{{ Moeda::formatar($item->totalCentavos()) }}</strong></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <dl class="totais">
        <div><dt>{{ __('Subtotal') }}</dt><dd class="mono">{{ Moeda::formatar($versao->subtotal_centavos) }}</dd></div>
        <div><dt>{{ __('Discount') }}</dt><dd class="mono">{{ Moeda::formatar(max(0, $versao->subtotal_centavos - $versao->total_centavos)) }}</dd></div>
        <div class="total"><dt>{{ __('Total') }}</dt><dd class="approval-total mono">{{ Moeda::formatar($versao->total_centavos) }}</dd></div>
    </dl>

    @if($versao->garantia_dias !== null || $versao->prazo_entrega_dias !== null || $versao->observacoes)
        <dl class="fatos">
            @if($versao->garantia_dias !== null)
                <div><dt>{{ __('Warranty') }}</dt><dd>{{ __(':count days', ['count' => $versao->garantia_dias]) }}</dd></div>
            @endif
            @if($versao->prazo_entrega_dias !== null)
                <div><dt>{{ __('Turnaround after approval') }}</dt><dd>{{ __(':count days', ['count' => $versao->prazo_entrega_dias]) }}</dd></div>
            @endif
            @if($versao->observacoes)
                <div><dt>{{ __('Notes') }}</dt><dd>{{ $versao->observacoes }}</dd></div>
            @endif
        </dl>
    @endif

    @if($podeDecidir)
        <p class="muted">{{ __('Payment terms are agreed with the workshop. Nothing is charged through this link.') }}</p>
        <div class="decisoes">
            <form method="POST" action="{{ $action }}" x-data="confirmAction()" @submit="submitWithConfirm($event)" data-confirm-title="{{ __('Approve repair') }}" data-confirm-message="{{ __('Approve this quote? The workshop will be told.') }}" data-confirm-label="{{ __('Approve') }}">
                @csrf
                <input type="hidden" name="decisao" value="aprovar">
                <button type="submit" class="btn btn-block btn-grande">{{ __('Approve repair') }}</button>
            </form>
            <form method="POST" action="{{ $action }}" x-data="confirmAction()" @submit="submitWithConfirm($event)" data-confirm-title="{{ __('Decline quote') }}" data-confirm-message="{{ __('Decline this quote? The workshop will be told.') }}" data-confirm-label="{{ __('Decline') }}" data-confirm-danger>
                @csrf
                <input type="hidden" name="decisao" value="recusar">
                <button type="submit" class="btn btn-sec btn-block btn-grande">{{ __('Decline') }}</button>
            </form>
        </div>
    @endif

    @if($os->linkAcompanhamento())
        <p class="centro"><a href="{{ $os->linkAcompanhamento() }}">{{ __('Track the repair') }}</a></p>
    @endif
</article>
@endsection
