<?php

namespace Tests\Feature;

use App\Models\Administradora;
use App\Models\Carta;
use App\Models\Categoria;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HomePaginaTest extends TestCase
{
    use RefreshDatabase;

    public function test_pagina_inicial_e_visivel_sem_login_e_sem_busca(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertViewIs('home.index');
        $response->assertSee('Buscar crédito');
    }

    public function test_filtro_de_categoria_so_lista_imoveis_e_veiculos(): void
    {
        // "Imóveis" já existe antes de qualquer teste rodar: a migração
        // 2026_11_27_165738 a insere como parte da migração em si (ver
        // merge_imoveis_urbanos_rurais_categorias.php).
        Categoria::factory()->create(['nome' => 'Veículos']);
        Categoria::factory()->create(['nome' => 'Veículos Pesados']);

        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('Imóveis');
        $response->assertSee('Veículos');
        $response->assertDontSee('Veículos Pesados');
    }

    public function test_busca_por_credito_mostra_propostas_para_visitante_sem_login(): void
    {
        $categoria = Categoria::factory()->create();
        $administradora = Administradora::factory()->create();

        Carta::factory()->create([
            'codigo' => 'C777',
            'categoria_id' => $categoria->id,
            'administradora_id' => $administradora->id,
            'credito' => 100_000,
        ]);

        $response = $this->get('/?'.http_build_query(['credito_desejado' => 100_000]));

        $response->assertOk();
        $response->assertSee('Menor parcela');
        $response->assertSee('C777');
        $response->assertSee('Entre para reservar');
    }

    public function test_corretor_autenticado_ve_botao_de_reservar_a_proposta(): void
    {
        $categoria = Categoria::factory()->create();
        $administradora = Administradora::factory()->create();

        Carta::factory()->create([
            'categoria_id' => $categoria->id,
            'administradora_id' => $administradora->id,
            'credito' => 100_000,
        ]);

        $response = $this->actingAs(User::factory()->create())
            ->get('/?'.http_build_query(['credito_desejado' => 100_000]));

        $response->assertOk();
        $response->assertSee('Reservar esta proposta');
    }

    public function test_sem_cartas_suficientes_mostra_mensagem_vazia(): void
    {
        $response = $this->get('/?'.http_build_query(['credito_desejado' => 100_000]));

        $response->assertOk();
        $response->assertSee('Nenhuma combinação de cartas disponíveis');
    }
}
