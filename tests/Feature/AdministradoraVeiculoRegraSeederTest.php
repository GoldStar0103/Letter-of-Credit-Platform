<?php

namespace Tests\Feature;

use App\Models\Administradora;
use Database\Seeders\AdministradoraVeiculoRegraSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdministradoraVeiculoRegraSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_interpreta_cada_formato_de_valor_da_tabela_do_pdf(): void
    {
        $this->seed(AdministradoraVeiculoRegraSeeder::class);

        // "NÃO" -> não aceita.
        $itau = Administradora::query()->where('nome', 'Itaú')->first();
        $this->assertFalse($itau->aceitaVeiculo('veiculos_leilao'));

        // "ACEITA" puro -> aceita, sem limite de ano, sem exigências.
        $ademicon = Administradora::query()->where('nome', 'ADEMICON')->first();
        $regraAdemicon = $ademicon->regraVeiculo('veiculos_leilao');
        $this->assertTrue($regraAdemicon->aceita);
        $this->assertNull($regraAdemicon->limite_ano_fabricacao);
        $this->assertFalse($regraAdemicon->apenas_novos);
        $this->assertFalse($regraAdemicon->exige_garantia_extra);

        // número puro -> aceita com limite de ano de fabricação.
        $bradesco = Administradora::query()->where('nome', 'Bradesco')->first();
        $regraBradesco = $bradesco->regraVeiculo('carro_leve');
        $this->assertTrue($regraBradesco->aceita);
        $this->assertSame(10, $regraBradesco->limite_ano_fabricacao);

        // "NOVOS"/"NOVAS" -> aceita só bens novos.
        $regraPainelSolarBradesco = $bradesco->regraVeiculo('painel_solar');
        $this->assertTrue($regraPainelSolarBradesco->aceita);
        $this->assertTrue($regraPainelSolarBradesco->apenas_novos);

        // "X + GARANTIA(S)" -> aceita com limite de ano e garantia extra.
        $embracon = Administradora::query()->where('nome', 'Embracon')->first();
        $regraEmbracon = $embracon->regraVeiculo('implemento_rodoviarios');
        $this->assertTrue($regraEmbracon->aceita);
        $this->assertSame(5, $regraEmbracon->limite_ano_fabricacao);
        $this->assertTrue($regraEmbracon->exige_garantia_extra);

        // célula vazia no PDF -> nenhuma regra criada (ainda não informado).
        $this->assertNull($ademicon->regraVeiculo('quitacao_financiamento'));
    }

    public function test_sicoob_e_cnp_embracon_recebem_as_regras_das_administradoras_que_foram_fundidas(): void
    {
        $this->seed(AdministradoraVeiculoRegraSeeder::class);

        $sicoob = Administradora::query()->where('nome', 'Sicoob')->first();
        $this->assertNotNull($sicoob);
        $this->assertTrue($sicoob->aceitaVeiculo('quitacao_financiamento'));

        $cnpEmbracon = Administradora::query()->where('nome', 'CNP - Embracon')->first();
        $this->assertNotNull($cnpEmbracon);
        $this->assertTrue($cnpEmbracon->aceitaVeiculo('quitacao_financiamento'));
    }

    /**
     * "RECON" (esta tabela) e "RACON" (AdministradoraImovelRegraSeeder) são
     * a mesma administradora — "Recon" é só o nome antigo de "Racon"
     * (confirmado pelo cliente).
     */
    public function test_recon_e_fundido_em_racon(): void
    {
        $this->seed(AdministradoraVeiculoRegraSeeder::class);

        $this->assertNull(Administradora::query()->where('nome', 'RECON')->first());

        $racon = Administradora::query()->where('nome', 'Racon')->first();
        $this->assertNotNull($racon);
        $this->assertTrue($racon->aceitaVeiculo('carro_leve'));
    }
}
