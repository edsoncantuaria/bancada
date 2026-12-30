<?php

namespace App\Http\Controllers;

use App\Domain\OS\StatusOS;
use App\Models\OrdemServico;
use App\Models\Pagamento;
use App\Models\Peca;
use App\Services\PagamentoService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PainelController extends Controller
{
    public function __invoke(Request $request, PagamentoService $pagamentos): View
    {
        $user = $request->user();
        $this->authorize('viewAny', OrdemServico::class);
        $lojaId = (int) $user->loja_id;

        $ordens = OrdemServico::query()
            ->where('loja_id', $lojaId)
            ->with(['cliente', 'aparelho', 'tecnico', 'versoesOrcamento'])
            ->latest()
            ->get();

        $contagensPorEstacao = [];
        foreach (StatusOS::colunasQuadro() as $st) {
            $contagensPorEstacao[$st] = $ordens->where('status', $st)->count();
        }

        $ativas = $ordens->whereNotIn('status', [StatusOS::ENTREGUE, StatusOS::CANCELADO, StatusOS::RECUSADO]);
        $urgentes = $ativas->where('prioridade', 'urgente')->values();
        $atrasadas = $ativas->filter(fn (OrdemServico $o): bool => $o->estaAtrasada())->values();
        $prontas = $ordens->where('status', StatusOS::PRONTO)->values();

        $receitaHojeCentavos = $user->ehDono()
            ? (int) Pagamento::query()
                ->where('loja_id', $lojaId)
                ->whereNull('cancelado_em')
                ->whereDate('recebido_em', now()->toDateString())
                ->sum('valor_centavos')
            : 0;
        $entregasHoje = $ordens
            ->where('status', StatusOS::ENTREGUE)
            ->filter(fn (OrdemServico $o): bool => $o->entregue_em !== null && $o->entregue_em->isToday())
            ->count();
        $aReceber = $user->ehDono() || $user->ehAtendente() ? $pagamentos->resumoAReceber($lojaId) : null;

        $atencaoImediata = $ordens
            ->filter(fn (OrdemServico $o): bool => $o->status === StatusOS::PRONTO || ($o->prioridade === 'urgente' && ! in_array($o->status, [StatusOS::ENTREGUE, StatusOS::CANCELADO], true)) || $o->estaAtrasada())
            ->take(6)
            ->values();

        $porTecnico = $ativas
            ->groupBy(fn (OrdemServico $o): string => $o->tecnico->name ?? __('No technician'))
            ->map(fn ($grupo, string $nome): array => ['nome' => $nome, 'total' => $grupo->count()])
            ->sortByDesc('total')
            ->values();

        $pecasAlerta = Peca::query()
            ->where('loja_id', $lojaId)
            ->whereColumn('saldo', '<', 'minimo')
            ->orderBy('saldo')
            ->get();

        return view('painel', [
            'colunas' => StatusOS::colunasQuadro(),
            'contagensPorEstacao' => $contagensPorEstacao,
            'totalOrdens' => $ordens->count(),
            'totalNoTrilho' => $ordens->whereIn('status', StatusOS::colunasQuadro())->count(),
            'totalEncerradas' => $ordens->whereIn('status', [StatusOS::RECUSADO, StatusOS::CANCELADO])->count(),
            'urgentes' => $urgentes,
            'atrasadas' => $atrasadas,
            'prontas' => $prontas,
            'receitaHojeCentavos' => $receitaHojeCentavos,
            'entregasHoje' => $entregasHoje,
            'atencaoImediata' => $atencaoImediata,
            'porTecnico' => $porTecnico,
            'pecasAlerta' => $pecasAlerta,
            'aReceber' => $aReceber,
        ]);
    }
}
