<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('versoes_orcamento', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ordem_servico_id')->constrained('ordens_servico')->cascadeOnDelete();
            $table->unsignedSmallInteger('numero_versao');
            $table->string('status', 20)->default('rascunho');
            $table->unsignedInteger('subtotal_centavos')->default(0);
            $table->string('desconto_tipo', 15)->nullable();
            $table->unsignedInteger('desconto_valor')->default(0);
            $table->unsignedInteger('total_centavos')->default(0);
            $table->unsignedSmallInteger('garantia_dias')->nullable();
            $table->unsignedSmallInteger('prazo_entrega_dias')->nullable();
            $table->text('observacoes')->nullable();
            $table->string('token_publico', 64)->nullable()->unique();
            $table->timestamp('token_expira_em')->nullable();
            $table->timestamp('enviado_em')->nullable();
            $table->timestamp('decidido_em')->nullable();
            $table->string('decidido_ip', 45)->nullable();
            $table->text('decidido_user_agent')->nullable();
            $table->timestamps();

            $table->unique(['ordem_servico_id', 'numero_versao']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('versoes_orcamento');
    }
};
