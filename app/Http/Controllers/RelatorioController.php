<?php

namespace App\Http\Controllers;

use App\Domain\OS\StatusOS;
use App\Domain\Pagamento\Moeda;
use App\Models\ItemOrcamento;
use App\Models\MovimentacaoPeca;
use App\Models\OrdemServico;
use App\Models\Pagamento;
use App\Models\VersaoOrcamento;
use App\Services\PagamentoService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class RelatorioController extends Controller
{
    public function index(Request $request, PagamentoService $pagamentos): View
    {
        $loja = $request->user()->loja;
        $this->authorize('verRelatorios', $loja);

        $dados = $this->calcular($loja->id, $pagamentos);

        return view('relatorios.index', $dados + ['loja' => $loja]);
    }

    public function csv(Request $request, PagamentoService $pagamentos): StreamedResponse
    {
        $loja = $request->user()->loja;
        $this->authorize('verRelatorios', $loja);

        $dados = $this->calcular($loja->id, $pagamentos);
        $nome = 'relatorio-bancada-'.now()->format('Y-m-d').'.csv';

        return response()->streamDownload(function () use ($dados): void {
            $out = fopen('php://output', 'w');
            // BOM UTF-8
            fwrite($out, "\xEF\xBB\xBF");

            fputcsv($out, ['Relatório Bancada'], ';');
            fputcsv($out, ['Gerado em', now()->format('d/m/Y H:i')], ';');
            fputcsv($out, [], ';');

            fputcsv($out, ['OS por etapa'], ';');
            fputcsv($out, ['Etapa', 'Quantidade'], ';');
            foreach ($dados['porEtapa'] as $linha) {
                fputcsv($out, [$linha['label'], $linha['total']], ';');
            }
            fputcsv($out, [], ';');

            fputcsv($out, ['Resumo financeiro'], ';');
            fputcsv($out, ['Receita do mês', Moeda::formatar($dados['receitaMes'])], ';');
            fputcsv($out, ['Receita do ano', Moeda::formatar($dados['receitaAno'])], ';');
            fputcsv($out, ['Ticket médio (entregues)', Moeda::formatar($dados['ticketMedio'])], ';');
            fputcsv($out, ['Taxa de aprovação de orçamento', $dados['taxaAprovacao'].'%'], ';');
            fputcsv($out, [], ';');

            fputcsv($out, ['A receber'], ';');
            fputcsv($out, ['Pendente', Moeda::formatar($dados['aReceber']['total_pendente_centavos'])], ';');
            fputcsv($out, ['Vencido', Moeda::formatar($dados['aReceber']['total_vencido_centavos'])], ';');
            fputcsv($out, ['A vencer em 7 dias', Moeda::formatar($dados['aReceber']['vencer_7_dias_centavos'])], ';');
            fputcsv($out, [], ';');

            fputcsv($out, ['Pagamentos do mês'], ';');
            fputcsv($out, ['Recibo', 'Data', 'OS', 'Tipo', 'Parcela', 'Forma', 'Valor', 'Situação'], ';');
            foreach ($dados['pagamentosMes'] as $pg) {
                fputcsv($out, [
                    $pg->numeroReciboFormatado(),
                    $pg->recebido_em->format('d/m/Y'),
                    $pg->ordemServico->numeroFormatado(),
                    $pg->tipoLabel(),
                    $pg->rotulo_parcela ?? '',
                    $pg->formaLabel(),
                    Moeda::formatar($pg->valor_centavos),
                    $pg->estaCancelado() ? 'Cancelado' : 'Recebido',
                ], ';');
            }
            fputcsv($out, [], ';');

            fputcsv($out, ['Tempo médio na bancada por técnico (dias)'], ';');
            fputcsv($out, ['Técnico', 'OS entregues', 'Média (dias)'], ';');
            foreach ($dados['tempoPorTecnico'] as $linha) {
                fputcsv($out, [$linha['nome'], $linha['quantidade'], $linha['media_dias']], ';');
            }
            fputcsv($out, [], ';');

            fputcsv($out, ['Peças e serviços mais usados'], ';');
            fputcsv($out, ['Tipo', 'Descrição', 'Quantidade'], ';');
            foreach ($dados['itensMaisUsados'] as $item) {
                fputcsv($out, [$item->tipo === 'peca' ? 'Peça' : 'Serviço', $item->descricao, $item->quantidade_total], ';');
            }

            fclose($out);
        }, $nome, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function calcular(int $lojaId, PagamentoService $pagamentos): array
    {
        $porEtapa = [];
        $contagens = OrdemServico::query()
            ->where('loja_id', $lojaId)
            ->select('status', DB::raw('count(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status');

        foreach (StatusOS::todos() as $status) {
            $porEtapa[] = [
                'status' => $status,
                'label' => StatusOS::label($status),
                'total' => (int) ($contagens[$status] ?? 0),
            ];
        }

        $inicioMes = now()->startOfMonth();
        $inicioAno = now()->startOfYear();

        $recebido = fn ($desde) => (int) Pagamento::query()
            ->where('loja_id', $lojaId)
            ->whereNull('cancelado_em')
            ->where('recebido_em', '>=', $desde->toDateString())
            ->sum('valor_centavos');
        $receitaMes = $recebido($inicioMes);
        $receitaAno = $recebido($inicioAno);

        $recebidoPorForma = DB::table('pagamentos')
            ->where('loja_id', $lojaId)
            ->whereNull('cancelado_em')
            ->where('recebido_em', '>=', $inicioMes->toDateString())
            ->select('forma', DB::raw('SUM(valor_centavos) as total'), DB::raw('COUNT(*) as quantidade'))
            ->groupBy('forma')
            ->orderByDesc('total')
            ->get()
            ->map(fn (object $r): array => [
                'forma' => Pagamento::FORMAS[$r->forma] ?? (string) $r->forma,
                'total' => (int) $r->total,
                'quantidade' => (int) $r->quantidade,
            ])
            ->all();

        $pagamentosMes = Pagamento::query()
            ->where('loja_id', $lojaId)
            ->where('recebido_em', '>=', $inicioMes->toDateString())
            ->with(['ordemServico'])
            ->orderBy('recebido_em')
            ->orderBy('id')
            ->get();

        $entregues = OrdemServico::query()
            ->where('loja_id', $lojaId)
            ->where('status', StatusOS::ENTREGUE)
            ->whereNotNull('valor_recebido_centavos');

        $qtdEntregues = (clone $entregues)->count();
        $ticketMedio = $qtdEntregues > 0 ? (int) round(((int) (clone $entregues)->sum('valor_recebido_centavos')) / $qtdEntregues) : 0;

        $decididos = VersaoOrcamento::query()
            ->whereHas('ordemServico', fn ($q) => $q->where('loja_id', $lojaId))
            ->whereIn('status', [VersaoOrcamento::STATUS_APROVADO, VersaoOrcamento::STATUS_RECUSADO])
            ->count();
        $aprovados = VersaoOrcamento::query()
            ->whereHas('ordemServico', fn ($q) => $q->where('loja_id', $lojaId))
            ->where('status', VersaoOrcamento::STATUS_APROVADO)
            ->count();
        $taxaAprovacao = $decididos > 0 ? (int) round(($aprovados / $decididos) * 100) : 0;

        $tempoPorTecnico = DB::table('ordens_servico')
            ->where('ordens_servico.loja_id', $lojaId)
            ->where('ordens_servico.status', StatusOS::ENTREGUE)
            ->whereNotNull('ordens_servico.entregue_em')
            ->whereNotNull('ordens_servico.tecnico_id')
            ->join('users', 'users.id', '=', 'ordens_servico.tecnico_id')
            ->select('users.name', DB::raw('count(*) as quantidade'), DB::raw('AVG(max(0, julianday(ordens_servico.entregue_em) - julianday(ordens_servico.created_at))) as media_dias'))
            ->groupBy('users.id', 'users.name')
            ->orderByDesc('quantidade')
            ->get()
            ->map(fn (object $r): array => [
                'nome' => (string) $r->name,
                'quantidade' => (int) $r->quantidade,
                'media_dias' => round((float) $r->media_dias, 1),
            ])
            ->all();

        $itensMaisUsados = ItemOrcamento::query()
            ->select('tipo', 'descricao', DB::raw('SUM(quantidade) as quantidade_total'))
            ->whereHas('versaoOrcamento.ordemServico', fn ($q) => $q->where('loja_id', $lojaId))
            ->whereHas('versaoOrcamento', fn ($q) => $q->whereIn('status', [
                VersaoOrcamento::STATUS_APROVADO,
                VersaoOrcamento::STATUS_ENVIADO,
                VersaoOrcamento::STATUS_RASCUNHO,
            ]))
            ->groupBy('tipo', 'descricao')
            ->orderByDesc('quantidade_total')
            ->limit(10)
            ->get();

        $pecasMaisUsadas = MovimentacaoPeca::query()
            ->where('movimentacoes_peca.loja_id', $lojaId)
            ->where('movimentacoes_peca.tipo', MovimentacaoPeca::TIPO_BAIXA_AUTOMATICA)
            ->join('pecas', 'pecas.id', '=', 'movimentacoes_peca.peca_id')
            ->select('pecas.sku', 'pecas.nome', DB::raw('SUM(ABS(movimentacoes_peca.quantidade)) as quantidade_total'))
            ->groupBy('pecas.id', 'pecas.sku', 'pecas.nome')
            ->orderByDesc('quantidade_total')
            ->limit(8)
            ->get();

        return [
            'porEtapa' => $porEtapa,
            'receitaMes' => $receitaMes,
            'receitaAno' => $receitaAno,
            'recebidoPorForma' => $recebidoPorForma,
            'pagamentosMes' => $pagamentosMes,
            'aReceber' => $pagamentos->resumoAReceber($lojaId),
            'ticketMedio' => $ticketMedio,
            'taxaAprovacao' => $taxaAprovacao,
            'tempoPorTecnico' => $tempoPorTecnico,
            'itensMaisUsados' => $itensMaisUsados,
            'pecasMaisUsadas' => $pecasMaisUsadas,
        ];
    }
}
