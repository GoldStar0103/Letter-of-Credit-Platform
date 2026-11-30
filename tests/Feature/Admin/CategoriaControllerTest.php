<?php

namespace Tests\Feature\Admin;

use App\Models\Categoria;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CategoriaControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_corretor_nao_acessa_o_cadastro_de_categorias(): void
    {
        $this->actingAs(User::factory()->create())->get('/admin/categorias')->assertForbidden();
    }

    public function test_admin_cria_uma_categoria(): void
    {
        $admin = User::factory()->admin()->create();

        $response = $this->actingAs($admin)->post('/admin/categorias', ['nome' => 'Motos']);

        $response->assertRedirect(route('admin.categorias.index'));
        $this->assertDatabaseHas('categorias', ['nome' => 'Motos', 'slug' => 'motos']);
    }

    public function test_nome_duplicado_e_rejeitado(): void
    {
        $admin = User::factory()->admin()->create();
        Categoria::factory()->create(['nome' => 'Consórcios']);

        $response = $this->actingAs($admin)->post('/admin/categorias', ['nome' => 'Consórcios']);

        $response->assertSessionHasErrors('nome');
    }

    public function test_admin_edita_uma_categoria(): void
    {
        $admin = User::factory()->admin()->create();
        $categoria = Categoria::factory()->create(['nome' => 'Veiculos']);

        $response = $this->actingAs($admin)->put("/admin/categorias/{$categoria->id}", ['nome' => 'Veículos']);

        $response->assertRedirect(route('admin.categorias.index'));
        $this->assertSame('Veículos', $categoria->refresh()->nome);
        $this->assertSame('veiculos', $categoria->slug);
    }
}
