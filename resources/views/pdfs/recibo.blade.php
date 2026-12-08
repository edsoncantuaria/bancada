@php use App\Domain\Pagamento\Moeda; @endphp
<!doctype html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<style>
body { font-family: DejaVu Sans, sans-serif; font-size: 12px; color: #1B1A18; margin: 24px; }
h1 { font-size: 18px; margin: 0 0 4px; }
h2 { font-size: 13px; margin: 18px 0 6px; border-bottom: 1px dashed #C9C1B6; padding-bottom: 4px; }
.muted { color: #6B6560; }
.accent { color: #B42318; }
.box { border: 1px solid #E3DED6; border-left: 3px solid #1B1A18; padding: 10px; border-radius: 2px; margin-bottom: 10px; }
.grid { width: 100%; border-collapse: collapse; }
.grid td { padding: 4px 6px; vertical-align: top; }
.label { color: #5B6470; font-size: 10px; text-transform: uppercase; letter-spacing: .04em; }
.small { font-size: 10px; color: #6B6560; }
.cancelado { border: 2px solid #B42318; color: #B42318; padding: 8px 12px; font-weight: bold; font-size: 16px; text-align: center; margin: 12px 0; }
.valor { font-size: 22px; font-weight: bold; }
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
                <div class="label accent">Recibo de pagamento</div>
                <div style="font-size:20px; font-weight:bold;">{{ $pagamento->numeroReciboFormatado() }}</div>
                <div class="muted">{{ $os->numeroFormatado() }}</div>
            </td>
        </tr>
    </table>

    @if($pagamento->estaCancelado())
        <div class="cancelado">CANCELADO em {{ $pagamento->cancelado_em->format('d/m/Y H:i') }}<br>
            <span style="font-size:11px;font-weight:normal">Motivo: {{ $pagamento->motivo_cancelamento }}@if($pagamento->canceladoPor) · por {{ $pagamento->canceladoPor->name }}@endif</span>
        </div>
    @endif

    <h2>Cliente e aparelho</h2>
    <div class="box">
        <strong>{{ $os->cliente->nome }}</strong><br>
        <span class="muted">{{ $os->aparelho->descricaoCurta() ?: 'Aparelho' }}{{ $os->aparelho->serie_imei ? ' · Série/IMEI: '.$os->aparelho->serie_imei : '' }}</span>
    </div>

    <h2>Pagamento</h2>
    <div class="box">
        <table class="grid">
            <tr>
                <td><span class="label">Valor</span><br><span class="valor">{{ Moeda::formatar($pagamento->valor_centavos) }}</span></td>
                <td><span class="label">Forma</span><br>{{ $pagamento->formaLabel() }}</td>
                <td><span class="label">Data</span><br>{{ $pagamento->recebido_em->format('d/m/Y') }}</td>
            </tr>
            <tr>
                <td><span class="label">Referente a</span><br>{{ $pagamento->tipoLabel() }}@if($pagamento->rotulo_parcela) · parcela {{ $pagamento->rotulo_parcela }}@endif</td>
                <td><span class="label">Recebido por</span><br>{{ $pagamento->criador->name ?? '—' }}</td>
                <td><span class="label">Observação</span><br>{{ $pagamento->observacao ?: '—' }}</td>
            </tr>
        </table>
    </div>

    <h2>Situação da OS após este pagamento</h2>
    <div class="box">
        <table class="grid">
            <tr>
                <td><span class="label">Total da OS</span><br>{{ Moeda::formatar($saldo['total_os_centavos']) }}</td>
                <td><span class="label">Pago até aqui</span><br>{{ Moeda::formatar($saldo['pago_ate_este_centavos']) }}</td>
                <td><span class="label">Saldo restante</span><br><strong>{{ Moeda::formatar($saldo['saldo_apos_centavos']) }}</strong></td>
            </tr>
        </table>
    </div>

    <p class="small">Documento gerado pela Bancada em {{ now()->format('d/m/Y H:i') }}.</p>
</body>
</html>
