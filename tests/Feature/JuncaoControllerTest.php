<?php

namespace Tests\Feature;

use App\Models\Administradora;
use App\Models\Carta;
use App\Models\Categoria;
use App\Models\Juncao;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class JuncaoControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_corretor_pode_juntar_cartas_da_mesma_administradora_e_categoria(): void
    {
        $categoria = Categoria::factory()->create();
        $administradora = Administradora::factory()->create();
        $cartaA = Carta::factory()->create(['status' => 'disponivel', 'categoria_id' => $categoria->id, 'administradora_id' => $administradora->id]);
        $cartaB = Carta::factory()->create(['status' => 'disponivel', 'categoria_id' => $categoria->id, 'administradora_id' => $administradora->id]);

        $response = $this->actingAs(User::factory()->create())->postJson('/juncoes', [
            'carta_ids' => [$cartaA->id, $cartaB->id],
        ]);

        $response->assertCreated();
        $response->assertJsonPath('data.categoria', $categoria->nome);
        $response->assertJsonPath('data.administradora', $administradora->nome);
        $response->assertJsonCount(2, 'data.cartas');
        $this->assertDatabaseCount('juncao_carta', 2);
    }

    public function test_nao_permite_juntar_cartas_de_categorias_diferentes(): void
    {
        $administradora = Administradora::factory()->create();
        $cartaA = Carta::factory()->create(['status' => 'disponivel', 'administradora_id' => $administradora->id]);
        $cartaB = Carta::factory()->create(['status' => 'disponivel', 'administradora_id' => $administradora->id]);

        $response = $this->actingAs(User::factory()->create())->postJson('/juncoes', [
            'carta_ids' => [$cartaA->id, $cartaB->id],
        ]);

        $response->assertStatus(422);
        $this->assertDatabaseCount('juncoes', 0);
    }

    public function test_nao_permite_juntar_cartas_de_administradoras_diferentes(): void
    {
        $categoria = Categoria::factory()->create();
        $cartaA = Carta::factory()->create(['status' => 'disponivel', 'categoria_id' => $categoria->id]);
        $cartaB = Carta::factory()->create(['status' => 'disponivel', 'categoria_id' => $categoria->id]);

        $response = $this->actingAs(User::factory()->create())->postJson('/juncoes', [
            'carta_ids' => [$cartaA->id, $cartaB->id],
        ]);

        $response->assertStatus(422);
        $this->assertDatabaseCount('juncoes', 0);
    }

    public function test_nao_permite_juntar_carta_ja_reservada(): void
    {
        $categoria = Categoria::factory()->create();
        $administradora = Administradora::factory()->create();
        $cartaDisponivel = Carta::factory()->create(['status' => 'disponivel', 'categoria_id' => $categoria->id, 'administradora_id' => $administradora->id]);
        $cartaReservada = Carta::factory()->create(['status' => 'reservada', 'categoria_id' => $categoria->id, 'administradora_id' => $administradora->id]);

        $response = $this->actingAs(User::factory()->create())->postJson('/juncoes', [
            'carta_ids' => [$cartaDisponivel->id, $cartaReservada->id],
        ]);

        $response->assertStatus(422);
        $this->assertDatabaseCount('juncoes', 0);
    }

    public function test_requer_pelo_menos_duas_cartas(): void
    {
        $carta = Carta::factory()->create(['status' => 'disponivel']);

        $response = $this->actingAs(User::factory()->create())->postJson('/juncoes', [
            'carta_ids' => [$carta->id],
        ]);

        $response->assertJsonValidationErrors('carta_ids');
    }

    public function test_visitante_nao_autenticado_nao_pode_criar_juncao(): void
    {
        $cartaA = Carta::factory()->create(['status' => 'disponivel']);
        $cartaB = Carta::factory()->create(['status' => 'disponivel']);

        $response = $this->postJson('/juncoes', [
            'carta_ids' => [$cartaA->id, $cartaB->id],
        ]);

        $response->assertUnauthorized();
    }

    public function test_lista_juncoes_disponiveis_ordenadas_por_menor_entrada(): void
    {
        $juncaoCara = Juncao::factory()->create();
        $juncaoCara->cartas()->attach(Carta::factory()->create(['entrada' => 80_000]));

        $juncaoBarata = Juncao::factory()->create();
        $juncaoBarata->cartas()->attach(Carta::factory()->create(['entrada' => 10_000]));

        $response = $this->actingAs(User::factory()->create())->getJson('/juncoes?ordenar_por=entrada');

        $response->assertOk();
        $response->assertJsonPath('data.0.id', $juncaoBarata->id);
        $response->assertJsonPath('data.1.id', $juncaoCara->id);
    }

    public function test_lista_juncoes_nao_inclui_vendidas_por_padrao(): void
    {
        Juncao::factory()->create(['status' => 'disponivel']);
        Juncao::factory()->vendida()->create();

        $response = $this->actingAs(User::factory()->create())->getJson('/juncoes');

        $response->assertOk();
        $response->assertJsonCount(1, 'data');
    }
}
