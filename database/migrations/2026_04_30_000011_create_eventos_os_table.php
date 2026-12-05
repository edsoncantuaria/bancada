<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('eventos_os', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ordem_servico_id')->constrained('ordens_servico')->cascadeOnDelete();
            $table->foreignId('usuario_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('de_status', 30)->nullable();
            $table->string('para_status', 30);
            $table->text('nota')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();

            $table->index(['ordem_servico_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('eventos_os');
    }
};
