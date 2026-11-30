<?php

namespace Tests\Feature;

use App\Models\Categoria;
use App\Models\User;
use App\Notifications\NovaCartaNaCategoriaFavorita;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NotificacaoPaginaTest extends TestCase
{
    use RefreshDatabase;

    public function test_pagina_de_notificacoes_lista_a_mensagem_e_permite_marcar_como_lida(): void
    {
        $corretor = User::factory()->create();
        $categoria = Categoria::factory()->create(['nome' => 'Veículos']);
        $corretor->notify(new NovaCartaNaCategoriaFavorita($categoria, 3));

        $response = $this->actingAs($corretor)->get('/notificacoes');

        $response->assertOk();
        $response->assertViewIs('notificacoes.index');
        $response->assertSee('Marcar como lida');

        $notificacao = $corretor->notifications()->first();

        $marcar = $this->actingAs($corretor)->patch("/notificacoes/{$notificacao->id}/marcar-lida");

        $marcar->assertRedirect(route('notificacoes.index'));
        $marcar->assertSessionHas('status');
        $this->assertNotNull($notificacao->refresh()->read_at);
    }
}
