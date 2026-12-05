<?php

namespace App\Http\Controllers;

use App\Domain\OS\StatusOS;
use App\Models\VersaoOrcamento;
use App\Services\OrcamentoService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OrcamentoPublicoController extends Controller
{
    public function show(string $token): View
    {
        $versao = VersaoOrcamento::query()
            ->where('token_publico', $token)
            ->with(['itens', 'ordemServico.aparelho', 'ordemServico.cliente', 'ordemServico.loja'])
            ->firstOrFail();

        $os = $versao->ordemServico;

        return view('public.orcamento', [
            'versao' => $versao,
            'os' => $os,
            'loja' => $os->loja,
            'podeDecidir' => $versao->vigente() && ! $versao->tokenExpirado() && $os->status === StatusOS::AGUARDANDO_APROVACAO,
        ]);
    }

    public function decidir(Request $request, string $token, OrcamentoService $orcamento): RedirectResponse
    {
        $validated = $request->validate([
            'decisao' => ['required', 'in:aprovar,recusar'],
        ]);

        $resultado = $orcamento->decidirPublico(
            $token,
            $validated['decisao'],
            $request->ip(),
            $request->userAgent(),
        );

        $mensagem = $validated['decisao'] === 'aprovar'
            ? 'Orçamento aprovado. A assistência foi avisada.'
            : 'Orçamento recusado. A assistência foi avisada.';

        return redirect()->route('orcamento.publico', $resultado['versao']->token_publico)
            ->with('status', $mensagem);
    }
}
