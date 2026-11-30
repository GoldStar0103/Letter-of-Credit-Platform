<?php

namespace Tests\Feature\Admin;

use App\Models\Administradora;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdministradoraControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_corretor_nao_acessa_o_cadastro_de_administradoras(): void
    {
        $this->actingAs(User::factory()->create())->get('/admin/administradoras')->assertForbidden();
    }

    public function test_admin_cria_uma_administradora(): void
    {
        $admin = User::factory()->admin()->create();

        $response = $this->actingAs($admin)->post('/admin/administradoras', [
            'nome' => 'Porto Seguro',
            'regras_url' => 'https://exemplo.com/porto.pdf',
            'taxa_transferencia_pct' => 1.5,
        ]);

        $response->assertRedirect(route('admin.administradoras.index'));
        $this->assertDatabaseHas('administradoras', ['nome' => 'Porto Seguro', 'slug' => 'porto-seguro']);
    }

    public function test_admin_atualiza_a_administradora_e_as_regras_de_imovel_e_veiculo(): void
    {
        $admin = User::factory()->admin()->create();
        $administradora = Administradora::factory()->create(['nome' => 'CNP Embracon']);

        $response = $this->actingAs($admin)->put("/admin/administradoras/{$administradora->id}", [
            'nome' => 'CNP Embracon',
            'regras_url' => 'https://exemplo.com/cnp.pdf',
            'taxa_transferencia_pct' => 2,
            'imovel' => ['urbano' => '1'],
            'veiculo' => [
                'carro_leve' => ['aceita' => '1', 'limite_ano_fabricacao' => '2015', 'apenas_novos' => '1'],
            ],
        ]);

        $response->assertRedirect(route('admin.administradoras.index'));
        $this->assertDatabaseHas('administradora_imovel_regras', [
            'administradora_id' => $administradora->id,
            'subtipo' => 'urbano',
            'aceita' => 1,
        ]);
        $this->assertDatabaseHas('administradora_imovel_regras', [
            'administradora_id' => $administradora->id,
            'subtipo' => 'rural',
            'aceita' => 0,
        ]);
        $this->assertDatabaseHas('administradora_veiculo_regras', [
            'administradora_id' => $administradora->id,
            'subtipo' => 'carro_leve',
            'aceita' => 1,
            'limite_ano_fabricacao' => 2015,
            'apenas_novos' => 1,
            'exige_garantia_extra' => 0,
        ]);
    }
}
