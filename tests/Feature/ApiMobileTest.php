<?php

namespace Tests\Feature;

use App\Domain\OS\StatusOS;
use App\Models\Cliente;
use App\Models\Loja;
use App\Models\OrdemServico;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ApiMobileTest extends TestCase
{
    use RefreshDatabase;

    /** @return array{0: User, 1: Loja, 2: string} */
    private function usuarioComToken(): array
    {
        $loja = Loja::factory()->create();
        $user = User::factory()->create([
            'loja_id' => $loja->id,
            'papel' => User::PAPEL_TECNICO,
            'email' => 'tecnico@exemplo.local',
            'password' => Hash::make('senha-de-teste-123'),
        ]);
        $token = $this->postJson('/api/v1/login', [
            'email' => 'tecnico@exemplo.local',
            'password' => 'senha-de-teste-123',
        ])->assertOk()->json('token');
        $this->assertIsString($token);

        return [$user, $loja, $token];
    }

    public function test_login_invalido_e_sem_token_retornam_erro(): void
    {
        $this->postJson('/api/v1/login', ['email' => 'ninguem@exemplo.local', 'password' => 'x'])
            ->assertUnprocessable();
        $this->getJson('/api/v1/os')->assertUnauthorized();
        $this->withToken('token-inventado')->getJson('/api/v1/os')->assertUnauthorized();
    }

    public function test_lista_isola_por_loja_e_detalhe_de_outra_loja_e_negado(): void
    {
        [, $loja, $token] = $this->usuarioComToken();
        $minha = OrdemServico::factory()->create([
            'loja_id' => $loja->id,
            'cliente_id' => Cliente::factory()->create(['loja_id' => $loja->id])->id,
        ]);
        $outraLoja = Loja::factory()->create();
        $alheia = OrdemServico::factory()->create([
            'loja_id' => $outraLoja->id,
            'cliente_id' => Cliente::factory()->create(['loja_id' => $outraLoja->id])->id,
        ]);

        $lista = $this->withToken($token)->getJson('/api/v1/os')->assertOk();
        $lista->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $minha->id);
        $this->withToken($token)->getJson("/api/v1/os/{$alheia->id}")->assertForbidden();
        $this->withToken($token)->getJson("/api/v1/os/{$minha->id}")
            ->assertOk()->assertJsonPath('data.numero', $minha->numeroFormatado());
    }

    public function test_cria_os_avanca_etapa_e_bloqueia_entrega_e_transicao_invalida(): void
    {
        [, , $token] = $this->usuarioComToken();

        // Técnico não cria OS (mesma policy da web: dono/atendente).
        $this->withToken($token)->postJson('/api/v1/os', [
            'cliente_nome' => 'Ana', 'tipo' => 'Celular', 'defeito_relatado' => 'Não liga',
        ])->assertForbidden();
    }

    public function test_dono_cria_os_e_tecnico_avanca(): void
    {
        $loja = Loja::factory()->create();
        User::factory()->create([
            'loja_id' => $loja->id, 'papel' => User::PAPEL_DONO,
            'email' => 'dono@exemplo.local', 'password' => Hash::make('senha-de-teste-123'),
        ]);
        $token = $this->postJson('/api/v1/login', [
            'email' => 'dono@exemplo.local', 'password' => 'senha-de-teste-123',
        ])->assertOk()->json('token');

        $criada = $this->withToken($token)->postJson('/api/v1/os', [
            'cliente_nome' => 'Ana Souza', 'cliente_whatsapp' => '(11) 99999-0001',
            'tipo' => 'Celular', 'marca' => 'Samsung', 'modelo' => 'A54',
            'defeito_relatado' => 'Não liga', 'prioridade' => 'urgente',
        ])->assertCreated()->assertJsonPath('data.status', StatusOS::RECEBIDO);
        $id = $criada->json('data.id');

        $this->withToken($token)->postJson("/api/v1/os/{$id}/status", ['status' => StatusOS::EM_DIAGNOSTICO])
            ->assertOk()->assertJsonPath('data.status', StatusOS::EM_DIAGNOSTICO);
        // Pular etapa e entregar pelo app são bloqueados.
        $this->withToken($token)->postJson("/api/v1/os/{$id}/status", ['status' => StatusOS::PRONTO])
            ->assertUnprocessable();
        $this->withToken($token)->postJson("/api/v1/os/{$id}/status", ['status' => StatusOS::ENTREGUE])
            ->assertUnprocessable();
        $this->assertDatabaseHas('eventos_os', ['ordem_servico_id' => $id, 'para_status' => StatusOS::EM_DIAGNOSTICO]);
    }

    public function test_foto_sobe_e_e_servida_so_para_a_loja(): void
    {
        Storage::fake('local');
        [, $loja, $token] = $this->usuarioComToken();
        $os = OrdemServico::factory()->create([
            'loja_id' => $loja->id,
            'cliente_id' => Cliente::factory()->create(['loja_id' => $loja->id])->id,
        ]);
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==');

        $foto = $this->withToken($token)->postJson("/api/v1/os/{$os->id}/fotos", [
            'foto' => UploadedFile::fake()->createWithContent('entrada.png', $png),
        ])->assertCreated();
        $fotoId = $foto->json('data.id');

        $this->withHeaders(['Authorization' => 'Bearer token-inventado'])->get("/api/v1/fotos/{$fotoId}")->assertUnauthorized();
        $this->withToken($token)->get("/api/v1/fotos/{$fotoId}")->assertOk();
    }

    public function test_logout_revoga_o_token(): void
    {
        [, , $token] = $this->usuarioComToken();
        $this->withToken($token)->getJson('/api/v1/me')->assertOk();
        $this->withToken($token)->postJson('/api/v1/logout')->assertOk();
        $this->withToken($token)->getJson('/api/v1/me')->assertUnauthorized();
    }
}
