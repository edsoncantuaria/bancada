<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('convites', function (Blueprint $table) {
            $table->id();
            $table->foreignId('loja_id')->constrained('lojas')->cascadeOnDelete();
            $table->string('nome');
            $table->string('email');
            $table->string('papel', 20);
            $table->string('token', 64)->unique();
            $table->timestamp('expira_em');
            $table->timestamp('aceito_em')->nullable();
            $table->foreignId('convidado_por')->constrained('users')->cascadeOnDelete();
            $table->timestamps();

            $table->index(['loja_id', 'email']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('convites');
    }
};
