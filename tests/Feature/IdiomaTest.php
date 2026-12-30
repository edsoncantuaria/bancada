<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Arr;
use Tests\TestCase;

class IdiomaTest extends TestCase
{
    use RefreshDatabase;

    private function semEscolha(): static
    {
        unset($this->unencryptedCookies['bancada_lang']);

        return $this;
    }

    public function test_sem_escolha_salva_o_idioma_e_ingles(): void
    {
        $this->semEscolha()->get('/')
            ->assertOk()
            ->assertSee('<html lang="en">', false)
            ->assertSee('Every device in your care, tracked until handover.');
    }

    public function test_troca_de_idioma_grava_o_cookie_e_traduz(): void
    {
        foreach (['pt_BR' => 'Cada aparelho sob seu cuidado', 'es' => 'Cada equipo a su cargo'] as $locale => $frase) {
            $this->semEscolha()->get(route('idioma', $locale))->assertRedirect()->assertPlainCookie('bancada_lang', $locale);
            $this->withUnencryptedCookie('bancada_lang', $locale)->get('/')->assertSee($frase);
        }
        $this->get('/language/fr')->assertNotFound();
    }

    public function test_validacao_sai_no_idioma_escolhido(): void
    {
        foreach (['en' => 'The email field is required.', 'pt_BR' => 'O campo e-mail é obrigatório.', 'es' => 'El campo correo es obligatorio.'] as $locale => $mensagem) {
            $this->withUnencryptedCookie('bancada_lang', $locale)->post(route('login'), [])
                ->assertSessionHasErrors(['email' => $mensagem]);
        }
    }

    public function test_404_de_rota_inexistente_respeita_o_idioma(): void
    {
        $this->withUnencryptedCookie('bancada_lang', 'es')->get('/isso-nao-existe')
            ->assertNotFound()
            ->assertSee('Página no encontrada');
    }

    public function test_api_movel_continua_em_portugues(): void
    {
        $this->semEscolha()->postJson('/api/v1/login', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['email' => 'obrigatório']);
    }

    public function test_pt_e_es_tem_as_mesmas_chaves_e_marcadores(): void
    {
        $pt = json_decode((string) file_get_contents(lang_path('pt_BR.json')), true);
        $es = json_decode((string) file_get_contents(lang_path('es.json')), true);
        $this->assertSame(array_keys($pt), array_keys($es));

        foreach (['pt_BR' => $pt, 'es' => $es] as $textos) {
            foreach ($textos as $chave => $texto) {
                preg_match_all('/:[a-z]+/', (string) $chave, $esperado);
                preg_match_all('/:[a-z]+/', (string) $texto, $achado);
                $this->assertEqualsCanonicalizing($esperado[0], $achado[0], (string) $chave);
            }
        }
        foreach (['validation', 'auth', 'passwords', 'pagination'] as $arquivo) {
            $this->assertSame(
                array_keys(Arr::dot(require lang_path("pt_BR/$arquivo.php"))),
                array_keys(Arr::dot(require lang_path("es/$arquivo.php"))),
            );
        }
    }

    public function test_toda_chave_usada_no_codigo_tem_traducao(): void
    {
        $traduzidas = json_decode((string) file_get_contents(lang_path('es.json')), true);
        $faltando = [];
        foreach ([app_path(), resource_path('views')] as $pasta) {
            foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($pasta, \FilesystemIterator::SKIP_DOTS)) as $arquivo) {
                preg_match_all("/__\(\s*'((?:[^'\\\\]|\\\\.)*)'/", (string) file_get_contents((string) $arquivo), $usadas);
                foreach ($usadas[1] as $chave) {
                    $chave = stripslashes($chave);
                    if (! isset($traduzidas[$chave])) {
                        $faltando[] = $chave;
                    }
                }
            }
        }

        $this->assertSame([], array_values(array_unique($faltando)));
    }
}
