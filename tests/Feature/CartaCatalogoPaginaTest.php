<?php

namespace Tests\Feature;

use App\Models\Carta;
use App\Models\Categoria;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CartaCatalogoPaginaTest extends TestCase
{
    use RefreshDatabase;

    /**
     * As categorias "mestre" além de Imóveis/Veículos (Capital de Giro,
     * Veículos Pesados etc.) nunca recebem uma carta importada — ver
     * CategoriaMapper::nomesValidos. Oferecê-las no filtro só confundia o
     * corretor com opções que nunca retornam resultado (ver fluxo
     * confirmado pelo cliente, 2026-12-01).
     */
    public function test_filtro_de_categoria_so_lista_imoveis_e_veiculos(): void
    {
        // "Imóveis" já existe antes de qualquer teste rodar: a migração
        // 2026_11_27_165738 a insere como parte da migração em si (ver
        // merge_imoveis_urbanos_rurais_categorias.php).
        Categoria::factory()->create(['nome' => 'Veículos']);
        Categoria::factory()->create(['nome' => 'Capital de Giro']);

        $response = $this->get('/cartas');

        $response->assertOk();
        $response->assertSee('Imóveis');
        $response->assertSee('Veículos');
        $response->assertDontSee('Capital de Giro');
    }

    public function test_pagina_do_catalogo_e_visivel_sem_login(): void
    {
        $carta = Carta::factory()->create(['status' => 'disponivel', 'codigo' => 'C999']);

        $response = $this->get('/cartas');

        $response->assertOk();
        $response->assertViewIs('cartas.index');
        $response->assertSee('C999');
        $response->assertSee('Entre', false);
    }

    public function test_pagina_do_catalogo_mostra_formulario_de_reserva_para_corretor_autenticado(): void
    {
        Carta::factory()->create(['status' => 'disponivel', 'codigo' => 'C998']);

        $response = $this->actingAs(User::factory()->create())->get('/cartas');

        $response->assertOk();
        $response->assertSee('Reservar');
    }
}
