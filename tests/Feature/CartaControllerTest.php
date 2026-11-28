<?php

namespace Tests\Feature;

use App\Models\Administradora;
use App\Models\AdministradoraImovelRegra;
use App\Models\AdministradoraVeiculoRegra;
use App\Models\Carta;
use App\Models\Categoria;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CartaControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_lista_apenas_cartas_disponiveis_por_padrao(): void
    {
        Carta::factory()->create(['status' => 'disponivel']);
        Carta::factory()->create(['status' => 'reservada']);
        Carta::factory()->create(['status' => 'vendida']);

        $response = $this->actingAs(User::factory()->create())->getJson('/cartas');

        $response->assertOk();
        $response->assertJsonCount(1, 'data');
        $response->assertJsonPath('data.0.status', 'disponivel');
    }

    public function test_filtra_por_categoria_e_administradora(): void
    {
        $categoria = Categoria::factory()->create();
        $administradora = Administradora::factory()->create();

        $cartaCorreta = Carta::factory()->create([
            'status' => 'disponivel',
            'categoria_id' => $categoria->id,
            'administradora_id' => $administradora->id,
        ]);
        Carta::factory()->create(['status' => 'disponivel']);

        $response = $this->actingAs(User::factory()->create())->getJson(
            "/cartas?categoria_id={$categoria->id}&administradora_id={$administradora->id}"
        );

        $response->assertOk();
        $response->assertJsonCount(1, 'data');
        $response->assertJsonPath('data.0.id', $cartaCorreta->id);
    }

    public function test_filtra_imoveis_por_subtipo_conforme_a_regra_da_administradora(): void
    {
        $categoriaImoveis = Categoria::factory()->create();

        $administradoraUrbana = Administradora::factory()->create();
        AdministradoraImovelRegra::query()->create([
            'administradora_id' => $administradoraUrbana->id,
            'subtipo' => 'urbano',
            'aceita' => true,
        ]);

        $administradoraRural = Administradora::factory()->create();
        AdministradoraImovelRegra::query()->create([
            'administradora_id' => $administradoraRural->id,
            'subtipo' => 'rural',
            'aceita' => true,
        ]);

        $cartaUrbana = Carta::factory()->create([
            'status' => 'disponivel',
            'categoria_id' => $categoriaImoveis->id,
            'administradora_id' => $administradoraUrbana->id,
        ]);
        $cartaRural = Carta::factory()->create([
            'status' => 'disponivel',
            'categoria_id' => $categoriaImoveis->id,
            'administradora_id' => $administradoraRural->id,
        ]);

        $usuario = User::factory()->create();

        $respostaUrbano = $this->actingAs($usuario)->getJson(
            "/cartas?categoria_id={$categoriaImoveis->id}&imovel_subtipo=urbano"
        );
        $respostaUrbano->assertOk();
        $respostaUrbano->assertJsonCount(1, 'data');
        $respostaUrbano->assertJsonPath('data.0.id', $cartaUrbana->id);

        $respostaRural = $this->actingAs($usuario)->getJson(
            "/cartas?categoria_id={$categoriaImoveis->id}&imovel_subtipo=rural"
        );
        $respostaRural->assertOk();
        $respostaRural->assertJsonCount(1, 'data');
        $respostaRural->assertJsonPath('data.0.id', $cartaRural->id);
    }

    public function test_imovel_subtipo_invalido_e_ignorado(): void
    {
        Carta::factory()->create(['status' => 'disponivel']);

        $response = $this->actingAs(User::factory()->create())->getJson('/cartas?imovel_subtipo=invalido');

        $response->assertOk();
        $response->assertJsonCount(1, 'data');
    }

    public function test_filtra_veiculos_por_subtipo_conforme_a_regra_da_administradora(): void
    {
        $categoriaVeiculos = Categoria::factory()->create();

        $administradoraComPainelSolar = Administradora::factory()->create();
        AdministradoraVeiculoRegra::query()->create([
            'administradora_id' => $administradoraComPainelSolar->id,
            'subtipo' => 'painel_solar',
            'aceita' => true,
        ]);

        $administradoraSemPainelSolar = Administradora::factory()->create();
        AdministradoraVeiculoRegra::query()->create([
            'administradora_id' => $administradoraSemPainelSolar->id,
            'subtipo' => 'painel_solar',
            'aceita' => false,
        ]);

        $cartaComPainelSolar = Carta::factory()->create([
            'status' => 'disponivel',
            'categoria_id' => $categoriaVeiculos->id,
            'administradora_id' => $administradoraComPainelSolar->id,
        ]);
        Carta::factory()->create([
            'status' => 'disponivel',
            'categoria_id' => $categoriaVeiculos->id,
            'administradora_id' => $administradoraSemPainelSolar->id,
        ]);

        $response = $this->actingAs(User::factory()->create())->getJson(
            "/cartas?categoria_id={$categoriaVeiculos->id}&veiculo_subtipo=painel_solar"
        );

        $response->assertOk();
        $response->assertJsonCount(1, 'data');
        $response->assertJsonPath('data.0.id', $cartaComPainelSolar->id);
    }

    public function test_veiculo_subtipo_invalido_e_ignorado(): void
    {
        Carta::factory()->create(['status' => 'disponivel']);

        $response = $this->actingAs(User::factory()->create())->getJson('/cartas?veiculo_subtipo=invalido');

        $response->assertOk();
        $response->assertJsonCount(1, 'data');
    }
}
