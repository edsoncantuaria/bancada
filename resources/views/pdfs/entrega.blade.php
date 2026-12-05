<!doctype html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<style>
body { font-family: DejaVu Sans, sans-serif; font-size: 12px; color: #121B17; margin: 24px; }
h1 { font-size: 18px; margin: 0 0 4px; }
h2 { font-size: 13px; margin: 18px 0 6px; border-bottom: 1px solid #CFD8D3; padding-bottom: 4px; }
.muted { color: #4A5A53; }
.box { border: 1px solid #CFD8D3; padding: 10px; border-radius: 2px; margin-bottom: 10px; }
.grid { width: 100%; border-collapse: collapse; }
.grid td { padding: 4px 6px; vertical-align: top; }
.label { color: #4A5A53; font-size: 10px; text-transform: uppercase; letter-spacing: .04em; }
.assinatura { margin-top: 40px; border-top: 1px solid #121B17; padding-top: 6px; width: 70%; }
.small { font-size: 10px; color: #4A5A53; }
</style>
</head>
<body>
    <table class="grid">
        <tr>
            <td>
                <h1>{{ $loja->nome }}</h1>
                <div class="muted">{{ $loja->endereco }}</div>
                <div class="muted">{{ $loja->telefone_whatsapp ? 'WhatsApp: '.$loja->telefone_whatsapp : '' }}</div>
            </td>
            <td style="text-align:right;">
                <div class="label">Termo de entrega</div>
                <div style="font-size:20px; font-weight:bold;">{{ $os->numeroFormatado() }}</div>
                <div class="muted">Entrega: {{ optional($os->entregue_em)->format('d/m/Y H:i') ?? now()->format('d/m/Y H:i') }}</div>
            </td>
        </tr>
    </table>

    <h2>Cliente e aparelho</h2>
    <div class="box">
        <strong>{{ $os->cliente->nome }}</strong><br>
        <span class="muted">{{ $os->aparelho->descricaoCurta() ?: 'Aparelho' }} {{ $os->aparelho->serie_imei ? ' · Série/IMEI: '.$os->aparelho->serie_imei : '' }}</span>
    </div>

    <h2>Serviço realizado</h2>
    <div class="box">{{ $os->defeito_relatado }}</div>

    <h2>Pagamento</h2>
    <div class="box">
        <table class="grid">
            <tr>
                <td><span class="label">Forma</span><br>{{ $pagamento->forma ?? ($os->forma_pagamento ?? '—') }}</td>
                <td><span class="label">Valor recebido</span><br>R$ {{ number_format((($pagamento->valor_centavos ?? $os->valor_recebido_centavos ?? 0)) / 100, 2, ',', '.') }}</td>
                <td><span class="label">Data</span><br>{{ optional($pagamento->recebido_em ?? $os->entregue_em)->format('d/m/Y') }}</td>
            </tr>
        </table>
    </div>

    <h2>Garantia</h2>
    <div class="box">
        @php $dias = $os->garantia_dias ?? $loja->garantia_padrao_dias; $fim = $os->entregue_em ? $os->entregue_em->copy()->addDays($dias) : now()->addDays($dias); @endphp
        Garantia de {{ $dias }} dias sobre o serviço executado, válida até {{ $fim->format('d/m/Y') }}.
        <div class="small" style="margin-top:6px;">A garantia cobre o serviço executado e não cobre mau uso, quedas, líquidos ou violação por terceiros.</div>
    </div>

    <div class="assinatura">
        Assinatura do cliente — {{ $os->cliente->nome }}
    </div>
    <p class="small">Documento gerado pela Bancada em {{ now()->format('d/m/Y H:i') }}.</p>
</body>
</html>
