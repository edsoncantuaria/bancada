<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('alocacoes_pagamento', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('pagamento_id')->constrained('pagamentos')->cascadeOnDelete();
            $table->foreignId('parcela_id')->constrained('parcelas')->cascadeOnDelete();
            $table->unsignedInteger('valor_centavos');
            $table->timestamps();

            $table->unique(['pagamento_id', 'parcela_id']);
        });

        Schema::table('parcelas', function (Blueprint $table): void {
            // Parcela fora do plano atual: some da ficha, mas continua ligada aos recibos.
            $table->timestamp('substituida_em')->nullable()->after('pago_em');
        });

        Schema::table('pagamentos', function (Blueprint $table): void {
            // Fotografia do recibo no momento da emissão: nunca é recalculada.
            $table->unsignedInteger('recibo_total_centavos')->nullable();
            $table->unsignedInteger('recibo_pago_centavos')->nullable();
            $table->unsignedInteger('recibo_saldo_centavos')->nullable();
            $table->string('rotulo_parcela', 80)->nullable();
        });

        Schema::table('lojas', function (Blueprint $table): void {
            $table->unsignedInteger('ultimo_recibo')->default(0);
        });

        Schema::table('versoes_orcamento', function (Blueprint $table): void {
            // Preenchido quando a equipe registra a decisão no balcão (telefone/WhatsApp).
            $table->foreignId('decidido_por')->nullable()->after('decidido_em')->constrained('users')->nullOnDelete();
        });

        $this->aprovarVersoesDeAprovacoesManuais();
        $this->preencherAlocacoes();
        $this->preencherRecibos();
    }

    public function down(): void
    {
        Schema::table('versoes_orcamento', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('decidido_por');
        });
        Schema::table('lojas', function (Blueprint $table): void {
            $table->dropColumn('ultimo_recibo');
        });
        Schema::table('pagamentos', function (Blueprint $table): void {
            $table->dropColumn(['recibo_total_centavos', 'recibo_pago_centavos', 'recibo_saldo_centavos', 'rotulo_parcela']);
        });
        Schema::table('parcelas', function (Blueprint $table): void {
            $table->dropColumn('substituida_em');
        });
        Schema::dropIfExists('alocacoes_pagamento');
    }

    /**
     * OS movida à mão para Aprovado sem marcar o orçamento (total ficava R$ 0,00).
     * Só as ainda abertas são corrigidas; OS entregue não é reescrita.
     */
    private function aprovarVersoesDeAprovacoesManuais(): void
    {
        $ordens = DB::table('ordens_servico')
            ->whereIn('status', ['aprovado', 'em_conserto', 'pronto'])
            ->whereNotExists(fn ($q) => $q->from('versoes_orcamento')
                ->whereColumn('versoes_orcamento.ordem_servico_id', 'ordens_servico.id')
                ->where('versoes_orcamento.status', 'aprovado'))
            ->pluck('id');

        foreach ($ordens as $osId) {
            // Sem o evento de aprovação no histórico não há evidência: não aprova nada.
            $evento = DB::table('eventos_os')
                ->where('ordem_servico_id', $osId)
                ->where('de_status', 'aguardando_aprovacao')
                ->where('para_status', 'aprovado')
                ->orderByDesc('id')
                ->first();
            $versaoId = DB::table('versoes_orcamento')
                ->where('ordem_servico_id', $osId)
                ->where('status', 'enviado')
                ->orderByDesc('numero_versao')
                ->value('id');

            if ($evento === null || $versaoId === null) {
                continue;
            }

            DB::table('versoes_orcamento')->where('id', $versaoId)->update([
                'status' => 'aprovado',
                'decidido_em' => $evento->created_at,
                'decidido_por' => $evento->usuario_id,
            ]);
        }
    }

    private function preencherAlocacoes(): void
    {
        $pagamentos = DB::table('pagamentos')
            ->join('parcelas', 'parcelas.id', '=', 'pagamentos.parcela_id')
            ->select('pagamentos.id', 'pagamentos.parcela_id', 'pagamentos.valor_centavos', 'parcelas.numero', 'parcelas.total_parcelas')
            ->get();

        foreach ($pagamentos as $pg) {
            DB::table('alocacoes_pagamento')->insert([
                'pagamento_id' => $pg->id,
                'parcela_id' => $pg->parcela_id,
                'valor_centavos' => $pg->valor_centavos,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            DB::table('pagamentos')->where('id', $pg->id)->update(['rotulo_parcela' => $pg->numero.'/'.$pg->total_parcelas]);
        }
    }

    private function preencherRecibos(): void
    {
        $pagoPorOs = [];
        $ultimoPorLoja = [];

        foreach (DB::table('pagamentos')->orderBy('id')->get() as $pg) {
            $osId = (int) $pg->ordem_servico_id;
            $ativo = $pg->cancelado_em === null;
            $pago = ($pagoPorOs[$osId] ?? 0) + ($ativo ? (int) $pg->valor_centavos : 0);
            $pagoPorOs[$osId] = $pago;

            $total = (int) (DB::table('versoes_orcamento')
                ->where('ordem_servico_id', $osId)
                ->where('status', 'aprovado')
                ->orderByDesc('numero_versao')
                ->value('total_centavos')
                ?? DB::table('ordens_servico')->where('id', $osId)->value('valor_recebido_centavos')
                ?? $pago);

            DB::table('pagamentos')->where('id', $pg->id)->update([
                'recibo_total_centavos' => $total,
                'recibo_pago_centavos' => $pago,
                'recibo_saldo_centavos' => max(0, $total - $pago),
            ]);

            if ($pg->loja_id !== null && preg_match('/(\d+)$/', (string) $pg->numero_recibo, $m) === 1) {
                $ultimoPorLoja[$pg->loja_id] = max($ultimoPorLoja[$pg->loja_id] ?? 0, (int) $m[1]);
            }
        }

        foreach ($ultimoPorLoja as $lojaId => $ultimo) {
            DB::table('lojas')->where('id', $lojaId)->update(['ultimo_recibo' => $ultimo]);
        }
    }
};
