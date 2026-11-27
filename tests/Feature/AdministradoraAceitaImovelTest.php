<?php

namespace Tests\Feature;

use App\Models\Administradora;
use App\Models\AdministradoraImovelRegra;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdministradoraAceitaImovelTest extends TestCase
{
    use RefreshDatabase;

    public function test_retorna_true_quando_existe_regra_confirmada(): void
    {
        $administradora = Administradora::factory()->create();
        AdministradoraImovelRegra::query()->create([
            'administradora_id' => $administradora->id,
            'subtipo' => 'rural',
            'aceita' => true,
        ]);

        $this->assertTrue($administradora->aceitaImovel('rural'));
    }

    public function test_retorna_false_quando_a_regra_confirmada_e_nao(): void
    {
        $administradora = Administradora::factory()->create();
        AdministradoraImovelRegra::query()->create([
            'administradora_id' => $administradora->id,
            'subtipo' => 'rural',
            'aceita' => false,
        ]);

        $this->assertFalse($administradora->aceitaImovel('rural'));
    }

    /**
     * Ausência de regra significa "ainda não confirmado", não "não
     * aceita" — mas o retorno é false pra não incluir a carta num filtro
     * sem confirmação real.
     */
    public function test_retorna_false_quando_nao_ha_regra_cadastrada(): void
    {
        $administradora = Administradora::factory()->create();

        $this->assertFalse($administradora->aceitaImovel('capital_de_giro'));
    }
}
