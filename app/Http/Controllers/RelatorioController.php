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

            fputcsv($out, [__('Bancada report')], ';');
            fputcsv($out, [__('Generated on'), now()->format('d/m/Y H:i')], ';');
            fputcsv($out, [], ';');

            fputcsv($out, [__('Orders by stage')], ';');
            fputcsv($out, [__('Stage'), __('Quantity')], ';');
            foreach ($dados['porEtapa'] as $linha) {
                fputcsv($out, [__($linha['label']), $linha['total']], ';');
            }
            fputcsv($out, [], ';');

            fputcsv($out, [__('Financial summary')], ';');
            fputcsv($out, [__('Revenue this month'), Moeda::formatar($dados['receitaMes'])], ';');
            fputcsv($out, [__('Revenue this year'), Moeda::formatar($dados['receitaAno'])], ';');
            fputcsv($out, [__('Average ticket (delivered)'), Moeda::formatar($dados['ticketMedio'])], ';');
            fputcsv($out, [__('Quote approval rate'), $dados['taxaAprovacao'].'%'], ';');
            fputcsv($out, [], ';');

            fputcsv($out, [__('Receivables')], ';');
            fputcsv($out, [__('Pending'), Moeda::formatar($dados['aReceber']['total_pendente_centavos'])], ';');
            fputcsv($out, [__('Overdue'), Moeda::formatar($dados['aReceber']['total_vencido_centavos'])], ';');
            fputcsv($out, [__('Due within 7 days'), Moeda::formatar($dados['aReceber']['vencer_7_dias_centavos'])], ';');
            fputcsv($out, [], ';');

            fputcsv($out, [__('Payments this month')], ';');
            fputcsv($out, [__('Receipt'), __('Date'), __('Order'), __('Type'), __('Instalment'), __('Method'), __('Amount'), __('State')], ';');
            foreach ($dados['pagamentosMes'] as $pg) {
                fputcsv($out, [
                    $pg->numeroReciboFormatado(),
                    $pg->recebido_em->format('d/m/Y'),
                    $pg->ordemServico->numeroFormatado(),
                    $pg->tipoLabel(),
                    $pg->rotulo_parcela ?? '',
                    $pg->formaLabel(),
                    Moeda::formatar($pg->valor_centavos),
                    $pg->estaCancelado() ? __('Cancelled') : __('Received'),
                ], ';');
            }
            fputcsv($out, [], ';');

            fputcsv($out, [__('Average days in the workshop by technician')], ';');
            fputcsv($out, [__('Technician'), __('Delivered orders'), __('Average (days)')], ';');
            foreach ($dados['tempoPorTecnico'] as $linha) {
                fputcsv($out, [$linha['nome'], $linha['quantidade'], $linha['media_dias']], ';');
            }
            fputcsv($out, [], ';');

            fputcsv($out, [__('Most used parts and services')], ';');
            fputcsv($out, [__('Type'), __('Description'), __('Quantity')], ';');
            foreach ($dados['itensMaisUsados'] as $item) {
                fputcsv($out, [$item->tipo === 'peca' ? __('Part') : __('Service'), $item->descricao, $item->quantidade_total], ';');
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
                'forma' => __(Pagamento::FORMAS[$r->forma] ?? (string) $r->forma),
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
