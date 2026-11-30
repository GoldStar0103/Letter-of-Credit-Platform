<?php

namespace Tests\Feature;

use App\Models\Administradora;
use App\Models\Carta;
use App\Models\Juncao;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FichaControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_corretor_autenticado_gera_a_ficha_pdf_de_uma_carta(): void
    {
        $administradora = Administradora::factory()->create(['nome' => 'Porto Seguro']);
        $carta = Carta::factory()->create([
            'codigo' => 'C42',
            'administradora_id' => $administradora->id,
            'credito' => 100_000,
            'entrada' => 50_000,
        ]);

        $response = $this->actingAs(User::factory()->create(['name' => 'Fulano Corretor']))->get(
            "/fichas?tipo=carta&id={$carta->id}&comissao_pct=4"
        );

        $response->assertOk();
        $response->assertHeader('content-type', 'application/pdf');
    }

    public function test_corretor_autenticado_gera_a_ficha_pdf_de_uma_juncao(): void
    {
        $juncao = Juncao::factory()->create();
        $juncao->cartas()->attach(Carta::factory()->create());
        $juncao->cartas()->attach(Carta::factory()->create());

        $response = $this->actingAs(User::factory()->create())->get(
            "/fichas?tipo=juncao&id={$juncao->id}&comissao_pct=2"
        );

        $response->assertOk();
        $response->assertHeader('content-type', 'application/pdf');
    }

    public function test_visitante_nao_autenticado_nao_gera_ficha(): void
    {
        $carta = Carta::factory()->create();

        $response = $this->get("/fichas?tipo=carta&id={$carta->id}&comissao_pct=4");

        $response->assertRedirect('/login');
    }

    public function test_comissao_acima_de_5_porcento_e_rejeitada(): void
    {
        $carta = Carta::factory()->create();

        $response = $this->actingAs(User::factory()->create())->get(
            "/fichas?tipo=carta&id={$carta->id}&comissao_pct=6"
        );

        $response->assertInvalid('comissao_pct');
    }
}
