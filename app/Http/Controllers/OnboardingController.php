<?php

namespace App\Http\Controllers;

use App\Domain\Document\Cnpj;
use App\Models\Loja;
use App\Models\User;
use App\Rules\CpfOrCnpj;
use App\Rules\Telefone;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OnboardingController extends Controller
{
    public function create(Request $request): View|RedirectResponse
    {
        if ($request->user()->loja_id !== null) {
            return redirect()->route('painel');
        }

        return view('onboarding');
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        if ($user->loja_id !== null) {
            return redirect()->route('painel');
        }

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
        $loja = Loja::query()->create([
            'nome' => $validated['nome'],
            'cnpj_cpf' => $cnpjCpf ? Cnpj::format(Cnpj::digits($cnpjCpf)) : null,
            'telefone_whatsapp' => $this->soDigitos($validated['telefone_whatsapp'] ?? null),
            'endereco' => $validated['endereco'] ?? null,
            'termo_entrada_padrao' => $validated['termo_entrada_padrao'] ?? null,
            'garantia_padrao_dias' => $validated['garantia_padrao_dias'],
            'validade_orcamento_dias' => $validated['validade_orcamento_dias'],
        ]);

        $user->update(['loja_id' => $loja->id, 'papel' => User::PAPEL_DONO]);

        return redirect()->route('painel')->with('status', __('Shop created. Welcome to Bancada.'));
    }

    private function soDigitos(?string $valor): ?string
    {
        $digits = preg_replace('/\D/', '', (string) $valor);

        return $digits !== '' ? $digits : null;
    }
}
