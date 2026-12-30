<?php

namespace App\Http\Controllers\Concerns;

use App\Models\Loja;
use App\Services\AcessoPublico;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/** Respostas comuns das páginas abertas por link assinado. */
trait AbrePorLink
{
    /** Sem dado algum além de quem emitiu (quando dá para identificar). */
    private function indisponivel(?Loja $loja, int $status): Response
    {
        return response()->view('public.indisponivel', ['loja' => $loja, 'status' => $status], $status);
    }

    private function pedirConfirmacao(Loja $loja, string $documento, ?string $validade, string $tipo, string $action): Response
    {
        return response()->view('public.confirmar', compact('loja', 'documento', 'validade', 'tipo', 'action'));
    }

    private function conferirIdentidade(Request $request, AcessoPublico $acesso, Loja $loja, string $token, string $esperado, string $volta): Response|RedirectResponse
    {
        $informado = (string) $request->validate(['codigo' => ['required', 'string', 'max:255']])['codigo'];

        if (! $acesso->registrarTentativa($token, (string) $request->ip())) {
            return $this->indisponivel($loja, 429);
        }
        if (! $acesso->confere($esperado, $informado)) {
            return redirect($volta)->withErrors(['codigo' => __('That does not match our records. Check it and try again.')]);
        }

        $request->session()->regenerate();
        $acesso->confirmar($token);

        return redirect($volta);
    }
}
