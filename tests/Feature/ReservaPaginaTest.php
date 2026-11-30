<?php

namespace Tests\Feature;

use App\Models\Carta;
use App\Models\Reserva;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReservaPaginaTest extends TestCase
{
    use RefreshDatabase;

    public function test_pagina_minhas_reservas_lista_o_resumo_e_o_link_de_documentos(): void
    {
        $corretor = User::factory()->create();
        $carta = Carta::factory()->create(['status' => 'reservada', 'codigo' => 'C777']);
        Reserva::factory()->for($carta, 'reservavel')->create(['corretor_id' => $corretor->id]);

        $response = $this->actingAs($corretor)->get('/reservas');

        $response->assertOk();
        $response->assertViewIs('reservas.index');
        $response->assertSee('C777');
        $response->assertSee('Compartilhar no WhatsApp');
        $response->assertSee('Copiar');
        $response->assertSee('data-copy-target', false);
    }

    public function test_reservar_pelo_formulario_redireciona_para_minhas_reservas(): void
    {
        $carta = Carta::factory()->create(['status' => 'disponivel']);

        $response = $this->actingAs(User::factory()->create())->post('/reservas', [
            'tipo' => 'carta',
            'id' => $carta->id,
            'comissao_pct' => 4,
        ]);

        $response->assertRedirect(route('reservas.index'));
        $response->assertSessionHas('status');
    }

    public function test_reservar_item_indisponivel_pelo_formulario_volta_com_erro(): void
    {
        $carta = Carta::factory()->create(['status' => 'reservada']);

        $response = $this->actingAs(User::factory()->create())->post('/reservas', [
            'tipo' => 'carta',
            'id' => $carta->id,
            'comissao_pct' => 4,
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('erro');
    }

    public function test_cancelar_pelo_formulario_redireciona_com_mensagem(): void
    {
        $corretor = User::factory()->create();
        $carta = Carta::factory()->create(['status' => 'reservada']);
        $reserva = Reserva::factory()->for($carta, 'reservavel')->create(['corretor_id' => $corretor->id]);

        $response = $this->actingAs($corretor)->patch("/reservas/{$reserva->id}/cancelar");

        $response->assertRedirect(route('reservas.index'));
        $response->assertSessionHas('status');
        $this->assertSame('disponivel', $carta->refresh()->status);
    }

    public function test_concluir_pelo_formulario_redireciona_com_mensagem(): void
    {
        $corretor = User::factory()->create();
        $carta = Carta::factory()->create(['status' => 'reservada']);
        $reserva = Reserva::factory()->for($carta, 'reservavel')->create(['corretor_id' => $corretor->id]);

        $response = $this->actingAs($corretor)->patch("/reservas/{$reserva->id}/concluir");

        $response->assertRedirect(route('reservas.index'));
        $response->assertSessionHas('status');
        $this->assertSame('vendida', $carta->refresh()->status);
    }
}
