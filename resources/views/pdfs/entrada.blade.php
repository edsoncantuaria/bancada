<!doctype html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<style>
body { font-family: DejaVu Sans, sans-serif; font-size: 12px; color: #1B1A18; margin: 24px; }
h1 { font-size: 18px; margin: 0 0 4px; color: #1B1A18; }
h2 { font-size: 13px; margin: 18px 0 6px; border-bottom: 1px dashed #C9C1B6; padding-bottom: 4px; }
.muted { color: #6B6560; }
.box { border: 1px solid #E3DED6; border-left: 3px solid #B42318; padding: 10px; border-radius: 2px; margin-bottom: 10px; }
.grid { width: 100%; border-collapse: collapse; }
.grid td { padding: 4px 6px; vertical-align: top; }
.label { color: #5B6470; font-size: 10px; text-transform: uppercase; letter-spacing: .04em; }
.mono { font-family: DejaVu Sans Mono, monospace; }
.check { margin: 2px 0; }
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
                <div class="muted">{{ $loja->telefone_whatsapp ? 'WhatsApp: '.$loja->telefone_whatsapp : '' }} {{ $loja->cnpj_cpf ? ' · CPF/CNPJ: '.$loja->cnpj_cpf : '' }}</div>
            </td>
            <td style="text-align:right;">
                <div class="label">Ordem de serviço</div>
                <div class="mono" style="font-size:20px; font-weight:bold;">{{ $os->numeroFormatado() }}</div>
                <div class="muted">Entrada: {{ $os->created_at->format('d/m/Y H:i') }}</div>
            </td>
        </tr>
    </table>

    <h2>Cliente</h2>
    <div class="box">
        <strong>{{ $os->cliente->nome }}</strong><br>
        <span class="muted">WhatsApp: {{ $os->cliente->whatsapp ?: '—' }} {{ $os->cliente->cpf_cnpj ? ' · Documento: '.$os->cliente->cpf_cnpj : '' }}</span>
    </div>

    <h2>Aparelho</h2>
    <div class="box">
        <table class="grid">
            <tr>
                <td><span class="label">Tipo</span><br>{{ $os->aparelho->tipo ?? '—' }}</td>
                <td><span class="label">Marca / modelo</span><br>{{ trim(($os->aparelho->marca ?? '').' '.($os->aparelho->modelo ?? '')) ?: '—' }}</td>
                <td><span class="label">Série / IMEI</span><br><span class="mono">{{ $os->aparelho->serie_imei ?: '—' }}</span></td>
                <td><span class="label">Cor</span><br>{{ $os->aparelho->cor ?: '—' }}</td>
            </tr>
        </table>
        <div style="margin-top:6px;"><span class="label">Acessórios entregues</span><br>{{ $os->aparelho->acessorios ?: 'Nenhum informado.' }}</div>
    </div>

    <h2>Defeito relatado</h2>
    <div class="box">{{ $os->defeito_relatado }}</div>

    <h2>Checklist de estado de entrada</h2>
    <div class="box">
        @php
            $labels = ['tela_trincada' => 'Tela trincada', 'riscos' => 'Riscos na carcaça', 'oxidacao' => 'Sinais de oxidação/líquido', 'nao_liga' => 'Não liga', 'lacre_violado' => 'Lacre violado', 'sem_bateria' => 'Sem bateria', 'sem_carregador' => 'Sem carregador'];
            $check = $os->checklist_estado ?? [];
        @endphp
        @foreach($labels as $key => $label)
            <div class="check">[{{ !empty($check[$key]) ? 'x' : ' ' }}] {{ $label }}</div>
        @endforeach
        <div class="check" style="margin-top:8px;">[{{ $os->informou_senha ? 'x' : ' ' }}] Cliente informou senha/padrão (a senha não é registrada neste documento)</div>
    </div>

    <h2>Termo</h2>
    <div class="box small">
        {!! nl2br(e($loja->termo_entrada_padrao ?: 'Autorizo a avaliação técnica do aparelho descrito acima. Estou ciente de que o orçamento será informado antes do conserto.')) !!}
    </div>

    <div class="assinatura">
        Assinatura do cliente — {{ $os->cliente->nome }}
    </div>
    <p class="small">Documento gerado pela Bancada em {{ now()->format('d/m/Y H:i') }}.</p>
</body>
</html>
