<?php

namespace App\Http\Controllers;

use App\Domain\Pagamento\Moeda;
use App\Models\MovimentacaoPeca;
use App\Models\Peca;
use App\Services\EstoquePecaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PecaController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Peca::class);
        $lojaId = (int) $request->user()->loja_id;
        $filtro = (string) $request->query('filtro', 'todas');

        $todasPecas = Peca::query()
            ->where('loja_id', $lojaId)
            ->orderBy('sku')
            ->get();

        $totalItens = $todasPecas->count();
        $totalAlerta = $todasPecas->filter(fn (Peca $p): bool => $p->emAlerta())->count();
        $totalZeradas = $todasPecas->filter(fn (Peca $p): bool => $p->semEstoque())->count();

        $pecas = $filtro === 'alerta'
            ? $todasPecas->filter(fn (Peca $p): bool => $p->emAlerta())->values()
            : $todasPecas;

        $movimentacoes = MovimentacaoPeca::query()
            ->where('loja_id', $lojaId)
            ->with(['peca', 'ordemServico'])
            ->latest()
            ->limit(15)
            ->get();

        $maisUsadas = MovimentacaoPeca::query()
            ->where('movimentacoes_peca.loja_id', $lojaId)
            ->where('movimentacoes_peca.tipo', MovimentacaoPeca::TIPO_BAIXA_AUTOMATICA)
            ->where('movimentacoes_peca.created_at', '>=', now()->subDays(30))
            ->join('pecas', 'pecas.id', '=', 'movimentacoes_peca.peca_id')
            ->select('pecas.sku', 'pecas.nome', DB::raw('SUM(ABS(movimentacoes_peca.quantidade)) as total_usado'))
            ->groupBy('pecas.id', 'pecas.sku', 'pecas.nome')
            ->orderByDesc('total_usado')
            ->limit(5)
            ->get();

        $reservasPorPeca = MovimentacaoPeca::query()
            ->where('loja_id', $lojaId)
            ->where('tipo', MovimentacaoPeca::TIPO_RESERVA)
            ->whereNotNull('ordem_servico_id')
            ->with('ordemServico')
            ->latest()
            ->get()
            ->groupBy('peca_id');

        return view('pecas.index', [
            'pecas' => $pecas,
            'todasPecas' => $todasPecas,
            'filtro' => $filtro,
            'totalItens' => $totalItens,
            'totalAlerta' => $totalAlerta,
            'totalZeradas' => $totalZeradas,
            'movimentacoes' => $movimentacoes,
            'maisUsadas' => $maisUsadas,
            'reservasPorPeca' => $reservasPorPeca,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', Peca::class);
        $lojaId = (int) $request->user()->loja_id;

        $validated = $request->validate([
            'sku' => [
                'required',
                'string',
                'max:40',
                Rule::unique('pecas', 'sku')->where('loja_id', $lojaId),
            ],
            'nome' => ['required', 'string', 'max:160'],
            'categoria' => ['nullable', 'string', 'max:60'],
            'saldo' => ['required', 'integer', 'min:0', 'max:99999'],
            'minimo' => ['required', 'integer', 'min:0', 'max:99999'],
            'custo' => ['nullable', 'string', 'max:20'],
            'venda' => ['required', 'string', 'max:20'],
        ]);

        $custo = Moeda::paraCentavos((string) ($validated['custo'] ?? '')) ?? 0;
        $venda = Moeda::paraCentavos((string) $validated['venda']);
        if ($venda === null || $venda < 0) {
            return back()->withErrors(['venda' => 'Informe um preço de venda válido.'])->withInput();
        }

        $peca = Peca::query()->create([
            'loja_id' => $lojaId,
            'sku' => strtoupper(trim($validated['sku'])),
            'nome' => trim($validated['nome']),
            'categoria' => $validated['categoria'] ? trim($validated['categoria']) : null,
            'saldo' => (int) $validated['saldo'],
            'minimo' => (int) $validated['minimo'],
            'custo_centavos' => max(0, $custo),
            'venda_centavos' => $venda,
        ]);

        if ($peca->saldo > 0) {
            MovimentacaoPeca::query()->create([
                'loja_id' => $lojaId,
                'peca_id' => $peca->id,
                'usuario_id' => $request->user()->id,
                'tipo' => MovimentacaoPeca::TIPO_ENTRADA,
                'quantidade' => $peca->saldo,
                'referencia' => 'Saldo inicial',
            ]);
        }

        return redirect()->route('pecas.index')->with('status', "Peça {$peca->sku} cadastrada.");
    }

    public function entrada(Request $request, Peca $peca, EstoquePecaService $estoque): RedirectResponse
    {
        $this->authorize('update', $peca);

        $validated = $request->validate([
            'quantidade' => ['required', 'integer', 'min:1', 'max:99999'],
            'referencia' => ['nullable', 'string', 'max:160'],
        ]);

        $estoque->registrarEntrada(
            $peca,
            (int) $validated['quantidade'],
            $request->user(),
            $validated['referencia'] ?? null,
        );

        return redirect()->route('pecas.index')->with('status', "Entrada registrada: +{$validated['quantidade']} un. em {$peca->sku}.");
    }

    public function ajuste(Request $request, Peca $peca, EstoquePecaService $estoque): RedirectResponse
    {
        $this->authorize('update', $peca);

        $validated = $request->validate([
            'quantidade' => ['required', 'integer', 'not_in:0', 'between:-99999,99999'],
            'motivo' => ['required', 'string', 'min:3', 'max:160'],
        ], [
            'motivo.required' => 'Informe o motivo do ajuste (ex.: perda, quebra, contagem).',
            'quantidade.not_in' => 'Informe uma quantidade diferente de zero (negativa para saída).',
        ]);

        $estoque->registrarAjuste($peca, (int) $validated['quantidade'], $validated['motivo'], $request->user());

        return redirect()->route('pecas.index')->with('status', "Ajuste registrado em {$peca->sku}: {$validated['quantidade']} un.");
    }
}
