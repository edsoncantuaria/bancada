<?php

namespace App\Http\Controllers;

use App\Models\OrdemServico;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class DocumentoController extends Controller
{
    public function comprovanteEntrada(Request $request, OrdemServico $ordemServico): Response
    {
        $this->authorize('view', $ordemServico);
        $ordemServico->load(['cliente', 'aparelho', 'loja', 'tecnico']);

        $pdf = Pdf::loadView('pdfs.entrada', [
            'os' => $ordemServico,
            'loja' => $ordemServico->loja,
        ])->setPaper('a4');

        return $pdf->stream("entrada-{$ordemServico->numeroFormatado()}.pdf");
    }

    public function orcamento(Request $request, OrdemServico $ordemServico): Response
    {
        $this->authorize('view', $ordemServico);
        $ordemServico->load(['cliente', 'aparelho', 'loja', 'versoesOrcamento.itens']);

        $versao = $ordemServico->ultimaVersaoOrcamento();
        abort_if($versao === null, 404, 'Esta OS ainda não tem orçamento.');

        $pdf = Pdf::loadView('pdfs.orcamento', [
            'os' => $ordemServico,
            'loja' => $ordemServico->loja,
            'versao' => $versao->load('itens'),
        ])->setPaper('a4');

        return $pdf->stream("orcamento-{$ordemServico->numeroFormatado()}-v{$versao->numero_versao}.pdf");
    }

    public function termoEntrega(Request $request, OrdemServico $ordemServico): Response
    {
        $this->authorize('view', $ordemServico);
        $ordemServico->load(['cliente', 'aparelho', 'loja', 'pagamentos']);

        $pdf = Pdf::loadView('pdfs.entrega', [
            'os' => $ordemServico,
            'loja' => $ordemServico->loja,
            'verFinanceiro' => $request->user()->can('receber', $ordemServico),
        ])->setPaper('a4');

        return $pdf->stream("entrega-{$ordemServico->numeroFormatado()}.pdf");
    }

    public function etiqueta(Request $request, OrdemServico $ordemServico): Response
    {
        $this->authorize('view', $ordemServico);
        $ordemServico->load(['cliente', 'aparelho', 'loja']);

        $qr = $this->qrSvg(route('os.show', $ordemServico));

        $pdf = Pdf::loadView('pdfs.etiqueta', [
            'os' => $ordemServico,
            'loja' => $ordemServico->loja,
            'qrSvg' => $qr,
        ])->setPaper([0, 0, 170.08, 113.39], 'landscape'); // 60x40mm em pontos

        return $pdf->stream("etiqueta-{$ordemServico->numeroFormatado()}.pdf");
    }

    public function etiquetasLote(Request $request): Response
    {
        $user = $request->user();
        $this->authorize('viewAny', OrdemServico::class);

        $validated = $request->validate([
            'ids' => ['required', 'array', 'min:1', 'max:12'],
            'ids.*' => ['integer'],
        ]);

        $ordens = OrdemServico::query()
            ->where('loja_id', $user->loja_id)
            ->whereIn('id', $validated['ids'])
            ->with(['cliente', 'aparelho'])
            ->get();

        $itens = $ordens->map(fn (OrdemServico $os) => [
            'os' => $os,
            'qrSvg' => $this->qrSvg(route('os.show', $os)),
        ])->all();

        $pdf = Pdf::loadView('pdfs.etiquetas-a4', [
            'itens' => $itens,
        ])->setPaper('a4');

        return $pdf->stream('etiquetas-bancada.pdf');
    }

    private function qrSvg(string $url): string
    {
        $renderer = new ImageRenderer(
            new RendererStyle(120, 0),
            new SvgImageBackEnd
        );
        $writer = new Writer($renderer);

        return $writer->writeString($url);
    }
}
