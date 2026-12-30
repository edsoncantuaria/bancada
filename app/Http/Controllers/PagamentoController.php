<?php

namespace App\Http\Controllers;

use App\Domain\Pagamento\CalculadoraParcelas;
use App\Domain\Pagamento\Moeda;
use App\Models\OrdemServico;
use App\Models\Pagamento;
use App\Models\Parcela;
use App\Services\PagamentoService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PagamentoController extends Controller
{
    public function definirPlano(Request $request, OrdemServico $ordemServico, PagamentoService $pagamentos): RedirectResponse
    {
        $this->authorize('receber', $ordemServico);

        $this->normalizarDataBr($request, ['primeiro_vencimento']);

        $this->normalizarDataBr($request, ['recebido_em']);

        $validated = $request->validate([
            'plano' => ['required', Rule::in(CalculadoraParcelas::planos())],
            'num_parcelas' => ['nullable', 'integer', 'min:2', 'max:12', 'required_if:plano,'.CalculadoraParcelas::PLANO_PARCELADO],
            'primeiro_vencimento' => ['required', 'date', 'after_or_equal:'.now()->subYear()->toDateString(), 'before_or_equal:'.now()->addYear()->toDateString()],
        ], [
            'primeiro_vencimento.after_or_equal' => __('The first due date cannot be older than a year.'),
            'primeiro_vencimento.before_or_equal' => __('The first due date must be within a year.'),
            'num_parcelas.required_if' => __('Enter the number of instalments (2 to 12).'),
        ]);

        $pagamentos->definirPlano(
            $ordemServico,
            $validated['plano'],
            (int) ($validated['num_parcelas'] ?? 0),
            Carbon::parse($validated['primeiro_vencimento'])->startOfDay(),
            $request->user(),
        );

        return redirect()->route('os.show', $ordemServico)->with('tab', 'payments')->with('status', __('Payment plan saved.'));
    }

    /**
     * Registra pagamento parcial/avulso ou dá baixa em uma parcela do plano.
     */
    public function store(Request $request, OrdemServico $ordemServico, PagamentoService $pagamentos): RedirectResponse
    {
        $this->authorize('receber', $ordemServico);

        $this->normalizarDataBr($request, ['primeiro_vencimento']);

        $this->normalizarDataBr($request, ['recebido_em']);

        $validated = $request->validate([
            'parcela_id' => ['nullable', 'integer'],
            'forma' => ['required', Rule::in(array_keys(Pagamento::FORMAS))],
            'valor' => ['nullable', 'string', 'max:20'],
            'recebido_em' => ['nullable', 'date', 'before_or_equal:today', 'after_or_equal:'.$ordemServico->created_at->toDateString()],
            'observacao' => ['nullable', 'string', 'max:500'],
        ], [
            'recebido_em.before_or_equal' => __('The payment date cannot be in the future.'),
            'recebido_em.after_or_equal' => __('The payment date cannot be before the order was opened.'),
        ]);

        $parcela = null;
        $centavos = 0;
        if (! empty($validated['parcela_id'])) {
            $parcela = Parcela::query()
                ->where('ordem_servico_id', $ordemServico->id)
                ->where('loja_id', $ordemServico->loja_id)
                ->findOrFail($validated['parcela_id']);
        } else {
            $centavos = Moeda::paraCentavos((string) ($validated['valor'] ?? '')) ?? 0;
            if ($centavos <= 0) {
                throw ValidationException::withMessages(['valor' => __('Enter an amount greater than zero (e.g. 150,00).')]);
            }
        }

        $pagamento = $pagamentos->registrarPagamento(
            $ordemServico,
            $centavos,
            $validated['forma'],
            isset($validated['recebido_em']) ? Carbon::parse($validated['recebido_em']) : now(),
            $request->user(),
            $validated['observacao'] ?? null,
            $parcela,
        );

        return redirect()->route('os.show', $ordemServico)->with('tab', 'payments')
            ->with('status', __('Payment :receipt recorded: :amount.', ['receipt' => $pagamento->numeroReciboFormatado(), 'amount' => Moeda::formatar($pagamento->valor_centavos)]));
    }

    public function cancelar(Request $request, OrdemServico $ordemServico, Pagamento $pagamento, PagamentoService $pagamentos): RedirectResponse
    {
        $this->authorize('estornar', $ordemServico);
        $this->garantirPagamentoDaOS($ordemServico, $pagamento);

        $validated = $request->validate([
            'motivo_cancelamento' => ['required', 'string', 'min:3', 'max:500'],
        ], [
            'motivo_cancelamento.required' => __('Enter the reason for the refund.'),
        ]);

        $pagamentos->cancelarPagamento($ordemServico, $pagamento, $validated['motivo_cancelamento'], $request->user());

        return redirect()->route('os.show', $ordemServico)->with('tab', 'payments')->with('status', __('Payment refunded. The amount is back on the balance.'));
    }

    public function recibo(Request $request, OrdemServico $ordemServico, Pagamento $pagamento, PagamentoService $pagamentos): Response
    {
        $this->authorize('receber', $ordemServico);
        $this->garantirPagamentoDaOS($ordemServico, $pagamento);

        $ordemServico->load(['cliente', 'aparelho', 'loja']);
        $pagamento->load(['criador', 'canceladoPor']);

        $pdf = Pdf::loadView('pdfs.recibo', [
            'os' => $ordemServico,
            'loja' => $ordemServico->loja,
            'pagamento' => $pagamento,
            'saldo' => $pagamentos->saldoNoRecibo($pagamento),
        ])->setPaper('a4');

        return $pdf->stream("recibo-{$pagamento->numeroReciboFormatado()}.pdf");
    }

    private function garantirPagamentoDaOS(OrdemServico $os, Pagamento $pagamento): void
    {
        abort_unless((int) $pagamento->ordem_servico_id === (int) $os->id, 404);
    }

    /** Aceita dd/mm/aaaa (campo próprio) e Y-m-d (API/testes). */
    private function normalizarDataBr(Request $request, array $campos): void
    {
        foreach ($campos as $campo) {
            $valor = $request->input($campo);
            if (is_string($valor) && preg_match('#^(\d{2})/(\d{2})/(\d{4})$#', trim($valor), $m)) {
                $request->merge([$campo => "{$m[3]}-{$m[2]}-{$m[1]}"]);
            }
        }
    }
}
