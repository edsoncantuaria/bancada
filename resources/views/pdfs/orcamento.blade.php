<!doctype html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<style>
body { font-family: DejaVu Sans, sans-serif; font-size: 12px; color: #1B1A18; margin: 24px; }
h1 { font-size: 18px; margin: 0 0 4px; }
h2 { font-size: 13px; margin: 18px 0 6px; border-bottom: 1px dashed #C9C1B6; padding-bottom: 4px; }
.muted { color: #6B6560; }
table.items { width: 100%; border-collapse: collapse; margin-top: 8px; }
table.items th, table.items td { border-bottom: 1px solid #E3DED6; padding: 6px 4px; text-align: left; }
table.items th { font-size: 10px; text-transform: uppercase; color: #5B6470; }
.right { text-align: right; }
.total { font-size: 16px; font-weight: bold; color: #B42318; }
.box { border: 1px solid #E3DED6; border-left: 3px solid #B42318; padding: 10px; border-radius: 2px; margin-bottom: 10px; }
.small { font-size: 10px; color: #6B6560; }
</style>
</head>
<body>
    <table style="width:100%;">
        <tr>
            <td>
                <h1>{{ $loja->nome }}</h1>
                <div class="muted">{{ $loja->telefone_whatsapp ? 'WhatsApp: '.$loja->telefone_whatsapp : '' }}</div>
            </td>
            <td style="text-align:right;">
                <div class="muted">Orçamento da {{ $os->numeroFormatado() }} — versão {{ $versao->numero_versao }}</div>
                <div class="muted">Emitido em {{ now()->format('d/m/Y') }}</div>
            </td>
        </tr>
    </table>

    <h2>Cliente e aparelho</h2>
    <div class="box">
        <strong>{{ $os->cliente->nome }}</strong><br>
        <span class="muted">{{ $os->aparelho->descricaoCurta() ?: 'Aparelho' }} {{ $os->aparelho->serie_imei ? ' · Série/IMEI: '.$os->aparelho->serie_imei : '' }}</span>
    </div>

    <h2>Itens</h2>
    <table class="items">
        <thead>
            <tr>
                <th>Tipo</th>
                <th>Descrição</th>
                <th class="right">Qtd.</th>
                <th class="right">Valor unit.</th>
                <th class="right">Total</th>
            </tr>
        </thead>
        <tbody>
            @foreach($versao->itens as $item)
                <tr>
                    <td>{{ $item->tipo === 'peca' ? 'Peça' : 'Serviço' }}</td>
                    <td>{{ $item->descricao }}</td>
                    <td class="right">{{ $item->quantidade }}</td>
                    <td class="right">R$ {{ number_format($item->valor_unitario_centavos / 100, 2, ',', '.') }}</td>
                    <td class="right">R$ {{ number_format($item->totalCentavos() / 100, 2, ',', '.') }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <table style="width:100%; margin-top:12px;">
        <tr>
            <td style="width:60%; vertical-align:top;" class="small">
                @if($versao->garantia_dias !== null)
                    Garantia: {{ $versao->garantia_dias }} dias.<br>
                @endif
                @if($versao->prazo_entrega_dias !== null)
                    Prazo estimado: {{ $versao->prazo_entrega_dias }} dias.<br>
                @endif
                @if($versao->observacoes)
                    Observações: {{ $versao->observacoes }}
                @endif
            </td>
            <td style="width:40%;">
                <table style="width:100%;">
                    <tr><td>Subtotal</td><td class="right">R$ {{ number_format($versao->subtotal_centavos / 100, 2, ',', '.') }}</td></tr>
                    <tr><td>Desconto</td><td class="right">- R$ {{ number_format(max(0, $versao->subtotal_centavos - $versao->total_centavos) / 100, 2, ',', '.') }}</td></tr>
                    <tr><td class="total">Total</td><td class="right total">R$ {{ number_format($versao->total_centavos / 100, 2, ',', '.') }}</td></tr>
                </table>
            </td>
        </tr>
    </table>

    <p class="small" style="margin-top:30px;">Orçamento válido conforme o prazo informado pela assistência. Valores em reais. Documento gerado pela Bancada em {{ now()->format('d/m/Y H:i') }}.</p>
</body>
</html>
