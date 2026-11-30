<?php

namespace Tests\Feature;

use App\Models\Administradora;
use App\Models\AdministradoraImovelRegra;
use App\Models\AdministradoraVeiculoRegra;
use App\Models\Carta;
use App\Models\Categoria;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CartaControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_lista_apenas_cartas_disponiveis_por_padrao(): void
    {
        Carta::factory()->create(['status' => 'disponivel']);
        Carta::factory()->create(['status' => 'reservada']);
        Carta::factory()->create(['status' => 'vendida']);

        $response = $this->actingAs(User::factory()->create())->getJson('/cartas');

        $response->assertOk();
        $response->assertJsonCount(1, 'data');
        $response->assertJsonPath('data.0.status', 'disponivel');
    }

    public function test_marca_atualizada_hoje_quando_a_data_de_atualizacao_e_hoje(): void
    {
        Carta::factory()->create(['status' => 'disponivel', 'data_atualizacao' => now()]);
        Carta::factory()->create(['status' => 'disponivel', 'data_atualizacao' => now()->subDays(3)]);

        $response = $this->getJson('/cartas');

        $response->assertOk();
        $marcadas = collect($response->json('data'))->pluck('atualizada_hoje');
        $this->assertEqualsCanonicalizing([true, false], $marcadas->all());
    }

    public function test_catalogo_e_visivel_sem_login(): void
    {
        Carta::factory()->create(['status' => 'disponivel']);

        $response = $this->getJson('/cartas');

        $response->assertOk();
        $response->assertJsonCount(1, 'data');
    }

    public function test_filtra_por_categoria_e_administradora(): void
    {
        $categoria = Categoria::factory()->create();
        $administradora = Administradora::factory()->create();

        $cartaCorreta = Carta::factory()->create([
            'status' => 'disponivel',
            'categoria_id' => $categoria->id,
            'administradora_id' => $administradora->id,
        ]);
        Carta::factory()->create(['status' => 'disponivel']);

        $response = $this->actingAs(User::factory()->create())->getJson(
            "/cartas?categoria_id={$categoria->id}&administradora_id={$administradora->id}"
        );

        $response->assertOk();
        $response->assertJsonCount(1, 'data');
        $response->assertJsonPath('data.0.id', $cartaCorreta->id);
    }

    public function test_filtra_imoveis_por_subtipo_conforme_a_regra_da_administradora(): void
    {
        $categoriaImoveis = Categoria::factory()->create();

        $administradoraUrbana = Administradora::factory()->create();
        AdministradoraImovelRegra::query()->create([
            'administradora_id' => $administradoraUrbana->id,
            'subtipo' => 'urbano',
            'aceita' => true,
        ]);

        $administradoraRural = Administradora::factory()->create();
        AdministradoraImovelRegra::query()->create([
            'administradora_id' => $administradoraRural->id,
            'subtipo' => 'rural',
            'aceita' => true,
        ]);

        $cartaUrbana = Carta::factory()->create([
            'status' => 'disponivel',
            'categoria_id' => $categoriaImoveis->id,
            'administradora_id' => $administradoraUrbana->id,
        ]);
        $cartaRural = Carta::factory()->create([
            'status' => 'disponivel',
            'categoria_id' => $categoriaImoveis->id,
            'administradora_id' => $administradoraRural->id,
        ]);

        $usuario = User::factory()->create();

        $respostaUrbano = $this->actingAs($usuario)->getJson(
            "/cartas?categoria_id={$categoriaImoveis->id}&imovel_subtipo=urbano"
        );
        $respostaUrbano->assertOk();
        $respostaUrbano->assertJsonCount(1, 'data');
        $respostaUrbano->assertJsonPath('data.0.id', $cartaUrbana->id);

        $respostaRural = $this->actingAs($usuario)->getJson(
            "/cartas?categoria_id={$categoriaImoveis->id}&imovel_subtipo=rural"
        );
        $respostaRural->assertOk();
        $respostaRural->assertJsonCount(1, 'data');
        $respostaRural->assertJsonPath('data.0.id', $cartaRural->id);
    }

    public function test_imovel_subtipo_invalido_e_ignorado(): void
    {
        Carta::factory()->create(['status' => 'disponivel']);

        $response = $this->actingAs(User::factory()->create())->getJson('/cartas?imovel_subtipo=invalido');

        $response->assertOk();
        $response->assertJsonCount(1, 'data');
    }

    public function test_filtra_veiculos_por_subtipo_conforme_a_regra_da_administradora(): void
    {
        $categoriaVeiculos = Categoria::factory()->create();

        $administradoraComPainelSolar = Administradora::factory()->create();
        AdministradoraVeiculoRegra::query()->create([
            'administradora_id' => $administradoraComPainelSolar->id,
            'subtipo' => 'painel_solar',
            'aceita' => true,
        ]);

        $administradoraSemPainelSolar = Administradora::factory()->create();
        AdministradoraVeiculoRegra::query()->create([
            'administradora_id' => $administradoraSemPainelSolar->id,
            'subtipo' => 'painel_solar',
            'aceita' => false,
        ]);

        $cartaComPainelSolar = Carta::factory()->create([
            'status' => 'disponivel',
            'categoria_id' => $categoriaVeiculos->id,
            'administradora_id' => $administradoraComPainelSolar->id,
        ]);
        Carta::factory()->create([
            'status' => 'disponivel',
            'categoria_id' => $categoriaVeiculos->id,
            'administradora_id' => $administradoraSemPainelSolar->id,
        ]);

        $response = $this->actingAs(User::factory()->create())->getJson(
            "/cartas?categoria_id={$categoriaVeiculos->id}&veiculo_subtipo=painel_solar"
        );

        $response->assertOk();
        $response->assertJsonCount(1, 'data');
        $response->assertJsonPath('data.0.id', $cartaComPainelSolar->id);
    }

    public function test_veiculo_subtipo_invalido_e_ignorado(): void
    {
        Carta::factory()->create(['status' => 'disponivel']);

        $response = $this->actingAs(User::factory()->create())->getJson('/cartas?veiculo_subtipo=invalido');

        $response->assertOk();
        $response->assertJsonCount(1, 'data');
    }

    public function test_filtra_veiculos_por_ano_de_fabricacao_conforme_o_limite_da_regra(): void
    {
        $categoriaVeiculos = Categoria::factory()->create();

        $administradoraComLimite = Administradora::factory()->create();
        AdministradoraVeiculoRegra::query()->create([
            'administradora_id' => $administradoraComLimite->id,
            'subtipo' => 'carro_leve',
            'aceita' => true,
            'limite_ano_fabricacao' => 2018,
        ]);

        $administradoraSemLimite = Administradora::factory()->create();
        AdministradoraVeiculoRegra::query()->create([
            'administradora_id' => $administradoraSemLimite->id,
            'subtipo' => 'carro_leve',
            'aceita' => true,
        ]);

        $cartaComLimite = Carta::factory()->create([
            'status' => 'disponivel',
            'categoria_id' => $categoriaVeiculos->id,
            'administradora_id' => $administradoraComLimite->id,
        ]);
        $cartaSemLimite = Carta::factory()->create([
            'status' => 'disponivel',
            'categoria_id' => $categoriaVeiculos->id,
            'administradora_id' => $administradoraSemLimite->id,
        ]);

        $usuario = User::factory()->create();

        // Carro de 2015 é mais velho que o limite (2018) da primeira
        // administradora, então ela some; a sem limite continua aceitando.
        $respostaCarroAntigo = $this->actingAs($usuario)->getJson(
            "/cartas?categoria_id={$categoriaVeiculos->id}&veiculo_subtipo=carro_leve&ano_fabricacao=2015"
        );
        $respostaCarroAntigo->assertOk();
        $respostaCarroAntigo->assertJsonCount(1, 'data');
        $respostaCarroAntigo->assertJsonPath('data.0.id', $cartaSemLimite->id);

        // Carro de 2020 atende o limite das duas.
        $respostaCarroNovo = $this->actingAs($usuario)->getJson(
            "/cartas?categoria_id={$categoriaVeiculos->id}&veiculo_subtipo=carro_leve&ano_fabricacao=2020"
        );
        $respostaCarroNovo->assertOk();
        $respostaCarroNovo->assertJsonCount(2, 'data');
        $this->assertEqualsCanonicalizing(
            [$cartaComLimite->id, $cartaSemLimite->id],
            collect($respostaCarroNovo->json('data'))->pluck('id')->all()
        );
    }

    public function test_ordena_por_menor_entrada(): void
    {
        $cartaCara = Carta::factory()->create(['status' => 'disponivel', 'entrada' => 90_000]);
        $cartaBarata = Carta::factory()->create(['status' => 'disponivel', 'entrada' => 10_000]);
        $cartaMedia = Carta::factory()->create(['status' => 'disponivel', 'entrada' => 50_000]);

        $response = $this->getJson('/cartas?ordenar_por=entrada');

        $response->assertOk();
        $response->assertJsonPath('data.0.id', $cartaBarata->id);
        $response->assertJsonPath('data.1.id', $cartaMedia->id);
        $response->assertJsonPath('data.2.id', $cartaCara->id);
    }

    public function test_ordena_por_menor_parcela(): void
    {
        $parcelaAlta = Carta::factory()->create(['status' => 'disponivel', 'valor_parcela' => 5_000]);
        $parcelaBaixa = Carta::factory()->create(['status' => 'disponivel', 'valor_parcela' => 500]);

        $response = $this->getJson('/cartas?ordenar_por=parcela');

        $response->assertJsonPath('data.0.id', $parcelaBaixa->id);
        $response->assertJsonPath('data.1.id', $parcelaAlta->id);
    }

    public function test_ordena_por_menor_saldo_devedor(): void
    {
        $saldoAlto = Carta::factory()->create(['status' => 'disponivel', 'saldo_devedor' => 200_000]);
        $saldoBaixo = Carta::factory()->create(['status' => 'disponivel', 'saldo_devedor' => 20_000]);

        $response = $this->getJson('/cartas?ordenar_por=saldo_devedor');

        $response->assertJsonPath('data.0.id', $saldoBaixo->id);
        $response->assertJsonPath('data.1.id', $saldoAlto->id);
    }

    public function test_ordenar_por_invalido_e_ignorado(): void
    {
        Carta::factory()->create(['status' => 'disponivel']);

        $response = $this->getJson('/cartas?ordenar_por=inventado');

        $response->assertOk();
        $response->assertJsonCount(1, 'data');
    }
}
