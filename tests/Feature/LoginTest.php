<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_tela_de_login_fica_disponivel_para_visitante(): void
    {
        $this->get('/login')->assertOk();
    }

    public function test_usuario_consegue_entrar_com_credenciais_corretas(): void
    {
        $user = User::factory()->create(['password' => bcrypt('senha-correta')]);

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'senha-correta',
        ]);

        $response->assertRedirect(route('cartas.index'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_senha_errada_nao_autentica(): void
    {
        $user = User::factory()->create(['password' => bcrypt('senha-correta')]);

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'senha-errada',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_usuario_autenticado_consegue_sair(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/logout');

        $response->assertRedirect(route('login'));
        $this->assertGuest();
    }
}
