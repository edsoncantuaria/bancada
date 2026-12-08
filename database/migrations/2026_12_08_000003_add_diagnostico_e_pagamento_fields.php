<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ordens_servico', function (Blueprint $table): void {
            $table->text('diagnostico_tecnico')->nullable()->after('defeito_relatado');
            $table->string('plano_pagamento', 30)->nullable()->after('valor_recebido_centavos');
            $table->unsignedTinyInteger('plano_parcelas')->nullable()->after('plano_pagamento');
        });

        Schema::create('parcelas', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('loja_id')->constrained('lojas')->cascadeOnDelete();
            $table->foreignId('ordem_servico_id')->constrained('ordens_servico')->cascadeOnDelete();
            $table->unsignedTinyInteger('numero');
            $table->unsignedTinyInteger('total_parcelas');
            $table->string('tipo', 30)->default('parcela'); // a_vista | entrada | restante | parcela
            $table->unsignedInteger('valor_centavos');
            $table->date('vencimento');
            $table->string('status', 20)->default('pendente'); // pendente | paga
            $table->date('pago_em')->nullable();
            $table->timestamps();

            $table->index(['loja_id', 'status', 'vencimento']);
            $table->index(['ordem_servico_id', 'numero']);
        });

        Schema::table('pagamentos', function (Blueprint $table): void {
            $table->foreignId('loja_id')->nullable()->after('id')->constrained('lojas')->cascadeOnDelete();
            $table->foreignId('parcela_id')->nullable()->after('ordem_servico_id')->constrained('parcelas')->nullOnDelete();
            $table->string('tipo', 30)->default('a_vista')->after('parcela_id'); // a_vista | entrada | parcela | resto | parcial
            $table->string('numero_recibo', 40)->nullable()->after('tipo');
            $table->timestamp('cancelado_em')->nullable()->after('created_by');
            $table->foreignId('cancelado_por')->nullable()->after('cancelado_em')->constrained('users')->nullOnDelete();
            $table->string('motivo_cancelamento', 500)->nullable()->after('cancelado_por');

            $table->index(['loja_id', 'recebido_em']);
            $table->unique(['loja_id', 'numero_recibo']);
        });

        // Preenche loja_id e numero_recibo para pagamentos já existentes.
        $pagamentos = DB::table('pagamentos')
            ->join('ordens_servico', 'ordens_servico.id', '=', 'pagamentos.ordem_servico_id')
            ->select('pagamentos.id', 'ordens_servico.loja_id')
            ->orderBy('pagamentos.id')
            ->get();

        $seqPorLoja = [];
        foreach ($pagamentos as $row) {
            $lojaId = (int) $row->loja_id;
            $seqPorLoja[$lojaId] = ($seqPorLoja[$lojaId] ?? 0) + 1;
            DB::table('pagamentos')
                ->where('id', $row->id)
                ->update([
                    'loja_id' => $lojaId,
                    'numero_recibo' => 'REC-'.str_pad((string) $seqPorLoja[$lojaId], 4, '0', STR_PAD_LEFT),
                ]);
        }
    }

    public function down(): void
    {
        Schema::table('pagamentos', function (Blueprint $table): void {
            $table->dropUnique(['loja_id', 'numero_recibo']);
            $table->dropIndex(['loja_id', 'recebido_em']);
            $table->dropConstrainedForeignId('cancelado_por');
            $table->dropConstrainedForeignId('parcela_id');
            $table->dropConstrainedForeignId('loja_id');
            $table->dropColumn(['tipo', 'numero_recibo', 'cancelado_em', 'motivo_cancelamento']);
        });

        Schema::dropIfExists('parcelas');

        Schema::table('ordens_servico', function (Blueprint $table): void {
            $table->dropColumn(['diagnostico_tecnico', 'plano_pagamento', 'plano_parcelas']);
        });
    }
};
