<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pecas', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('loja_id')->constrained('lojas')->cascadeOnDelete();
            $table->string('sku', 40);
            $table->string('nome', 160);
            $table->string('categoria', 60)->nullable();
            $table->integer('saldo')->default(0);
            $table->integer('minimo')->default(1);
            $table->integer('custo_centavos')->default(0);
            $table->integer('venda_centavos')->default(0);
            $table->timestamps();

            $table->unique(['loja_id', 'sku']);
            $table->index(['loja_id', 'saldo']);
        });

        Schema::create('movimentacoes_peca', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('loja_id')->constrained('lojas')->cascadeOnDelete();
            $table->foreignId('peca_id')->constrained('pecas')->cascadeOnDelete();
            $table->foreignId('ordem_servico_id')->nullable()->constrained('ordens_servico')->nullOnDelete();
            $table->foreignId('usuario_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('tipo', 30);
            $table->integer('quantidade');
            $table->string('referencia', 160)->nullable();
            $table->timestamps();

            $table->index(['loja_id', 'created_at']);
            $table->index(['peca_id', 'tipo']);
        });

        Schema::table('itens_orcamento', function (Blueprint $table): void {
            $table->foreignId('peca_id')->nullable()->after('versao_orcamento_id')->constrained('pecas')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('itens_orcamento', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('peca_id');
        });
        Schema::dropIfExists('movimentacoes_peca');
        Schema::dropIfExists('pecas');
    }
};
