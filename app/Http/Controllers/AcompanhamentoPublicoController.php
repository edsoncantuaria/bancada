<?php

namespace App\Http\Controllers;

use App\Domain\OS\StatusOS;
use App\Models\OrdemServico;
use Illuminate\View\View;

class AcompanhamentoPublicoController extends Controller
{
    public function show(string $token): View
    {
        $os = OrdemServico::query()
            ->where('token_acompanhamento', $token)
            ->with(['loja', 'cliente', 'aparelho', 'eventos', 'versoesOrcamento'])
            ->firstOrFail();

        $nomePartes = preg_split('/\s+/', trim($os->cliente->nome)) ?: ['Cliente'];
        $clienteMascarado = $nomePartes[0].' ***';

        $versaoVigente = $os->versaoVigente();
        $ultimaVersao = $os->ultimaVersaoOrcamento();

        // Só mudanças de status são públicas; registros internos (pagamento, diagnóstico, edição) não.
        $eventosPublicos = $os->eventos
            ->filter(fn ($ev): bool => $ev->de_status !== $ev->para_status)
            ->sortByDesc('created_at')
            ->values()
            ->map(fn ($ev): array => [
                'status' => $ev->para_status,
                'label' => StatusOS::label($ev->para_status),
                'quando' => $ev->created_at->format('d/m/Y H:i'),
                'descricao' => StatusOS::descricaoPublica($ev->para_status),
            ]);

        return view('public.acompanhamento', [
            'os' => $os,
            'loja' => $os->loja,
            'clienteMascarado' => $clienteMascarado,
            'estacoes' => StatusOS::colunasQuadro(),
            'indiceAtual' => array_search($os->status, StatusOS::colunasQuadro(), true),
            'versaoVigente' => $versaoVigente,
            'ultimaVersao' => $ultimaVersao,
            'eventosPublicos' => $eventosPublicos,
        ]);
    }
}
