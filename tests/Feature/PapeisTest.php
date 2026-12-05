<?php

namespace Tests\Feature;

use App\Domain\OS\StatusOS;
use App\Models\Cliente;
use App\Models\Loja;
use App\Models\OrdemServico;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PapeisTest extends TestCase
{
    use RefreshDatabase;

    public function test_apenas_dono_acessa_relatorios_e_configuracoes(): void
    {
        $loja = Loja::factory()->create();
        $dono = User::factory()->create(['loja_id' => $loja->id, 'papel' => User::PAPEL_DONO]);
        $atendente = User::factory()->create(['loja_id' => $loja->id, 'papel' => User::PAPEL_ATENDENTE]);
        $tecnico = User::factory()->create(['loja_id' => $loja->id, 'papel' => User::PAPEL_TECNICO]);

        $this->actingAs($dono)->get(route('relatorios.index'))->assertOk();
        $this->actingAs($dono)->get(route('configuracoes.edit'))->assertOk();

        $this->actingAs($atendente)->get(route('relatorios.index'))->assertForbidden();
        $this->actingAs($atendente)->get(route('configuracoes.edit'))->assertForbidden();

        $this->actingAs($tecnico)->get(route('relatorios.index'))->assertForbidden();
        $this->actingAs($tecnico)->get(route('configuracoes.edit'))->assertForbidden();
    }

    public function test_atendente_pode_criar_os_mas_tecnico_nao(): void
    {
        $loja = Loja::factory()->create();
        $atendente = User::factory()->create(['loja_id' => $loja->id, 'papel' => User::PAPEL_ATENDENTE]);
        $tecnico = User::factory()->create(['loja_id' => $loja->id, 'papel' => User::PAPEL_TECNICO]);

        $payload = [
            'cliente_nome' => 'Cliente',
            'tipo' => 'Celular',
            'defeito_relatado' => 'Defeito',
            'prioridade' => 'normal',
        ];

        $this->actingAs($tecnico)->post(route('os.store'), $payload)->assertForbidden();
        $this->actingAs($atendente)->post(route('os.store'), $payload)->assertRedirect();
    }

    public function test_tecnico_pode_orcar_mas_atendente_nao(): void
    {
        $loja = Loja::factory()->create();
        $tecnico = User::factory()->create(['loja_id' => $loja->id, 'papel' => User::PAPEL_TECNICO]);
        $atendente = User::factory()->create(['loja_id' => $loja->id, 'papel' => User::PAPEL_ATENDENTE]);
        $os = OrdemServico::factory()->create([
            'loja_id' => $loja->id,
            'cliente_id' => Cliente::factory()->create(['loja_id' => $loja->id])->id,
            'status' => StatusOS::EM_DIAGNOSTICO,
        ]);

        $payload = [
            'itens' => [['tipo' => 'servico', 'descricao' => 'Mão de obra', 'quantidade' => 1, 'valor_unitario' => '100,00']],
        ];

        $this->actingAs($atendente)->post(route('os.orcamento.salvar', $os), $payload)->assertForbidden();
        $this->actingAs($tecnico)->post(route('os.orcamento.salvar', $os), $payload)->assertRedirect();
    }
}
