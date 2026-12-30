<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
<meta charset="utf-8">
<style>
@page { margin: 18px; }
body { font-family: DejaVu Sans, sans-serif; font-size: 9px; color: #18203F; }
table { width: 100%; border-collapse: separate; border-spacing: 8px; }
td { width: 33.33%; height: 120px; border: 1px solid #18203F; padding: 8px; vertical-align: top; }
.numero { font-family: DejaVu Sans Mono, monospace; font-size: 14px; font-weight: bold; }
.small { font-size: 8px; color: #4C5370; }
.qr { float: right; width: 60px; }
.qr svg { width: 60px; height: 60px; }
</style>
</head>
<body>
<table>
@foreach(array_chunk($itens, 3) as $linha)
    <tr>
    @foreach($linha as $item)
        <td>
            <div class="qr">{!! $item['qrSvg'] !!}</div>
            <div class="numero">{{ $item['os']->numeroFormatado() }}</div>
            <div><strong>{{ \Illuminate\Support\Str::limit($item['os']->aparelho->descricaoCurta() ?: __('Device'), 26) }}</strong></div>
            <div>{{ \Illuminate\Support\Str::limit($item['os']->cliente->nome, 26) }}</div>
            <div class="small">{{ $item['os']->created_at->format('d/m/Y') }}</div>
        </td>
    @endforeach
    @for($i = count($linha); $i < 3; $i++)
        <td style="border:1px dashed #7D839B;"></td>
    @endfor
    </tr>
@endforeach
</table>
</body>
</html>
