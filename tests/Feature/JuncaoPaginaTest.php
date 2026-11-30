<?php

namespace Tests\Feature;

use App\Models\Administradora;
use App\Models\Carta;
use App\Models\Categoria;
use App\Models\Juncao;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class JuncaoPaginaTest extends TestCase
{
    use RefreshDatabase;

    public function test_pagina_de_juncoes_lista_cartas_disponiveis_para_combinar(): void
    {
        Carta::factory()->create(['status' => 'disponivel', 'codigo' => 'C555']);

        $response = $this->actingAs(User::factory()->create())->get('/juncoes');

        $response->assertOk();
        $response->assertViewIs('juncoes.index');
        $response->assertSee('C555');
    }

    public function test_criar_juncao_pelo_formulario_redireciona_com_mensagem(): void
    {
        $categoria = Categoria::factory()->create();
        $administradora = Administradora::factory()->create();
        $cartaA = Carta::factory()->create(['status' => 'disponivel', 'categoria_id' => $categoria->id, 'administradora_id' => $administradora->id]);
        $cartaB = Carta::factory()->create(['status' => 'disponivel', 'categoria_id' => $categoria->id, 'administradora_id' => $administradora->id]);

        $response = $this->actingAs(User::factory()->create())->post('/juncoes', [
            'carta_ids' => [$cartaA->id, $cartaB->id],
        ]);

        $response->assertRedirect(route('juncoes.index'));
        $response->assertSessionHas('status');
    }

    public function test_criar_juncao_incompativel_pelo_formulario_volta_com_erro(): void
    {
        $cartaA = Carta::factory()->create(['status' => 'disponivel']);
        $cartaB = Carta::factory()->create(['status' => 'disponivel']);

        $response = $this->actingAs(User::factory()->create())->post('/juncoes', [
            'carta_ids' => [$cartaA->id, $cartaB->id],
        ]);

        $response->assertRedirect(route('juncoes.index'));
        $response->assertSessionHas('erro');
    }

    public function test_pagina_de_juncoes_mostra_as_disponiveis_com_acao_de_reservar(): void
    {
        $juncao = Juncao::factory()->create();
        $juncao->cartas()->attach(Carta::factory()->create());

        $response = $this->actingAs(User::factory()->create())->get('/juncoes');

        $response->assertOk();
        $response->assertSee('Reservar');
    }
}
