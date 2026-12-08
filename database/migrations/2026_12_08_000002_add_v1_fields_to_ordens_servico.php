<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ordens_servico', function (Blueprint $table): void {
            $table->string('token_acompanhamento', 64)->nullable()->unique()->after('numero');
            $table->json('checklist_saida')->nullable()->after('checklist_estado');
            $table->text('laudo_tecnico')->nullable()->after('observacoes_internas');
        });

        // Preenche tokens para OS já existentes.
        DB::table('ordens_servico')->whereNull('token_acompanhamento')->orderBy('id')->chunk(100, function ($rows): void {
            foreach ($rows as $row) {
                DB::table('ordens_servico')
                    ->where('id', $row->id)
                    ->update(['token_acompanhamento' => Str::random(32)]);
            }
        });
    }

    public function down(): void
    {
        Schema::table('ordens_servico', function (Blueprint $table): void {
            $table->dropUnique(['token_acompanhamento']);
            $table->dropColumn(['token_acompanhamento', 'checklist_saida', 'laudo_tecnico']);
        });
    }
};
