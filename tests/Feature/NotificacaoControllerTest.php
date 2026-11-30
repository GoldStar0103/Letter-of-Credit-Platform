<?php

namespace Tests\Feature;

use App\Models\Categoria;
use App\Models\User;
use App\Notifications\NovaCartaNaCategoriaFavorita;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NotificacaoControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_corretor_ve_apenas_as_proprias_notificacoes(): void
    {
        $categoria = Categoria::factory()->create();
        $corretorA = User::factory()->create();
        $corretorB = User::factory()->create();
        $corretorA->notify(new NovaCartaNaCategoriaFavorita($categoria, 3));
        $corretorB->notify(new NovaCartaNaCategoriaFavorita($categoria, 5));

        $response = $this->actingAs($corretorA)->getJson('/notificacoes');

        $response->assertOk();
        $response->assertJsonCount(1, 'data');
        $response->assertJsonPath('data.0.quantidade', 3);
        $response->assertJsonPath('data.0.lida', false);
    }

    public function test_corretor_pode_marcar_a_propria_notificacao_como_lida(): void
    {
        $categoria = Categoria::factory()->create();
        $corretor = User::factory()->create();
        $corretor->notify(new NovaCartaNaCategoriaFavorita($categoria, 3));
        $notificacao = $corretor->notifications()->first();

        $response = $this->actingAs($corretor)->patchJson("/notificacoes/{$notificacao->id}/marcar-lida");

        $response->assertOk();
        $this->assertNotNull($notificacao->refresh()->read_at);
    }

    public function test_corretor_nao_pode_marcar_notificacao_de_outro_corretor_como_lida(): void
    {
        $categoria = Categoria::factory()->create();
        $dono = User::factory()->create();
        $outro = User::factory()->create();
        $dono->notify(new NovaCartaNaCategoriaFavorita($categoria, 3));
        $notificacao = $dono->notifications()->first();

        $response = $this->actingAs($outro)->patchJson("/notificacoes/{$notificacao->id}/marcar-lida");

        $response->assertForbidden();
        $this->assertNull($notificacao->refresh()->read_at);
    }

    public function test_visitante_nao_autenticado_nao_acessa_notificacoes(): void
    {
        $response = $this->getJson('/notificacoes');

        $response->assertUnauthorized();
    }
}
