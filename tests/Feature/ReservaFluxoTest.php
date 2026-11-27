<?php

namespace Tests\Feature;

use App\Models\Carta;
use App\Models\Reserva;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReservaFluxoTest extends TestCase
{
    use RefreshDatabase;

    public function test_corretor_autenticado_pode_reservar_uma_carta_disponivel(): void
    {
        $corretor = User::factory()->create();
        $carta = Carta::factory()->create(['status' => 'disponivel', 'credito' => 100_000, 'entrada' => 50_000]);

        $response = $this->actingAs($corretor)->postJson('/reservas', [
            'tipo' => 'carta',
            'id' => $carta->id,
            'comissao_pct' => 4,
        ]);

        $response->assertCreated();
        $response->assertJsonPath('data.status', 'ativa');
        $response->assertJsonPath('data.entrada_final', '54000.00');
        $this->assertSame('reservada', $carta->refresh()->status);
    }

    public function test_reservar_uma_carta_ja_reservada_retorna_conflito(): void
    {
        $carta = Carta::factory()->create(['status' => 'reservada']);

        $response = $this->actingAs(User::factory()->create())->postJson('/reservas', [
            'tipo' => 'carta',
            'id' => $carta->id,
            'comissao_pct' => 4,
        ]);

        $response->assertStatus(409);
    }

    public function test_visitante_nao_autenticado_nao_pode_reservar(): void
    {
        $carta = Carta::factory()->create(['status' => 'disponivel']);

        $response = $this->postJson('/reservas', [
            'tipo' => 'carta',
            'id' => $carta->id,
            'comissao_pct' => 4,
        ]);

        $response->assertUnauthorized();
    }

    public function test_corretor_so_ve_as_suas_proprias_reservas(): void
    {
        $corretorA = User::factory()->create();
        $corretorB = User::factory()->create();
        Reserva::factory()->create(['corretor_id' => $corretorA->id]);
        Reserva::factory()->create(['corretor_id' => $corretorB->id]);

        $response = $this->actingAs($corretorA)->getJson('/reservas');

        $response->assertOk();
        $response->assertJsonCount(1, 'data');
    }

    public function test_corretor_nao_pode_cancelar_reserva_de_outro_corretor(): void
    {
        $dono = User::factory()->create();
        $outro = User::factory()->create();
        $reserva = Reserva::factory()->create(['corretor_id' => $dono->id]);

        $response = $this->actingAs($outro)->patchJson("/reservas/{$reserva->id}/cancelar");

        $response->assertForbidden();
    }

    public function test_cancelar_a_propria_reserva_libera_a_carta(): void
    {
        $corretor = User::factory()->create();
        $carta = Carta::factory()->create(['status' => 'reservada']);
        $reserva = Reserva::factory()->for($carta, 'reservavel')->create(['corretor_id' => $corretor->id]);

        $response = $this->actingAs($corretor)->patchJson("/reservas/{$reserva->id}/cancelar");

        $response->assertOk();
        $response->assertJsonPath('data.status', 'cancelada');
        $this->assertSame('disponivel', $carta->refresh()->status);
    }

    public function test_concluir_a_propria_reserva_marca_a_carta_como_vendida(): void
    {
        $corretor = User::factory()->create();
        $carta = Carta::factory()->create(['status' => 'reservada']);
        $reserva = Reserva::factory()->for($carta, 'reservavel')->create(['corretor_id' => $corretor->id]);

        $response = $this->actingAs($corretor)->patchJson("/reservas/{$reserva->id}/concluir");

        $response->assertOk();
        $response->assertJsonPath('data.status', 'concluida');
        $this->assertSame('vendida', $carta->refresh()->status);
    }
}
