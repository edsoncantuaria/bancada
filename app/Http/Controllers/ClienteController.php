<?php

namespace App\Http\Controllers;

use App\Domain\Document\Cnpj;
use App\Models\Cliente;
use App\Rules\CpfOrCnpj;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ClienteController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Cliente::class);
        $user = $request->user();

        $busca = trim((string) $request->query('q', ''));
        $clientes = Cliente::query()
            ->where('loja_id', $user->loja_id)
            ->when($busca !== '', function ($query) use ($busca): void {
                $query->where(function ($q) use ($busca): void {
                    $q->where('nome', 'like', "%{$busca}%")
                        ->orWhere('whatsapp', 'like', "%{$busca}%")
                        ->orWhere('cpf_cnpj', 'like', "%{$busca}%");
                });
            })
            ->withCount('ordensServico')
            ->orderBy('nome')
            ->paginate(20)
            ->withQueryString();

        return view('clientes.index', [
            'clientes' => $clientes,
            'busca' => $busca,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', Cliente::class);
        $validated = $this->validar($request);

        $cliente = Cliente::query()->create([
            'loja_id' => $request->user()->loja_id,
            ...$validated,
        ]);

        return redirect()->route('clientes.show', $cliente)->with('status', 'Cliente cadastrado.');
    }

    public function show(Request $request, Cliente $cliente): View
    {
        $this->authorize('view', $cliente);

        $cliente->load(['ordensServico' => fn ($q) => $q->with('aparelho')->latest()]);

        return view('clientes.show', ['cliente' => $cliente]);
    }

    public function update(Request $request, Cliente $cliente): RedirectResponse
    {
        $this->authorize('update', $cliente);
        $validated = $this->validar($request);
        $cliente->update($validated);

        return redirect()->route('clientes.show', $cliente)->with('status', 'Cliente atualizado.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validar(Request $request): array
    {
        $validated = $request->validate([
            'nome' => ['required', 'string', 'max:120'],
            'cpf_cnpj' => ['nullable', 'string', 'max:18', new CpfOrCnpj],
            'whatsapp' => ['nullable', 'string', 'max:20'],
            'email' => ['nullable', 'email', 'max:255'],
        ]);

        $cpfCnpj = $validated['cpf_cnpj'] ?? null;
        $validated['cpf_cnpj'] = $cpfCnpj ? Cnpj::format(Cnpj::digits($cpfCnpj)) : null;
        $validated['whatsapp'] = preg_replace('/\D/', '', (string) ($validated['whatsapp'] ?? '')) ?: null;
        $validated['email'] = $validated['email'] ?? null;

        return $validated;
    }
}
