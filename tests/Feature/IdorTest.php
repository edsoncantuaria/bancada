<?php

namespace Tests\Feature;

use App\Domain\OS\StatusOS;
use App\Models\Cliente;
use App\Models\Loja;
use App\Models\OrdemServico;
use App\Models\User;
use App\Models\VersaoOrcamento;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Tests\TestCase;

class IdorTest extends TestCase
{
    use RefreshDatabase;

    public function test_usuario_de_outra_loja_nao_acessa_recursos(): void
    {
        Storage::fake('local');
        $lojaA = Loja::factory()->create();
        $donoA = User::factory()->create(['loja_id' => $lojaA->id, 'papel' => User::PAPEL_DONO]);
        $clienteA = Cliente::factory()->create(['loja_id' => $lojaA->id]);
        $osA = OrdemServico::factory()->create(['loja_id' => $lojaA->id, 'cliente_id' => $clienteA->id, 'status' => StatusOS::EM_DIAGNOSTICO, 'numero' => 1]);
        $osA->aparelho()->create(['tipo' => 'Celular']);

        $foto = $osA->fotos()->create([
            'caminho' => 'os/'.$lojaA->id.'/'.$osA->id.'/foto.jpg',
            'nome_original' => 'foto.jpg',
            'mime_type' => 'image/jpeg',
            'tamanho_bytes' => 10,
        ]);
        Storage::disk('local')->put($foto->caminho, 'conteudo');

        $versao = VersaoOrcamento::factory()->create(['ordem_servico_id' => $osA->id, 'status' => VersaoOrcamento::STATUS_RASCUNHO]);

        $lojaB = Loja::factory()->create();
        $donoB = User::factory()->create(['loja_id' => $lojaB->id, 'papel' => User::PAPEL_DONO]);

        $this->actingAs($donoB);

        // OS
        $this->get(route('os.show', $osA))->assertForbidden();
        $this->post(route('os.transicionar', $osA), ['status' => StatusOS::EM_DIAGNOSTICO])->assertForbidden();
        $this->post(route('os.entregar', $osA), ['forma_pagamento' => 'pix', 'valor_recebido' => '10,00'])->assertForbidden();

        // Fotos
        $this->get(route('fotos.show', $foto))->assertForbidden();
        $this->delete(route('fotos.destroy', $foto))->assertForbidden();
        $this->post(route('os.fotos.store', $osA), ['foto' => UploadedFile::fake()->createWithContent('x.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg=='))])->assertForbidden();

        // Orçamento
        $this->post(route('os.orcamento.salvar', $osA), [
            'itens' => [['tipo' => 'servico', 'descricao' => 'x', 'quantidade' => 1, 'valor_unitario' => '10,00']],
        ])->assertForbidden();
        $this->post(route('os.orcamento.enviar', [$osA, $versao]))->assertForbidden();

        // Documentos
        $this->get(route('os.documentos.entrada', $osA))->assertForbidden();
        $this->get(route('os.documentos.orcamento', $osA))->assertForbidden();
        $this->get(route('os.documentos.entrega', $osA))->assertForbidden();
        $this->get(route('os.documentos.etiqueta', $osA))->assertForbidden();

        // Cliente
        $this->get(route('clientes.show', $clienteA))->assertForbidden();
        $this->put(route('clientes.update', $clienteA), ['nome' => 'X'])->assertForbidden();

        // Relatórios e configurações da loja A não são acessíveis por B (B vê os seus)
        $this->get(route('relatorios.index'))->assertOk(); // próprios
        $this->get(route('relatorios.csv'))->assertOk(); // próprios
        $this->get(route('configuracoes.edit'))->assertOk(); // próprios (da loja B)

        // Exportação em lote não vaza OS de outra loja
        $response = $this->get(route('documentos.etiquetas.lote', ['ids' => [$osA->id]]));
        $response->assertOk(); // retorna pdf mas sem os dados da OS A
        $conteudo = $response->baseResponse instanceof StreamedResponse ? $response->streamedContent() : $response->getContent();
        $this->assertStringNotContainsString($clienteA->nome, $conteudo);
    }
}
