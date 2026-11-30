<?php

namespace Tests\Feature;

use App\Models\Administradora;
use App\Models\AdministradoraVeiculoRegra;
use App\Models\Carta;
use App\Models\Categoria;
use App\Services\PropostaJuncaoService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PropostaJuncaoServiceTest extends TestCase
{
    use RefreshDatabase;

    private PropostaJuncaoService $propostaJuncaoService;

    protected function setUp(): void
    {
        parent::setUp();

        $this->propostaJuncaoService = app(PropostaJuncaoService::class);
    }

    public function test_combina_cartas_da_mesma_administradora_e_categoria_ate_atingir_o_credito_desejado(): void
    {
        $categoria = Categoria::factory()->create();
        $administradora = Administradora::factory()->create();

        Carta::factory()->create([
            'categoria_id' => $categoria->id,
            'administradora_id' => $administradora->id,
            'credito' => 60_000,
            'entrada' => 20_000,
            'valor_parcela' => 1_000,
            'saldo_devedor' => 40_000,
        ]);
        Carta::factory()->create([
            'categoria_id' => $categoria->id,
            'administradora_id' => $administradora->id,
            'credito' => 50_000,
            'entrada' => 15_000,
            'valor_parcela' => 800,
            'saldo_devedor' => 35_000,
        ]);

        $propostas = $this->propostaJuncaoService->gerar(['credito_desejado' => 100_000]);

        $proposta = $propostas['menor_parcela'];

        $this->assertNotNull($proposta);
        $this->assertSame($administradora->id, $proposta['administradora']->id);
        $this->assertSame(110_000.0, $proposta['credito_total']);
        $this->assertTrue($proposta['atingiu_credito']);
    }

    public function test_cada_objetivo_prioriza_a_proporcao_certa(): void
    {
        $categoria = Categoria::factory()->create();
        $administradora = Administradora::factory()->create();

        // Barata em parcela e saldo devedor, cara em entrada.
        $cartaBarata = Carta::factory()->create([
            'categoria_id' => $categoria->id,
            'administradora_id' => $administradora->id,
            'credito' => 100_000,
            'entrada' => 80_000,
            'valor_parcela' => 100,
            'saldo_devedor' => 100,
        ]);

        // Cara em parcela e saldo devedor, barata em entrada.
        $cartaCara = Carta::factory()->create([
            'categoria_id' => $categoria->id,
            'administradora_id' => $administradora->id,
            'credito' => 100_000,
            'entrada' => 100,
            'valor_parcela' => 80_000,
            'saldo_devedor' => 80_000,
        ]);

        $propostas = $this->propostaJuncaoService->gerar(['credito_desejado' => 100_000]);

        $this->assertTrue($propostas['menor_entrada']['cartas']->contains('id', $cartaCara->id));
        $this->assertTrue($propostas['menor_parcela']['cartas']->contains('id', $cartaBarata->id));
        $this->assertTrue($propostas['menor_saldo_devedor']['cartas']->contains('id', $cartaBarata->id));
    }

    public function test_carta_sem_o_dado_do_objetivo_nao_e_tratada_como_a_melhor_opcao(): void
    {
        $categoria = Categoria::factory()->create();
        $administradora = Administradora::factory()->create();

        // valor_parcela nulo (ex: ainda não informado na importação) não
        // pode "ganhar" de uma carta com parcela real só porque null vira
        // 0 na proporção — isso faria a proposta de menor parcela parecer
        // gratuita quando é só dado faltando.
        $cartaSemParcela = Carta::factory()->create([
            'categoria_id' => $categoria->id,
            'administradora_id' => $administradora->id,
            'credito' => 50_000,
            'valor_parcela' => null,
        ]);
        $cartaComParcelaReal = Carta::factory()->create([
            'categoria_id' => $categoria->id,
            'administradora_id' => $administradora->id,
            'credito' => 50_000,
            'valor_parcela' => 500,
        ]);

        $propostas = $this->propostaJuncaoService->gerar(['credito_desejado' => 50_000]);

        $proposta = $propostas['menor_parcela'];

        $this->assertTrue($proposta['cartas']->contains('id', $cartaComParcelaReal->id));
        $this->assertFalse($proposta['cartas']->contains('id', $cartaSemParcela->id));
        $this->assertSame(500.0, $proposta['parcela_total']);
    }

    public function test_administradora_sem_nenhum_dado_do_objetivo_nao_vence_uma_com_dado_real(): void
    {
        $categoria = Categoria::factory()->create();

        // Administradora A: só tem carta sem valor_parcela — soma 0, mas
        // é um 0 "falso" (falta dado), não devia ganhar da administradora
        // B só por "0 < 5000".
        $administradoraSemDado = Administradora::factory()->create();
        Carta::factory()->create([
            'categoria_id' => $categoria->id,
            'administradora_id' => $administradoraSemDado->id,
            'credito' => 100_000,
            'valor_parcela' => null,
        ]);

        $administradoraComDado = Administradora::factory()->create();
        Carta::factory()->create([
            'categoria_id' => $categoria->id,
            'administradora_id' => $administradoraComDado->id,
            'credito' => 100_000,
            'valor_parcela' => 5_000,
        ]);

        $propostas = $this->propostaJuncaoService->gerar(['credito_desejado' => 100_000]);

        $proposta = $propostas['menor_parcela'];

        $this->assertSame($administradoraComDado->id, $proposta['administradora']->id);
        $this->assertTrue($proposta['tem_dado_real']);
        $this->assertSame(5_000.0, $proposta['parcela_total']);
    }

    public function test_nao_combina_cartas_de_administradoras_diferentes(): void
    {
        $categoria = Categoria::factory()->create();

        Carta::factory()->create(['categoria_id' => $categoria->id, 'credito' => 60_000]);
        Carta::factory()->create(['categoria_id' => $categoria->id, 'credito' => 60_000]);

        $propostas = $this->propostaJuncaoService->gerar(['credito_desejado' => 100_000]);

        foreach ($propostas as $proposta) {
            $this->assertNotNull($proposta);
            $this->assertCount(1, $proposta['cartas']->pluck('administradora_id')->unique());
        }
    }

    public function test_ignora_cartas_reservadas_ou_vendidas(): void
    {
        $categoria = Categoria::factory()->create();
        $administradora = Administradora::factory()->create();

        Carta::factory()->reservada()->create(['categoria_id' => $categoria->id, 'administradora_id' => $administradora->id, 'credito' => 100_000]);
        Carta::factory()->vendida()->create(['categoria_id' => $categoria->id, 'administradora_id' => $administradora->id, 'credito' => 100_000]);

        $propostas = $this->propostaJuncaoService->gerar(['credito_desejado' => 100_000]);

        $this->assertNull($propostas['menor_parcela']);
        $this->assertNull($propostas['menor_entrada']);
        $this->assertNull($propostas['menor_saldo_devedor']);
    }

    public function test_respeita_o_filtro_de_categoria(): void
    {
        $categoriaAlvo = Categoria::factory()->create();
        $outraCategoria = Categoria::factory()->create();
        $administradora = Administradora::factory()->create();

        Carta::factory()->create(['categoria_id' => $outraCategoria->id, 'administradora_id' => $administradora->id, 'credito' => 100_000]);
        $cartaAlvo = Carta::factory()->create(['categoria_id' => $categoriaAlvo->id, 'administradora_id' => $administradora->id, 'credito' => 100_000]);

        $propostas = $this->propostaJuncaoService->gerar([
            'categoria_id' => $categoriaAlvo->id,
            'credito_desejado' => 100_000,
        ]);

        $this->assertTrue($propostas['menor_parcela']['cartas']->contains('id', $cartaAlvo->id));
        $this->assertSame(1, $propostas['menor_parcela']['cartas']->count());
    }

    public function test_respeita_o_filtro_de_ano_de_fabricacao(): void
    {
        $categoria = Categoria::factory()->create();

        $administradoraComLimite = Administradora::factory()->create();
        AdministradoraVeiculoRegra::query()->create([
            'administradora_id' => $administradoraComLimite->id,
            'subtipo' => 'carro_leve',
            'aceita' => true,
            'limite_ano_fabricacao' => 2018,
        ]);
        Carta::factory()->create([
            'categoria_id' => $categoria->id,
            'administradora_id' => $administradoraComLimite->id,
            'credito' => 100_000,
        ]);

        // Carro de 2015 é mais velho que o limite (2018) dessa administradora.
        $propostas = $this->propostaJuncaoService->gerar([
            'veiculo_subtipo' => 'carro_leve',
            'ano_fabricacao' => 2015,
            'credito_desejado' => 100_000,
        ]);

        $this->assertNull($propostas['menor_parcela']);
    }

    public function test_respeita_o_teto_de_entrada_maxima(): void
    {
        $categoria = Categoria::factory()->create();
        $administradora = Administradora::factory()->create();

        Carta::factory()->create([
            'categoria_id' => $categoria->id,
            'administradora_id' => $administradora->id,
            'credito' => 100_000,
            'entrada' => 90_000,
        ]);

        $propostas = $this->propostaJuncaoService->gerar([
            'credito_desejado' => 100_000,
            'entrada_maxima' => 10_000,
        ]);

        $this->assertNull($propostas['menor_parcela']);
    }

    public function test_sem_cartas_disponiveis_devolve_propostas_nulas(): void
    {
        $propostas = $this->propostaJuncaoService->gerar(['credito_desejado' => 100_000]);

        $this->assertNull($propostas['menor_parcela']);
        $this->assertNull($propostas['menor_entrada']);
        $this->assertNull($propostas['menor_saldo_devedor']);
    }
}
