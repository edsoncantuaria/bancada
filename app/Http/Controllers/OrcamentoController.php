<?php

namespace App\Http\Controllers;

use App\Domain\Pagamento\Moeda;
use App\Models\OrdemServico;
use App\Models\VersaoOrcamento;
use App\Services\OrcamentoService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class OrcamentoController extends Controller
{
    public function salvar(Request $request, OrdemServico $ordemServico, OrcamentoService $orcamento): RedirectResponse
    {
        $this->authorize('orcar', $ordemServico);

        $lojaId = (int) $request->user()->loja_id;

        $validated = $request->validate([
            'itens' => ['required', 'array', 'min:1'],
            'itens.*.peca_id' => ['nullable', 'integer', Rule::exists('pecas', 'id')->where('loja_id', $lojaId)],
            'itens.*.tipo' => ['required', Rule::in(['peca', 'servico'])],
            'itens.*.descricao' => ['required', 'string', 'max:160'],
            'itens.*.quantidade' => ['required', 'integer', 'min:1', 'max:9999'],
            'itens.*.valor_unitario' => ['required', 'string', 'max:20'],
            'itens.*.custo' => ['nullable', 'string', 'max:20'],
            'desconto_tipo' => ['nullable', Rule::in(['valor', 'percentual'])],
            'desconto_valor' => ['nullable', 'string', 'max:20'],
            'garantia_dias' => ['nullable', 'integer', 'min:0', 'max:3650'],
            'prazo_entrega_dias' => ['nullable', 'integer', 'min:0', 'max:365'],
            'observacoes' => ['nullable', 'string', 'max:2000'],
        ]);

        $itens = [];
        foreach ($validated['itens'] as $item) {
            $valor = Moeda::paraCentavos($item['valor_unitario']);
            if ($valor === null || $valor < 0) {
                return back()->withErrors(['orcamento' => __('Invalid unit price in the quote.')])->withInput();
            }
            $custo = isset($item['custo']) && trim((string) $item['custo']) !== ''
                ? Moeda::paraCentavos((string) $item['custo'])
                : null;
            if (isset($item['custo']) && trim((string) $item['custo']) !== '' && ($custo === null || $custo < 0)) {
                return back()->withErrors(['orcamento' => __('Invalid cost in the quote.')])->withInput();
            }
            $itens[] = [
                'peca_id' => isset($item['peca_id']) && $item['peca_id'] !== '' ? (int) $item['peca_id'] : null,
                'tipo' => $item['tipo'],
                'descricao' => $item['descricao'],
                'quantidade' => (int) $item['quantidade'],
                'valor_unitario_centavos' => $valor,
                'custo_centavos' => $custo,
            ];
        }

        $descontoTipo = $validated['desconto_tipo'] ?? null;
        $descontoValorRaw = trim((string) ($validated['desconto_valor'] ?? ''));
        $descontoValor = 0;
        if ($descontoTipo !== null && $descontoValorRaw !== '') {
            if ($descontoTipo === 'percentual') {
                $descontoValor = (int) round((float) str_replace(',', '.', $descontoValorRaw));
                if ($descontoValor < 0 || $descontoValor > 100) {
                    return back()->withErrors(['desconto_valor' => __('A percentage discount must be between 0 and 100.')])->withInput();
                }
            } else {
                $parsed = Moeda::paraCentavos($descontoValorRaw);
                if ($parsed === null || $parsed < 0) {
                    return back()->withErrors(['desconto_valor' => __('Invalid discount amount.')])->withInput();
                }
                $descontoValor = $parsed;
            }
        } else {
            $descontoTipo = null;
        }

        $orcamento->salvarRascunho(
            $ordemServico,
            $itens,
            $descontoTipo,
            $descontoValor,
            isset($validated['garantia_dias']) ? (int) $validated['garantia_dias'] : null,
            isset($validated['prazo_entrega_dias']) ? (int) $validated['prazo_entrega_dias'] : null,
            $validated['observacoes'] ?? null,
        );

        return redirect()->route('os.show', $ordemServico)->with('tab', 'quote')->with('status', __('Quote saved as a draft.'));
    }

    public function enviar(Request $request, OrdemServico $ordemServico, VersaoOrcamento $versao, OrcamentoService $orcamento): RedirectResponse
    {
        $this->authorize('orcar', $ordemServico);
        abort_unless($versao->ordem_servico_id === $ordemServico->id, 404);

        $orcamento->enviar($versao, $request->user());

        return redirect()->route('os.show', $ordemServico)->with('tab', 'quote')->with('status', __('Quote sent. The customer link is ready.'));
    }
}
