<?php

namespace Tests\Feature;

use App\Models\Administradora;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdministradoraControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_lista_administradoras_com_o_link_das_regras_sem_login(): void
    {
        Administradora::factory()->create(['nome' => 'Porto Seguro', 'regras_url' => 'https://exemplo.com/porto.pdf']);

        $response = $this->getJson('/administradoras');

        $response->assertOk();
        $response->assertJsonCount(1, 'data');
        $response->assertJsonPath('data.0.nome', 'Porto Seguro');
        $response->assertJsonPath('data.0.regras_url', 'https://exemplo.com/porto.pdf');
    }
}
