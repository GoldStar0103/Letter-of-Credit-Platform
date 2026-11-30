<?php

namespace Tests\Feature;

use App\Exceptions\ItemIndisponivelException;
use App\Models\Carta;
use App\Models\Juncao;
use App\Models\Reserva;
use App\Models\User;
use App\Services\ReservaService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReservaServiceTest extends TestCase
{
    use RefreshDatabase;

    private ReservaService $reservaService;

    protected function setUp(): void
    {
        parent::setUp();

        $this->reservaService = app(ReservaService::class);
    }

    public function test_entrada_final_soma_comissao_sobre_o_credito(): void
    {
        $carta = Carta::factory()->create(['credito' => 100_000, 'entrada' => 50_000]);

        $entradaFinal = $this->reservaService->calcularEntradaFinal($carta, 4);

        $this->assertSame(54_000.0, $entradaFinal);
    }

    public function test_entrada_final_de_uma_juncao_usa_a_soma_das_cartas_membro(): void
    {
        $juncao = Juncao::factory()->create();
        $juncao->cartas()->attach(Carta::factory()->create(['credito' => 60_000, 'entrada' => 30_000]));
        $juncao->cartas()->attach(Carta::factory()->create(['credito' => 40_000, 'entrada' => 20_000]));

        $entradaFinal = $this->reservaService->calcularEntradaFinal($juncao, 5);

        // credito total 100_000, entrada total 50_000, comissao 5% => 55_000
        $this->assertSame(55_000.0, $entradaFinal);
    }

    public function test_reservar_uma_carta_disponivel_cria_a_reserva_e_bloqueia_a_carta(): void
    {
        $carta = Carta::factory()->create(['status' => 'disponivel']);
        $corretor = User::factory()->create();

        $reserva = $this->reservaService->reservar($carta, $corretor, 4);

        $this->assertSame('ativa', $reserva->status);
        $this->assertSame($corretor->id, $reserva->corretor_id);
        $this->assertSame('reservada', $carta->refresh()->status);
        $this->assertTrue($reserva->expira_em->isFuture());
    }

    public function test_reservar_usa_prazo_padrao_de_24_horas(): void
    {
        $carta = Carta::factory()->create(['status' => 'disponivel']);

        $reserva = $this->reservaService->reservar($carta, User::factory()->create(), 4);

        $this->assertEqualsWithDelta(
            now()->addHours(24)->getTimestamp(),
            $reserva->expira_em->getTimestamp(),
            5
        );
    }

    public function test_reservar_uma_carta_indisponivel_lanca_excecao(): void
    {
        $carta = Carta::factory()->create(['status' => 'reservada']);
        $corretor = User::factory()->create();

        $this->expectException(ItemIndisponivelException::class);

        $this->reservaService->reservar($carta, $corretor, 4);
    }

    public function test_reservar_uma_juncao_bloqueia_todas_as_cartas_membro(): void
    {
        $juncao = Juncao::factory()->create();
        $cartaA = Carta::factory()->create(['status' => 'disponivel']);
        $cartaB = Carta::factory()->create(['status' => 'disponivel']);
        $juncao->cartas()->attach([$cartaA->id, $cartaB->id]);
        $corretor = User::factory()->create();

        $this->reservaService->reservar($juncao, $corretor, 3);

        $this->assertSame('reservada', $juncao->refresh()->status);
        $this->assertSame('reservada', $cartaA->refresh()->status);
        $this->assertSame('reservada', $cartaB->refresh()->status);
    }

    public function test_reservar_uma_juncao_falha_se_uma_carta_membro_ja_estiver_reservada(): void
    {
        $juncao = Juncao::factory()->create();
        $cartaDisponivel = Carta::factory()->create(['status' => 'disponivel']);
        $cartaJaReservada = Carta::factory()->create(['status' => 'reservada']);
        $juncao->cartas()->attach([$cartaDisponivel->id, $cartaJaReservada->id]);
        $corretor = User::factory()->create();

        $this->expectException(ItemIndisponivelException::class);

        $this->reservaService->reservar($juncao, $corretor, 3);

        $this->assertSame('disponivel', $cartaDisponivel->refresh()->status);
    }

    public function test_cancelar_libera_a_carta_de_volta_para_disponivel(): void
    {
        $carta = Carta::factory()->create(['status' => 'disponivel']);
        $reserva = $this->reservaService->reservar($carta, User::factory()->create(), 4);

        $this->reservaService->cancelar($reserva);

        $this->assertSame('cancelada', $reserva->refresh()->status);
        $this->assertSame('disponivel', $carta->refresh()->status);
    }

    public function test_concluir_marca_a_carta_como_vendida(): void
    {
        $carta = Carta::factory()->create(['status' => 'disponivel']);
        $reserva = $this->reservaService->reservar($carta, User::factory()->create(), 4);

        $this->reservaService->concluir($reserva);

        $this->assertSame('concluida', $reserva->refresh()->status);
        $this->assertSame('vendida', $carta->refresh()->status);
    }

    public function test_expirar_vencidas_libera_apenas_as_reservas_ativas_cujo_prazo_passou(): void
    {
        $cartaVencida = Carta::factory()->create(['status' => 'reservada']);
        $reservaVencida = Reserva::factory()->for($cartaVencida, 'reservavel')->vencidaMasAtiva()->create();

        $cartaDentroDoPrazo = Carta::factory()->create(['status' => 'reservada']);
        $reservaDentroDoPrazo = Reserva::factory()->for($cartaDentroDoPrazo, 'reservavel')->create();

        $total = $this->reservaService->expirarVencidas();

        $this->assertSame(1, $total);
        $this->assertSame('expirada', $reservaVencida->refresh()->status);
        $this->assertSame('disponivel', $cartaVencida->refresh()->status);
        $this->assertSame('ativa', $reservaDentroDoPrazo->refresh()->status);
        $this->assertSame('reservada', $cartaDentroDoPrazo->refresh()->status);
    }
}
