@extends('layouts.app')
@section('content')
<div class="approval-page" style="background: #F7FAF8; min-height: calc(100vh - 120px);">
    <div class="ficha ficha-pad" style="max-width: 640px; margin: 0 auto;">
        <p class="eyebrow">{{ $loja->nome }}</p>
        <h1 class="page-title" style="font-size:1.8rem;">Orçamento {{ $os->numeroFormatado() }}</h1>
        <p class="muted" style="margin-top:8px;">{{ $os->aparelho->descricaoCurta() ?: 'Aparelho' }} · {{ $os->cliente->nome }}</p>

        @if($versao->decidida())
            <div class="alert {{ $versao->status === \App\Models\VersaoOrcamento::STATUS_APROVADO ? 'alert-success' : '' }}" role="status" style="margin:16px 0;">
                @if($versao->status === \App\Models\VersaoOrcamento::STATUS_APROVADO)
                    <p style="margin:0;"><strong>Orçamento aprovado.</strong> A assistência já foi avisada.</p>
                @else
                    <p style="margin:0;"><strong>Orçamento recusado.</strong> A assistência já foi avisada.</p>
                @endif
                <p style="margin:6px 0 0; font-size:0.9rem;">Respondido em {{ $versao->decidido_em?->format('d/m/Y H:i') }}.</p>
            </div>
        @elseif($versao->tokenExpirado() || $versao->status !== \App\Models\VersaoOrcamento::STATUS_ENVIADO)
            <div class="alert" role="status" style="margin:16px 0;">
                <p style="margin:0;"><strong>Este link de orçamento não está mais válido.</strong> Peça um novo link à assistência.</p>
            </div>
        @endif

        <hr class="picote">

        <div class="table-wrap">
            <table class="data">
                <thead>
                    <tr>
                        <th>Descrição</th>
                        <th style="text-align:right;">Qtd.</th>
                        <th style="text-align:right;">Unitário</th>
                        <th style="text-align:right;">Total</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($versao->itens as $item)
                        <tr>
                            <td>{{ $item->descricao }} <span class="muted" style="font-size:0.82rem;">({{ $item->tipo === 'peca' ? 'peça' : 'serviço' }})</span></td>
                            <td style="text-align:right;" class="mono">{{ $item->quantidade }}</td>
                            <td style="text-align:right;" class="mono">R$ {{ number_format($item->valor_unitario_centavos / 100, 2, ',', '.') }}</td>
                            <td style="text-align:right;" class="mono">R$ {{ number_format($item->totalCentavos() / 100, 2, ',', '.') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div style="margin-top:16px; max-width: 320px; margin-left:auto;">
            <div style="display:flex; justify-content:space-between; gap:16px; padding:4px 0;">
                <span class="muted">Subtotal</span>
                <span class="mono">R$ {{ number_format($versao->subtotal_centavos / 100, 2, ',', '.') }}</span>
            </div>
            <div style="display:flex; justify-content:space-between; gap:16px; padding:4px 0;">
                <span class="muted">Desconto</span>
                <span class="mono">R$ {{ number_format(max(0, $versao->subtotal_centavos - $versao->total_centavos) / 100, 2, ',', '.') }}</span>
            </div>
            <hr class="picote" style="margin:8px 0;">
            <div style="display:flex; justify-content:space-between; gap:16px; padding:4px 0;">
                <span style="font-weight:600;">Total</span>
                <span class="approval-total">R$ {{ number_format($versao->total_centavos / 100, 2, ',', '.') }}</span>
            </div>
        </div>

        @if($versao->garantia_dias !== null || $versao->prazo_entrega_dias !== null || $versao->observacoes)
            <hr class="picote">
            @if($versao->garantia_dias !== null)
                <p style="margin:0 0 6px;"><span class="muted">Garantia:</span> {{ $versao->garantia_dias }} dias.</p>
            @endif
            @if($versao->prazo_entrega_dias !== null)
                <p style="margin:0 0 6px;"><span class="muted">Prazo estimado após aprovação:</span> {{ $versao->prazo_entrega_dias }} dias.</p>
            @endif
            @if($versao->observacoes)
                <p style="margin:0;"><span class="muted">Observações:</span> {{ $versao->observacoes }}</p>
            @endif
        @endif

        @if($podeDecidir)
            <hr class="picote">
            <div class="stack" style="margin-top:8px;">
                <form method="POST" action="{{ route('orcamento.publico.decidir', $versao->token_publico) }}" x-data="confirmAction()" @submit="submitWithConfirm($event)" data-confirm-title="Aprovar conserto" data-confirm-message="Confirma a aprovação deste orçamento? A assistência será avisada." data-confirm-label="Aprovar">
                    @csrf
                    <input type="hidden" name="decisao" value="aprovar">
                    <button type="submit" class="btn btn-primary" style="width:100%; min-height:52px; font-size:1rem;">Aprovar conserto</button>
                </form>

                <form method="POST" action="{{ route('orcamento.publico.decidir', $versao->token_publico) }}" x-data="confirmAction()" @submit="submitWithConfirm($event)" data-confirm-title="Recusar orçamento" data-confirm-message="Confirma a recusa deste orçamento? A assistência será avisada." data-confirm-label="Recusar">
                    @csrf
                    <input type="hidden" name="decisao" value="recusar">
                    <button type="submit" class="btn btn-secondary" style="width:100%; min-height:52px; font-size:1rem;">Recusar</button>
                </form>
            </div>
            <p class="muted" style="margin-top:16px; font-size:0.9rem; text-align:center;">Se tiver dúvidas, fale com a assistência antes de decidir. Nenhum valor será cobrado por este link.</p>
        @endif
    </div>
</div>
@endsection
