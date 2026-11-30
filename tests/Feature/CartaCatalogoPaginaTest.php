<?php

namespace Tests\Feature;

use App\Models\Carta;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CartaCatalogoPaginaTest extends TestCase
{
    use RefreshDatabase;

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
