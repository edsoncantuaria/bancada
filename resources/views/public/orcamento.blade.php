@extends('layouts.app')
@section('content')
<div>
    <p>{{ $loja->nome }}</p>
    <h1>Orçamento da {{ $os->numeroFormatado() }}</h1>
    <p>{{ $os->aparelho->descricaoCurta() ?: 'Aparelho' }} — {{ $os->cliente->nome }}</p>

    @if($versao->decidida())
        <div role="status">
            @if($versao->status === \App\Models\VersaoOrcamento::STATUS_APROVADO)
                <p><strong>Orçamento aprovado.</strong> A assistência já foi avisada.</p>
            @else
                <p><strong>Orçamento recusado.</strong> A assistência já foi avisada.</p>
            @endif
            <p>Respondido em {{ $versao->decidido_em?->format('d/m/Y H:i') }}.</p>
        </div>
    @elseif($versao->tokenExpirado() || $versao->status !== \App\Models\VersaoOrcamento::STATUS_ENVIADO)
        <div role="status">
            <p><strong>Este link de orçamento não está mais válido.</strong> Peça um novo link à assistência.</p>
        </div>
    @endif

    <table>
        <thead><tr><th>Descrição</th><th>Qtd.</th><th>Unitário</th><th>Total</th></tr></thead>
        <tbody>
            @foreach($versao->itens as $item)
                <tr>
                    <td>{{ $item->descricao }} <small>({{ $item->tipo === 'peca' ? 'peça' : 'serviço' }})</small></td>
                    <td>{{ $item->quantidade }}</td>
                    <td>R$ {{ number_format($item->valor_unitario_centavos / 100, 2, ',', '.') }}</td>
                    <td>R$ {{ number_format($item->totalCentavos() / 100, 2, ',', '.') }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <p>Subtotal: R$ {{ number_format($versao->subtotal_centavos / 100, 2, ',', '.') }}</p>
    <p>Desconto: R$ {{ number_format(max(0, $versao->subtotal_centavos - $versao->total_centavos) / 100, 2, ',', '.') }}</p>
    <p><strong>Total: R$ {{ number_format($versao->total_centavos / 100, 2, ',', '.') }}</strong></p>

    @if($versao->garantia_dias !== null)
        <p>Garantia: {{ $versao->garantia_dias }} dias.</p>
    @endif
    @if($versao->prazo_entrega_dias !== null)
        <p>Prazo estimado após aprovação: {{ $versao->prazo_entrega_dias }} dias.</p>
    @endif
    @if($versao->observacoes)
        <p>Observações: {{ $versao->observacoes }}</p>
    @endif

    @if($podeDecidir)
        <div>
            <form method="POST" action="{{ route('orcamento.publico.decidir', $versao->token_publico) }}">
                @csrf
                <input type="hidden" name="decisao" value="aprovar">
                <button type="submit">Aprovar conserto</button>
            </form>

            <form method="POST" action="{{ route('orcamento.publico.decidir', $versao->token_publico) }}">
                @csrf
                <input type="hidden" name="decisao" value="recusar">
                <button type="submit">Recusar</button>
            </form>
        </div>
        <p>Se tiver dúvidas, fale com a assistência antes de decidir. Nenhum valor será cobrado por este link.</p>
    @endif
</div>
@endsection
