<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
<meta charset="utf-8">
<style>
@page { margin: 6px; }
body { font-family: DejaVu Sans, sans-serif; font-size: 9px; color: #18203F; margin: 0; }
.wrap { border: 1px solid #18203F; padding: 6px; height: 100%; }
.numero { font-family: DejaVu Sans Mono, monospace; font-size: 16px; font-weight: bold; }
.small { font-size: 8px; color: #4C5370; }
.qr { float: right; width: 70px; }
.qr svg { width: 70px; height: 70px; }
</style>
</head>
<body>
<div class="wrap">
    <div class="qr">{!! $qrSvg !!}</div>
    <div class="numero">{{ $os->numeroFormatado() }}</div>
    <div><strong>{{ \Illuminate\Support\Str::limit($os->aparelho?->descricaoCurta() ?: __('Device'), 28) }}</strong></div>
    <div>{{ \Illuminate\Support\Str::limit($os->cliente->nome, 28) }}</div>
    <div class="small">{{ $os->created_at->format('d/m/Y') }}</div>
    <div class="small">{{ \Illuminate\Support\Str::limit($loja->nome, 30) }}</div>
</div>
</body>
</html>
