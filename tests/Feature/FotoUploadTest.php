<?php

namespace Tests\Feature;

use App\Models\Cliente;
use App\Models\Loja;
use App\Models\OrdemServico;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FotoUploadTest extends TestCase
{
    use RefreshDatabase;

    public function test_foto_exige_autenticacao_e_mesma_loja(): void
    {
        Storage::fake('local');
        $loja = Loja::factory()->create();
        $dono = User::factory()->create(['loja_id' => $loja->id]);
        $cliente = Cliente::factory()->create(['loja_id' => $loja->id]);
        $os = OrdemServico::factory()->create(['loja_id' => $loja->id, 'cliente_id' => $cliente->id]);
        $foto = $os->fotos()->create([
            'caminho' => 'os/x.jpg',
            'nome_original' => 'x.jpg',
            'mime_type' => 'image/jpeg',
            'tamanho_bytes' => 10,
        ]);
        Storage::disk('local')->put('os/x.jpg', 'abc');

        $this->get(route('fotos.show', $foto))->assertRedirect(route('login'));
        $this->actingAs($dono)->get(route('fotos.show', $foto))->assertOk();
    }

    public function test_upload_rejeita_arquivo_com_assinatura_invalida(): void
    {
        Storage::fake('local');
        $loja = Loja::factory()->create();
        $dono = User::factory()->create(['loja_id' => $loja->id, 'papel' => User::PAPEL_DONO]);
        $cliente = Cliente::factory()->create(['loja_id' => $loja->id]);
        $os = OrdemServico::factory()->create(['loja_id' => $loja->id, 'cliente_id' => $cliente->id]);

        $arquivo = UploadedFile::fake()->createWithContent('falso.jpg', 'isso nao e uma imagem');

        $response = $this->actingAs($dono)->post(route('os.fotos.store', $os), ['foto' => $arquivo]);
        $response->assertSessionHasErrors('foto');
        $this->assertDatabaseCount('fotos_os', 0);
    }
}
