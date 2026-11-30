<?php

namespace Tests\Feature\Admin;

use App\Models\Categoria;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UsuarioControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_corretor_nao_acessa_o_cadastro_de_usuarios(): void
    {
        $this->actingAs(User::factory()->create())->get('/admin/usuarios')->assertForbidden();
    }

    public function test_admin_cria_um_corretor(): void
    {
        $admin = User::factory()->admin()->create();
        $categoria = Categoria::factory()->create();

        $response = $this->actingAs($admin)->post('/admin/usuarios', [
            'name' => 'Novo Corretor',
            'email' => 'corretor@exemplo.com',
            'password' => 'senha1234',
            'role' => 'corretor',
            'comissao_padrao' => 4,
            'categoria_interesse_id' => $categoria->id,
        ]);

        $response->assertRedirect(route('admin.usuarios.index'));
        $this->assertDatabaseHas('users', [
            'email' => 'corretor@exemplo.com',
            'role' => 'corretor',
            'categoria_interesse_id' => $categoria->id,
        ]);

        $corretor = User::query()->where('email', 'corretor@exemplo.com')->firstOrFail();
        $this->assertTrue(Hash::check('senha1234', $corretor->password));
    }

    public function test_senha_e_obrigatoria_na_criacao(): void
    {
        $admin = User::factory()->admin()->create();

        $response = $this->actingAs($admin)->post('/admin/usuarios', [
            'name' => 'Sem Senha',
            'email' => 'sem-senha@exemplo.com',
            'role' => 'corretor',
        ]);

        $response->assertSessionHasErrors('password');
    }

    public function test_editar_sem_informar_senha_mantem_a_senha_atual(): void
    {
        $admin = User::factory()->admin()->create();
        $corretor = User::factory()->create(['email' => 'antigo@exemplo.com']);
        $senhaAntiga = $corretor->password;

        $response = $this->actingAs($admin)->put("/admin/usuarios/{$corretor->id}", [
            'name' => $corretor->name,
            'email' => 'antigo@exemplo.com',
            'role' => 'corretor',
        ]);

        $response->assertRedirect(route('admin.usuarios.index'));
        $this->assertSame($senhaAntiga, $corretor->refresh()->password);
    }

    public function test_editar_informando_nova_senha_a_atualiza(): void
    {
        $admin = User::factory()->admin()->create();
        $corretor = User::factory()->create(['email' => 'troca@exemplo.com']);

        $this->actingAs($admin)->put("/admin/usuarios/{$corretor->id}", [
            'name' => $corretor->name,
            'email' => 'troca@exemplo.com',
            'role' => 'corretor',
            'password' => 'novasenha123',
        ]);

        $this->assertTrue(Hash::check('novasenha123', $corretor->refresh()->password));
    }
}
