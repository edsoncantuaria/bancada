<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\CnpjLookup;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CnpjLookupTest extends TestCase
{
    use RefreshDatabase;

    public function test_retorna_dados_validos(): void
    {
        Http::fake([
            'brasilapi.com.br/*' => Http::response([
                'razao_social' => 'OFICINA EXEMPLO LTDA',
                'nome_fantasia' => 'Oficina Exemplo',
                'descricao_situacao_cadastral' => 'Ativa',
                'municipio' => 'SAO PAULO',
                'uf' => 'SP',
                'descricao_tipo_de_logradouro' => 'RUA',
                'logradouro' => 'DAS FLORES',
            ]),
        ]);

        $user = User::factory()->create();
        $response = $this->actingAs($user)->getJson('/consulta/cnpj/27865757000102');

        $response->assertOk()
            ->assertJson([
                'razao_social' => 'OFICINA EXEMPLO LTDA',
                'nome_fantasia' => 'Oficina Exemplo',
                'municipio' => 'SAO PAULO',
                'uf' => 'SP',
            ]);
    }

    public function test_cnpj_nao_encontrado_retorna_404(): void
    {
        Http::fake(['brasilapi.com.br/*' => Http::response([], 404)]);

        $user = User::factory()->create();
        $this->actingAs($user)->getJson('/consulta/cnpj/27865757000102')
            ->assertStatus(404);
    }

    public function test_falha_do_servico_retorna_503(): void
    {
        Http::fake(['brasilapi.com.br/*' => Http::response([], 500)]);

        $user = User::factory()->create();
        $this->actingAs($user)->getJson('/consulta/cnpj/27865757000102')
            ->assertStatus(503);
    }

    public function test_cacheia_resposta(): void
    {
        Http::fake([
            'brasilapi.com.br/*' => Http::response([
                'razao_social' => 'EMPRESA CACHE',
                'nome_fantasia' => 'Cache',
                'descricao_situacao_cadastral' => 'Ativa',
                'municipio' => 'SAO PAULO',
                'uf' => 'SP',
                'descricao_tipo_de_logradouro' => 'RUA',
                'logradouro' => 'A',
            ]),
        ]);

        $lookup = app(CnpjLookup::class);
        $lookup->find('27865757000102');
        $lookup->find('27865757000102');

        Http::assertSentCount(1);
        $this->assertTrue(Cache::has('cnpj:27865757000102'));
    }

    public function test_rejeita_cnpj_invalido(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->getJson('/consulta/cnpj/11111111111111')
            ->assertStatus(422);
    }
}
