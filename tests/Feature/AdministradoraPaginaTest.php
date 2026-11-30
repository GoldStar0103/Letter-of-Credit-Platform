<?php

namespace Tests\Feature;

use App\Models\Administradora;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdministradoraPaginaTest extends TestCase
{
    use RefreshDatabase;

    public function test_pagina_de_administradoras_mostra_o_link_das_regras(): void
    {
        Administradora::factory()->create(['nome' => 'Porto Seguro', 'regras_url' => 'https://exemplo.com/porto.pdf']);

        $response = $this->get('/administradoras');

        $response->assertOk();
        $response->assertViewIs('administradoras.index');
        $response->assertSee('Porto Seguro');
        $response->assertSee('https://exemplo.com/porto.pdf', false);
    }
}
