<!doctype html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<style>
body { font-family: DejaVu Sans, sans-serif; font-size: 12px; color: #1B1A18; margin: 24px; }
h1 { font-size: 18px; margin: 0 0 4px; color: #1B1A18; }
h2 { font-size: 13px; margin: 18px 0 6px; border-bottom: 1px dashed #C9C1B6; padding-bottom: 4px; color: #1B1A18; }
.muted { color: #6B6560; }
.accent { color: #B42318; }
.box { border: 1px solid #E3DED6; border-left: 3px solid #1B1A18; padding: 10px; border-radius: 2px; margin-bottom: 10px; }
.grid { width: 100%; border-collapse: collapse; }
.grid td { padding: 4px 6px; vertical-align: top; }
.label { color: #5B6470; font-size: 10px; text-transform: uppercase; letter-spacing: .04em; }
.assinatura { margin-top: 40px; border-top: 1px solid #1B1A18; padding-top: 6px; width: 70%; }
.small { font-size: 10px; color: #6B6560; }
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
                <div class="label accent">Termo de entrega e garantia</div>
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

    <h2>Serviço realizado e laudo técnico</h2>
    <div class="box">
        <div><span class="label">Defeito relatado</span><br>{{ $os->defeito_relatado }}</div>
        @if($os->laudo_tecnico)
            <div style="margin-top:8px;"><span class="label">Laudo técnico</span><br>{!! nl2br(e($os->laudo_tecnico)) !!}</div>
        @endif
    </div>

    @if($verFinanceiro ?? false)
    <h2>Pagamento</h2>
    <div class="box">
        @php $ativos = $os->pagamentos->whereNull('cancelado_em')->sortBy('id'); @endphp
        @if($ativos->isEmpty())
            <span class="muted">Sem cobrança nesta OS (R$ 0,00).</span>
        @else
            <table class="grid">
                <tr><td class="label">Recibo</td><td class="label">Data</td><td class="label">Tipo</td><td class="label">Forma</td><td class="label" style="text-align:right">Valor</td></tr>
                @foreach($ativos as $pg)
                    <tr>
                        <td>{{ $pg->numeroReciboFormatado() }}</td>
                        <td>{{ $pg->recebido_em->format('d/m/Y') }}</td>
                        <td>{{ $pg->tipoLabel() }}@if($pg->rotulo_parcela) {{ $pg->rotulo_parcela }}@endif</td>
                        <td>{{ $pg->formaLabel() }}</td>
                        <td style="text-align:right">{{ \App\Domain\Pagamento\Moeda::formatar($pg->valor_centavos) }}</td>
                    </tr>
                @endforeach
                <tr><td colspan="4"><strong>Total pago</strong></td><td style="text-align:right"><strong>{{ \App\Domain\Pagamento\Moeda::formatar((int) $ativos->sum('valor_centavos')) }}</strong></td></tr>
            </table>
        @endif
    </div>

    @endif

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
