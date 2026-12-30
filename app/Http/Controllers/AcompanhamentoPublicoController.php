<?php

namespace App\Http\Controllers;

use App\Domain\OS\StatusOS;
use App\Http\Controllers\Concerns\AbrePorLink;
use App\Models\OrdemServico;
use App\Services\AcessoPublico;
use App\Support\LinkAssinado;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class AcompanhamentoPublicoController extends Controller
{
    use AbrePorLink;

    public function show(string $token, AcessoPublico $acesso): Response
    {
        $os = $this->localizar($token);
        if ($os === null) {
            return $this->indisponivel(null, 404);
        }
        if ($os->token_acompanhamento_expira_em?->isPast()) {
            return $this->indisponivel($os->loja, 410);
        }
        if (! $acesso->confirmado($token)) {
            return $this->pedirConfirmacao($os->loja, __('Repair tracking'), $os->token_acompanhamento_expira_em?->format('d/m/Y'),
                $acesso->desafio($os)['tipo'], route('acompanhamento.publico.confirmar', ['token' => $token, 'lang' => app()->getLocale()]));
        }

        $nomePartes = preg_split('/\s+/', trim($os->cliente->nome)) ?: [__('Customer')];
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
                'label' => __(StatusOS::label($ev->para_status)),
                'quando' => $ev->created_at->format('d/m/Y H:i'),
                'descricao' => __(StatusOS::descricaoPublica($ev->para_status)),
            ]);

        return response()->view('public.acompanhamento', [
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

    public function confirmar(Request $request, string $token, AcessoPublico $acesso): Response|RedirectResponse
    {
        $os = $this->localizar($token);
        if ($os === null) {
            return $this->indisponivel(null, 404);
        }
        if ($os->token_acompanhamento_expira_em?->isPast()) {
            return $this->indisponivel($os->loja, 410);
        }

        return $this->conferirIdentidade($request, $acesso, $os->loja, $token, $acesso->desafio($os)['esperado'],
            route('acompanhamento.publico', ['token' => $token, 'lang' => app()->getLocale()]));
    }

    private function localizar(string $token): ?OrdemServico
    {
        if (! LinkAssinado::valido(LinkAssinado::ACOMPANHAMENTO, $token)) {
            return null;
        }

        return OrdemServico::query()
            ->where('token_acompanhamento', LinkAssinado::hash($token))
            ->with(['loja', 'cliente', 'aparelho', 'eventos', 'versoesOrcamento'])
            ->first();
    }
}
