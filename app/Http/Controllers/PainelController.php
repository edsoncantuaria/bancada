<?php

namespace App\Http\Controllers;

use App\Domain\OS\StatusOS;
use App\Models\OrdemServico;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PainelController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();
        $this->authorize('viewAny', OrdemServico::class);

        $busca = trim((string) $request->query('q', ''));
        $tecnicoId = $request->query('tecnico');
        $prioridade = (string) $request->query('prioridade', '');

        $ordens = OrdemServico::query()
            ->where('loja_id', $user->loja_id)
            ->with(['cliente', 'aparelho', 'tecnico'])
            ->when($prioridade !== '', fn ($q) => $q->where('prioridade', $prioridade))
            ->when($tecnicoId, fn ($q) => $q->where('tecnico_id', $tecnicoId))
            ->when($busca !== '', function ($q) use ($busca): void {
                $q->where(function ($qq) use ($busca): void {
                    $qq->where('defeito_relatado', 'like', "%{$busca}%")
                        ->orWhereHas('cliente', fn ($c) => $c->where('nome', 'like', "%{$busca}%"))
                        ->orWhereHas('aparelho', function ($a) use ($busca): void {
                            $a->where('modelo', 'like', "%{$busca}%")
                                ->orWhere('marca', 'like', "%{$busca}%");
                        });
                });
            })
            ->latest()
            ->get()
            ->groupBy('status');

        $tecnicos = User::query()->where('loja_id', $user->loja_id)->where('ativo', true)->orderBy('name')->get();

        return view('painel', [
            'colunas' => StatusOS::colunasQuadro(),
            'ordensPorStatus' => $ordens,
            'tecnicos' => $tecnicos,
            'filtros' => [
                'q' => $busca,
                'tecnico' => $tecnicoId,
                'prioridade' => $prioridade,
            ],
        ]);
    }
}
