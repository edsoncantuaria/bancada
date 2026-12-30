<?php

namespace App\Http\Controllers;

use App\Domain\OS\StatusOS;
use App\Http\Controllers\Concerns\AbrePorLink;
use App\Models\VersaoOrcamento;
use App\Services\AcessoPublico;
use App\Services\OrcamentoService;
use App\Support\LinkAssinado;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class OrcamentoPublicoController extends Controller
{
    use AbrePorLink;

    public function show(string $token, AcessoPublico $acesso): Response
    {
        $versao = $this->localizar($token);
        if ($versao === null) {
            return $this->indisponivel(null, 404);
        }

        $os = $versao->ordemServico;
        if ($versao->tokenExpirado()) {
            return $this->indisponivel($os->loja, 410);
        }
        if (! $acesso->confirmado($token)) {
            return $this->pedirConfirmacao($os->loja, __('Repair quote'), $versao->token_expira_em?->format('d/m/Y'),
                $acesso->desafio($os)['tipo'], $this->url('orcamento.publico.confirmar', $token));
        }

        return response()->view('public.orcamento', [
            'versao' => $versao->load('itens'),
            'os' => $os,
            'loja' => $os->loja,
            'action' => $this->url('orcamento.publico.decidir', $token),
            'podeDecidir' => $versao->vigente() && $os->status === StatusOS::AGUARDANDO_APROVACAO,
        ]);
    }

    public function confirmar(Request $request, string $token, AcessoPublico $acesso): Response|RedirectResponse
    {
        $versao = $this->localizar($token);
        if ($versao === null) {
            return $this->indisponivel(null, 404);
        }

        $os = $versao->ordemServico;
        if ($versao->tokenExpirado()) {
            return $this->indisponivel($os->loja, 410);
        }

        return $this->conferirIdentidade($request, $acesso, $os->loja, $token, $acesso->desafio($os)['esperado'], $this->url('orcamento.publico', $token));
    }

    public function decidir(Request $request, string $token, AcessoPublico $acesso, OrcamentoService $orcamento): Response|RedirectResponse
    {
        $versao = $this->localizar($token);
        if ($versao === null) {
            return $this->indisponivel(null, 404);
        }

        $volta = $this->url('orcamento.publico', $token);
        if ($versao->tokenExpirado()) {
            return redirect($volta)->withErrors(['link' => __('This quote link has expired. Ask the workshop for a new quote.')]);
        }
        if (! $acesso->confirmado($token)) {
            return redirect($volta)->withErrors(['link' => __('Confirm your identity again to continue.')]);
        }

        $validated = $request->validate(['decisao' => ['required', 'in:aprovar,recusar']]);
        $orcamento->decidirPublico($token, $validated['decisao'], $request->ip(), $request->userAgent());

        // A própria página mostra a decisão registrada; sem aviso duplicado.
        return redirect($volta);
    }

    private function localizar(string $token): ?VersaoOrcamento
    {
        if (! LinkAssinado::valido(LinkAssinado::ORCAMENTO, $token)) {
            return null;
        }

        return VersaoOrcamento::query()
            ->where('token_publico', LinkAssinado::hash($token))
            ->with(['ordemServico.aparelho', 'ordemServico.cliente', 'ordemServico.loja'])
            ->first();
    }

    private function url(string $rota, string $token): string
    {
        return route($rota, ['token' => $token, 'lang' => app()->getLocale()]);
    }
}
