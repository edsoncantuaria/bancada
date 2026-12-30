<?php

namespace App\Http\Controllers;

use App\Domain\Document\Cnpj;
use App\Rules\CpfOrCnpj;
use App\Rules\Telefone;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ConfiguracaoController extends Controller
{
    public function edit(Request $request): View
    {
        $loja = $request->user()->loja;
        $this->authorize('update', $loja);

        return view('configuracoes.edit', ['loja' => $loja]);
    }

    public function update(Request $request): RedirectResponse
    {
        $loja = $request->user()->loja;
        $this->authorize('update', $loja);

        $validated = $request->validate([
            'nome' => ['required', 'string', 'max:120'],
            'cnpj_cpf' => ['nullable', 'string', 'max:18', new CpfOrCnpj],
            'telefone_whatsapp' => ['nullable', 'string', 'max:20', new Telefone],
            'endereco' => ['nullable', 'string', 'max:255'],
            'termo_entrada_padrao' => ['nullable', 'string', 'max:2000'],
            'garantia_padrao_dias' => ['required', 'integer', 'min:0', 'max:3650'],
            'validade_orcamento_dias' => ['required', 'integer', 'min:1', 'max:90'],
        ]);

        $cnpjCpf = $validated['cnpj_cpf'] ?? null;
        $loja->update([
            'nome' => $validated['nome'],
            'cnpj_cpf' => $cnpjCpf ? Cnpj::format(Cnpj::digits($cnpjCpf)) : null,
            'telefone_whatsapp' => preg_replace('/\D/', '', (string) ($validated['telefone_whatsapp'] ?? '')) ?: null,
            'endereco' => $validated['endereco'] ?? null,
            'termo_entrada_padrao' => $validated['termo_entrada_padrao'] ?? null,
            'garantia_padrao_dias' => $validated['garantia_padrao_dias'],
            'validade_orcamento_dias' => $validated['validade_orcamento_dias'],
        ]);

        return redirect()->route('configuracoes.edit')->with('status', __('Settings saved.'));
    }
}
