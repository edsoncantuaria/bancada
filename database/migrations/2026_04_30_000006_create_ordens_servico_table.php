<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ordens_servico', function (Blueprint $table) {
            $table->id();
            $table->foreignId('loja_id')->constrained('lojas')->cascadeOnDelete();
            $table->foreignId('cliente_id')->constrained('clientes')->restrictOnDelete();
            $table->foreignId('tecnico_id')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedInteger('numero');
            $table->string('status', 30)->default('recebido');
            $table->string('prioridade', 10)->default('normal');
            $table->text('defeito_relatado');
            $table->json('checklist_estado')->nullable();
            $table->boolean('informou_senha')->default(false);
            $table->date('prazo_estimado')->nullable();
            $table->text('observacoes_internas')->nullable();
            $table->text('mensagem_ao_cliente')->nullable();
            $table->unsignedSmallInteger('garantia_dias')->nullable();
            $table->text('motivo_cancelamento')->nullable();
            $table->timestamp('entregue_em')->nullable();
            $table->string('forma_pagamento', 30)->nullable();
            $table->unsignedInteger('valor_recebido_centavos')->nullable();
            $table->foreignId('os_original_id')->nullable()->constrained('ordens_servico')->nullOnDelete();
            $table->timestamps();

            $table->unique(['loja_id', 'numero']);
            $table->index(['loja_id', 'status']);
            $table->index(['loja_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ordens_servico');
    }
};
