<?php

namespace Tests\Feature;

use App\Models\Administradora;
use App\Models\AdministradoraVeiculoRegra;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdministradoraAceitaVeiculoTest extends TestCase
{
    use RefreshDatabase;

    public function test_retorna_true_quando_existe_regra_confirmada(): void
    {
        $administradora = Administradora::factory()->create();
        AdministradoraVeiculoRegra::query()->create([
            'administradora_id' => $administradora->id,
            'subtipo' => 'painel_solar',
            'aceita' => true,
        ]);

        $this->assertTrue($administradora->aceitaVeiculo('painel_solar'));
    }

    public function test_retorna_false_quando_a_regra_confirmada_e_nao(): void
    {
        $administradora = Administradora::factory()->create();
        AdministradoraVeiculoRegra::query()->create([
            'administradora_id' => $administradora->id,
            'subtipo' => 'painel_solar',
            'aceita' => false,
        ]);

        $this->assertFalse($administradora->aceitaVeiculo('painel_solar'));
    }

    /**
     * Ausência de regra significa "ainda não confirmado", não "não
     * aceita" — mas o retorno é false pra não incluir a carta num filtro
     * sem confirmação real.
     */
    public function test_retorna_false_quando_nao_ha_regra_cadastrada(): void
    {
        $administradora = Administradora::factory()->create();

        $this->assertFalse($administradora->aceitaVeiculo('linha_amarela'));
    }

    public function test_regra_veiculo_expoe_limite_ano_apenas_novos_e_garantia_extra(): void
    {
        $administradora = Administradora::factory()->create();
        AdministradoraVeiculoRegra::query()->create([
            'administradora_id' => $administradora->id,
            'subtipo' => 'implemento_rodoviarios',
            'aceita' => true,
            'limite_ano_fabricacao' => 10,
            'apenas_novos' => false,
            'exige_garantia_extra' => true,
        ]);

        $regra = $administradora->regraVeiculo('implemento_rodoviarios');

        $this->assertNotNull($regra);
        $this->assertSame(10, $regra->limite_ano_fabricacao);
        $this->assertFalse($regra->apenas_novos);
        $this->assertTrue($regra->exige_garantia_extra);
    }

    public function test_regra_veiculo_retorna_null_quando_nao_ha_regra(): void
    {
        $administradora = Administradora::factory()->create();

        $this->assertNull($administradora->regraVeiculo('carro_leve'));
    }
}
