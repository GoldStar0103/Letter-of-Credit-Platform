<?php

namespace Tests\Feature;

// use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    /**
     * A página inicial redireciona pro catálogo público de cartas.
     */
    public function test_a_raiz_redireciona_para_o_catalogo(): void
    {
        $response = $this->get('/');

        $response->assertRedirect('/cartas');
    }
}
