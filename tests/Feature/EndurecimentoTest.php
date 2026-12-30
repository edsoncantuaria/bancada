<?php

namespace Tests\Feature;

use App\Domain\OS\StatusOS;
use App\Models\Aparelho;
use App\Models\Convite;
use App\Models\FotoOS;
use App\Models\ItemOrcamento;
use App\Models\Loja;
use App\Models\OrdemServico;
use App\Models\User;
use App\Models\VersaoOrcamento;
use App\Support\LinkAssinado;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class EndurecimentoTest extends TestCase
{
    use RefreshDatabase;

    private function confirmarConvite(Convite $convite): string
    {
        $token = (string) $convite->token_cifrado;
        $this->post(route('convite.confirmar', $token), ['codigo' => $convite->email])
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        return $token;
    }

    /** @return array{string, array<string, string>} token do link e colunas guardadas */
    private function tokenOrcamento(): array
    {
        $token = LinkAssinado::gerar(LinkAssinado::ORCAMENTO);

        return [$token, ['token_publico' => LinkAssinado::hash($token), 'token_publico_cifrado' => $token]];
    }

    public function test_convite_aceito_cria_usuario_com_papel_e_loja(): void
    {
        $loja = Loja::factory()->create();
        $dono = User::factory()->create(['loja_id' => $loja->id, 'papel' => User::PAPEL_DONO]);
        $convite = Convite::factory()->create([
            'loja_id' => $loja->id,
            'nome' => 'Técnico Convidado',
            'email' => 'tecnico.convite@bancada.local',
            'papel' => User::PAPEL_TECNICO,
            'expira_em' => now()->addDay(),
            'convidado_por' => $dono->id,
        ]);

        $token = $this->confirmarConvite($convite);
        $response = $this->post(route('convite.aceitar', $token), [
            'password' => 'senha-segura-123',
            'password_confirmation' => 'senha-segura-123',
        ]);

        $response->assertRedirect(route('painel'));
        $user = User::query()->where('email', 'tecnico.convite@bancada.local')->firstOrFail();
        $this->assertSame(User::PAPEL_TECNICO, $user->papel);
        $this->assertSame($loja->id, $user->loja_id);
        $this->assertTrue($user->ativo);
        $this->assertAuthenticatedAs($user);
        $this->assertNotNull($convite->fresh()->aceito_em);
    }

    public function test_convite_expirado_nao_e_aceito(): void
    {
        $loja = Loja::factory()->create();
        $dono = User::factory()->create(['loja_id' => $loja->id, 'papel' => User::PAPEL_DONO]);
        $convite = Convite::factory()->create([
            'loja_id' => $loja->id,
            'nome' => 'Expirado',
            'email' => 'expirado@bancada.local',
            'papel' => User::PAPEL_ATENDENTE,
            'expira_em' => now()->subMinute(),
            'convidado_por' => $dono->id,
        ]);

        $response = $this->post(route('convite.aceitar', (string) $convite->token_cifrado), [
            'password' => 'senha-segura-123',
            'password_confirmation' => 'senha-segura-123',
        ]);

        $response->assertRedirect(route('login'));
        $this->assertDatabaseMissing('users', ['email' => 'expirado@bancada.local']);
    }

    public function test_convite_ja_usado_nao_e_aceito(): void
    {
        $loja = Loja::factory()->create();
        $dono = User::factory()->create(['loja_id' => $loja->id, 'papel' => User::PAPEL_DONO]);
        $convite = Convite::factory()->create([
            'loja_id' => $loja->id,
            'nome' => 'Usado',
            'email' => 'usado@bancada.local',
            'papel' => User::PAPEL_ATENDENTE,
            'expira_em' => now()->addDay(),
            'aceito_em' => now()->subHour(),
            'convidado_por' => $dono->id,
        ]);

        $this->post(route('convite.aceitar', (string) $convite->token_cifrado), [
            'password' => 'senha-segura-123',
            'password_confirmation' => 'senha-segura-123',
        ])->assertRedirect(route('login'));

        $this->assertDatabaseMissing('users', ['email' => 'usado@bancada.local']);
    }

    public function test_papel_respeitado_apos_convite(): void
    {
        $loja = Loja::factory()->create();
        $dono = User::factory()->create(['loja_id' => $loja->id, 'papel' => User::PAPEL_DONO]);
        $convite = Convite::factory()->create([
            'loja_id' => $loja->id,
            'nome' => 'Atendente Convidado',
            'email' => 'atendente.convite@bancada.local',
            'papel' => User::PAPEL_ATENDENTE,
            'expira_em' => now()->addDay(),
            'convidado_por' => $dono->id,
        ]);

        $this->post(route('convite.aceitar', $this->confirmarConvite($convite)), [
            'password' => 'senha-segura-123',
            'password_confirmation' => 'senha-segura-123',
        ]);

        $user = User::query()->where('email', 'atendente.convite@bancada.local')->firstOrFail();
        $this->actingAs($user);
        $this->get(route('relatorios.index'))->assertStatus(403);
        $this->get(route('configuracoes.edit'))->assertStatus(403);
        $this->get(route('painel'))->assertOk();
    }

    public function test_recusa_de_orcamento_registra_decisao(): void
    {
        $os = OrdemServico::factory()->create(['status' => StatusOS::AGUARDANDO_APROVACAO]);
        [$token, $colunas] = $this->tokenOrcamento();
        $versao = VersaoOrcamento::query()->create([
            'ordem_servico_id' => $os->id,
            'numero_versao' => 1,
            'status' => VersaoOrcamento::STATUS_ENVIADO,
            'subtotal_centavos' => 10000,
            'total_centavos' => 10000,
            ...$colunas,
            'enviado_em' => now(),
            'expira_em' => now()->addDay(),
        ]);

        $this->confirmarOrcamento($versao);
        $this->post(route('orcamento.publico.decidir', $token), [
            'decisao' => 'recusar',
        ])->assertRedirect();

        $versao->refresh();
        $os->refresh();
        $this->assertSame(VersaoOrcamento::STATUS_RECUSADO, $versao->status);
        $this->assertNotNull($versao->decidido_em);
        $this->assertSame(StatusOS::RECUSADO, $os->status);
    }

    public function test_reabertura_por_garantia_cria_os_vinculada(): void
    {
        $os = OrdemServico::factory()->create([
            'status' => StatusOS::ENTREGUE,
            'entregue_em' => now()->subDays(2),
            'garantia_dias' => 90,
        ]);
        $user = User::factory()->create([
            'loja_id' => $os->loja_id,
            'papel' => User::PAPEL_DONO,
        ]);

        $this->actingAs($user)
            ->post(route('os.garantia', $os))
            ->assertRedirect();

        $nova = OrdemServico::query()->where('os_original_id', $os->id)->first();
        $this->assertNotNull($nova);
        $this->assertSame($os->loja_id, $nova->loja_id);
        $this->assertSame($os->cliente_id, $nova->cliente_id);
        $this->assertSame(StatusOS::RECEBIDO, $nova->status);
    }

    public function test_remocao_de_foto_exclui_arquivo_e_registro(): void
    {
        Storage::fake('local');
        $os = OrdemServico::factory()->create();
        $user = User::factory()->create(['loja_id' => $os->loja_id, 'papel' => User::PAPEL_DONO]);
        $caminho = 'os-fotos/'.$os->loja_id.'/entrada.jpg';
        Storage::disk('local')->put($caminho, 'conteudo');
        $foto = FotoOS::query()->create([
            'ordem_servico_id' => $os->id,
            'caminho' => $caminho,
            'nome_original' => 'entrada.jpg',
            'mime_type' => 'image/jpeg',
            'tamanho_bytes' => 8,
        ]);

        $this->actingAs($user)
            ->delete(route('fotos.destroy', $foto))
            ->assertRedirect();

        $this->assertDatabaseMissing('fotos_os', ['id' => $foto->id]);
        Storage::disk('local')->assertMissing($caminho);
    }

    public function test_foto_so_e_servida_por_rota_autenticada(): void
    {
        Storage::fake('local');
        $os = OrdemServico::factory()->create();
        $caminho = 'os-fotos/'.$os->loja_id.'/entrada.jpg';
        Storage::disk('local')->put($caminho, 'conteudo');
        $foto = FotoOS::query()->create([
            'ordem_servico_id' => $os->id,
            'caminho' => $caminho,
            'nome_original' => 'entrada.jpg',
            'mime_type' => 'image/jpeg',
            'tamanho_bytes' => 8,
        ]);

        $this->get(route('fotos.show', $foto))->assertRedirect(route('login'));

        $outraLoja = Loja::factory()->create();
        $intruso = User::factory()->create(['loja_id' => $outraLoja->id, 'papel' => User::PAPEL_DONO]);
        $this->actingAs($intruso)->get(route('fotos.show', $foto))->assertStatus(403);

        $dono = User::factory()->create(['loja_id' => $os->loja_id, 'papel' => User::PAPEL_DONO]);
        $this->actingAs($dono)->get(route('fotos.show', $foto))->assertOk();
    }

    public function test_rate_limit_apenas_em_rotas_sensiveis(): void
    {
        $limiter = app(\Illuminate\Cache\RateLimiter::class);
        $ip = '127.0.0.1';

        // rota comum: painel (autenticado) não deve ter middleware throttle nomeado de auth
        $loja = Loja::factory()->create();
        $user = User::factory()->create(['loja_id' => $loja->id, 'papel' => User::PAPEL_DONO]);
        $this->actingAs($user);
        for ($i = 0; $i < 20; $i++) {
            $this->get(route('painel'))->assertOk();
        }

        // rota sensível: login tem throttle
        RateLimiter::clear('login|'.$ip);
        for ($i = 0; $i < 5; $i++) {
            $this->post(route('login'), ['email' => 'x@x.com', 'password' => 'errada'])->assertStatus(302);
        }
        $this->post(route('login'), ['email' => 'x@x.com', 'password' => 'errada'])->assertStatus(429);
    }

    public function test_trafego_comum_nao_e_limitado(): void
    {
        $loja = Loja::factory()->create();
        $user = User::factory()->create(['loja_id' => $loja->id, 'papel' => User::PAPEL_DONO]);
        $this->actingAs($user);

        for ($i = 0; $i < 30; $i++) {
            $this->get(route('os.index'))->assertOk();
        }
    }

    public function test_etiqueta_pdf_e_gerada_com_conteudo(): void
    {
        $os = OrdemServico::factory()->create();
        Aparelho::factory()->create(['ordem_servico_id' => $os->id]);
        $user = User::factory()->create(['loja_id' => $os->loja_id, 'papel' => User::PAPEL_DONO]);

        $response = $this->actingAs($user)->get(route('os.documentos.etiqueta', $os));
        $response->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $response->headers->get('content-type'));
        $conteudo = $response->baseResponse instanceof StreamedResponse
            ? $response->streamedContent()
            : $response->getContent();
        $this->assertStringContainsString('%PDF', $conteudo);
    }

    public function test_edicao_de_orcamento_invalida_link_antigo(): void
    {
        $os = OrdemServico::factory()->create(['status' => StatusOS::AGUARDANDO_APROVACAO]);
        Aparelho::factory()->create(['ordem_servico_id' => $os->id]);
        $dono = User::factory()->create(['loja_id' => $os->loja_id, 'papel' => User::PAPEL_DONO]);

        [$token, $colunas] = $this->tokenOrcamento();
        $versao1 = VersaoOrcamento::query()->create([
            'ordem_servico_id' => $os->id,
            'numero_versao' => 1,
            'status' => VersaoOrcamento::STATUS_ENVIADO,
            'subtotal_centavos' => 10000,
            'total_centavos' => 10000,
            ...$colunas,
            'enviado_em' => now(),
            'expira_em' => now()->addDay(),
        ]);
        ItemOrcamento::query()->create([
            'versao_orcamento_id' => $versao1->id,
            'tipo' => 'servico',
            'descricao' => 'Serviço',
            'quantidade' => 1,
            'valor_unitario_centavos' => 10000,
            'ordem' => 0,
        ]);

        $this->actingAs($dono)->post(route('os.orcamento.salvar', $os), [
            'itens' => [
                ['tipo' => 'servico', 'descricao' => 'Serviço novo', 'quantidade' => 1, 'valor_unitario' => '200,00'],
            ],
        ])->assertRedirect();

        $versao1->refresh();
        $this->assertNotSame(VersaoOrcamento::STATUS_ENVIADO, $versao1->status);

        $this->confirmarOrcamento($versao1);
        $this->get(route('orcamento.publico', $token))
            ->assertOk()
            ->assertSee('orçamento foi atualizado');
    }

    public function test_devolucao_sem_conserto_apos_recusa(): void
    {
        $os = OrdemServico::factory()->create(['status' => StatusOS::AGUARDANDO_APROVACAO]);
        $dono = User::factory()->create(['loja_id' => $os->loja_id, 'papel' => User::PAPEL_DONO]);

        [$token, $colunas] = $this->tokenOrcamento();
        $versao = VersaoOrcamento::query()->create([
            'ordem_servico_id' => $os->id,
            'numero_versao' => 1,
            'status' => VersaoOrcamento::STATUS_ENVIADO,
            'subtotal_centavos' => 10000,
            'total_centavos' => 10000,
            ...$colunas,
            'enviado_em' => now(),
            'expira_em' => now()->addDay(),
        ]);

        $this->confirmarOrcamento($versao);
        $this->post(route('orcamento.publico.decidir', $token), ['decisao' => 'recusar']);
        $os->refresh();
        $this->assertSame(StatusOS::RECUSADO, $os->status);

        $this->actingAs($dono)->post(route('os.transicionar', $os), [
            'status' => StatusOS::PRONTO,
            'nota' => 'Devolução sem conserto',
        ])->assertRedirect();

        $os->refresh();
        $this->assertSame(StatusOS::PRONTO, $os->status);
    }

    public function test_views_de_erro_renderizam(): void
    {
        $response404 = $this->get('/isso-nao-existe');
        $response404->assertStatus(404);
        $response404->assertSee('404');
        $response404->assertSee('Página não encontrada.');
    }

    public function test_view_403_renderiza(): void
    {
        $html = view('errors.403', ['exception' => new HttpException(403)])->render();
        $this->assertStringContainsString('Acesso não permitido.', $html);
        $this->assertStringContainsString('403', $html);
    }

    public function test_view_419_renderiza(): void
    {
        $html = view('errors.419', ['exception' => new HttpException(419)])->render();
        $this->assertStringContainsString('Sessão expirada.', $html);
        $this->assertStringContainsString('419', $html);
    }

    public function test_view_429_renderiza(): void
    {
        $html = view('errors.429', ['exception' => new HttpException(429)])->render();
        $this->assertStringContainsString('Muitas tentativas.', $html);
        $this->assertStringContainsString('429', $html);
    }

    public function test_view_500_renderiza(): void
    {
        $html = view('errors.500', ['exception' => new HttpException(500)])->render();
        $this->assertStringContainsString('Erro interno.', $html);
        $this->assertStringContainsString('500', $html);
    }

    public function test_view_503_renderiza(): void
    {
        $html = view('errors.503', ['exception' => new HttpException(503)])->render();
        $this->assertStringContainsString('Serviço indisponível.', $html);
        $this->assertStringContainsString('503', $html);
    }

    public function test_tecnico_nao_pode_desativar_membro(): void
    {
        $loja = Loja::factory()->create();
        $tecnico = User::factory()->create(['loja_id' => $loja->id, 'papel' => User::PAPEL_TECNICO]);
        $atendente = User::factory()->create(['loja_id' => $loja->id, 'papel' => User::PAPEL_ATENDENTE]);

        $this->actingAs($tecnico)
            ->delete(route('equipe.destroy', $atendente))
            ->assertStatus(403);

        $this->assertTrue($atendente->fresh()->ativo);
    }

    public function test_dono_pode_desativar_membro(): void
    {
        $loja = Loja::factory()->create();
        $dono = User::factory()->create(['loja_id' => $loja->id, 'papel' => User::PAPEL_DONO]);
        $atendente = User::factory()->create(['loja_id' => $loja->id, 'papel' => User::PAPEL_ATENDENTE]);

        $this->actingAs($dono)
            ->delete(route('equipe.destroy', $atendente))
            ->assertRedirect();

        $this->assertFalse($atendente->fresh()->ativo);
    }

    public function test_membro_desativado_nao_consegue_logar(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('senha-segura-123'),
            'ativo' => false,
        ]);

        $this->post(route('login'), [
            'email' => $user->email,
            'password' => 'senha-segura-123',
        ]);

        $this->assertGuest();
    }

    public function test_orcamento_publico_expirado_mostra_mensagem(): void
    {
        $os = OrdemServico::factory()->create(['status' => StatusOS::AGUARDANDO_APROVACAO]);
        [$token, $colunas] = $this->tokenOrcamento();
        $versao = VersaoOrcamento::query()->create([
            'ordem_servico_id' => $os->id,
            'numero_versao' => 1,
            'status' => VersaoOrcamento::STATUS_ENVIADO,
            'subtotal_centavos' => 10000,
            'total_centavos' => 10000,
            ...$colunas,
            'enviado_em' => now()->subDays(10),
            'token_expira_em' => now()->subDay(),
        ]);

        $this->get(route('orcamento.publico', $token))
            ->assertStatus(410)
            ->assertSee('Este link expirou.')
            ->assertDontSee($os->cliente->nome);
    }
}
