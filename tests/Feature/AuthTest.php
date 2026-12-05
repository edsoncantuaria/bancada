<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_usuario_pode_se_cadastrar_e_vai_para_onboarding(): void
    {
        $response = $this->post('/cadastro', [
            'name' => 'Maria',
            'email' => 'maria@example.com',
            'password' => 'senha-segura-123',
            'password_confirmation' => 'senha-segura-123',
        ]);

        $response->assertRedirect(route('onboarding'));
        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', ['email' => 'maria@example.com', 'papel' => User::PAPEL_DONO]);
    }

    public function test_usuario_pode_fazer_login(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('senha-segura-123'),
        ]);

        $response = $this->post('/entrar', [
            'email' => $user->email,
            'password' => 'senha-segura-123',
        ]);

        $response->assertRedirect(route('painel'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_usuario_desativado_nao_consegue_logar(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('senha-segura-123'),
            'ativo' => false,
        ]);

        $response = $this->from('/entrar')->post('/entrar', [
            'email' => $user->email,
            'password' => 'senha-segura-123',
        ]);

        $response->assertRedirect('/entrar');
        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_recuperacao_de_senha_real_envia_link_e_redefine(): void
    {
        Notification::fake();

        $user = User::factory()->create(['email' => 'maria@example.com']);

        $this->post('/esqueci-senha', ['email' => 'maria@example.com'])
            ->assertSessionHas('status');

        $token = null;
        Notification::assertSentTo($user, ResetPassword::class, function ($notification) use (&$token) {
            $token = $notification->token;

            return true;
        });

        $this->assertNotNull($token);

        $response = $this->post('/redefinir-senha', [
            'token' => $token,
            'email' => 'maria@example.com',
            'password' => 'nova-senha-segura-123',
            'password_confirmation' => 'nova-senha-segura-123',
        ]);

        $response->assertRedirect(route('login'));
        $this->assertTrue(Hash::check('nova-senha-segura-123', $user->fresh()->password));
    }
}
