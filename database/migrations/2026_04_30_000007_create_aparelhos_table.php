<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('aparelhos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ordem_servico_id')->constrained('ordens_servico')->cascadeOnDelete();
            $table->string('tipo', 60);
            $table->string('marca', 80)->nullable();
            $table->string('modelo', 120)->nullable();
            $table->string('serie_imei', 120)->nullable();
            $table->string('cor', 40)->nullable();
            $table->text('acessorios')->nullable();
            $table->timestamps();

            $table->unique('ordem_servico_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('aparelhos');
    }
};
