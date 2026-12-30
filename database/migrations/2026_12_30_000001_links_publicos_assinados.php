<?php

use App\Support\LinkAssinado;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Aditiva: as colunas de token passam a guardar o SHA-256 do link assinado e a
 * cópia recuperável fica cifrada. Links emitidos antes deixam de abrir.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('versoes_orcamento', function (Blueprint $table): void {
            $table->text('token_publico_cifrado')->nullable();
        });
        Schema::table('ordens_servico', function (Blueprint $table): void {
            $table->text('token_acompanhamento_cifrado')->nullable();
            $table->timestamp('token_acompanhamento_expira_em')->nullable();
            $table->text('pin_confirmacao')->nullable();
        });
        Schema::table('convites', function (Blueprint $table): void {
            $table->text('token_cifrado')->nullable();
        });

        $this->converter('versoes_orcamento', 'token_publico', 'token_publico_cifrado', LinkAssinado::ORCAMENTO);
        $this->converter('ordens_servico', 'token_acompanhamento', 'token_acompanhamento_cifrado', LinkAssinado::ACOMPANHAMENTO, [
            'token_acompanhamento_expira_em' => now()->addDays(30),
        ]);
        $this->converter('convites', 'token', 'token_cifrado', LinkAssinado::CONVITE);
    }

    /** @param  array<string, mixed>  $extras */
    private function converter(string $tabela, string $coluna, string $cifrada, string $tipo, array $extras = []): void
    {
        DB::table($tabela)->whereNotNull($coluna)->whereNull($cifrada)->orderBy('id')->chunkById(100, function ($linhas) use ($tabela, $coluna, $cifrada, $tipo, $extras): void {
            foreach ($linhas as $linha) {
                $token = LinkAssinado::gerar($tipo);
                DB::table($tabela)->where('id', $linha->id)->update([
                    $coluna => LinkAssinado::hash($token),
                    $cifrada => Crypt::encryptString($token),
                    ...$extras,
                ]);
            }
        });
    }

    public function down(): void
    {
        Schema::table('versoes_orcamento', function (Blueprint $table): void {
            $table->dropColumn('token_publico_cifrado');
        });
        Schema::table('ordens_servico', function (Blueprint $table): void {
            $table->dropColumn(['token_acompanhamento_cifrado', 'token_acompanhamento_expira_em', 'pin_confirmacao']);
        });
        Schema::table('convites', function (Blueprint $table): void {
            $table->dropColumn('token_cifrado');
        });
    }
};
