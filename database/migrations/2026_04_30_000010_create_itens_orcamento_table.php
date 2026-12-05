<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('itens_orcamento', function (Blueprint $table) {
            $table->id();
            $table->foreignId('versao_orcamento_id')->constrained('versoes_orcamento')->cascadeOnDelete();
            $table->string('tipo', 10);
            $table->string('descricao');
            $table->unsignedSmallInteger('quantidade');
            $table->unsignedInteger('valor_unitario_centavos');
            $table->unsignedInteger('custo_centavos')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('itens_orcamento');
    }
};
