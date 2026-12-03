<?php

namespace Tests\Unit;

use App\Support\CategoriaMapper;
use Tests\TestCase;

class CategoriaMapperTest extends TestCase
{
    public function test_imovel_e_veiculo_mapeiam_para_os_nomes_mestre(): void
    {
        $this->assertSame('Imóveis', CategoriaMapper::categoriaNome('Imóvel'));
        $this->assertSame('Imóveis', CategoriaMapper::categoriaNome('Imóveis'));
        $this->assertSame('Veículos', CategoriaMapper::categoriaNome('Veículo'));
        $this->assertSame('Veículos', CategoriaMapper::categoriaNome('Veículos'));
    }

    /**
     * Visto no arquivo real do cliente (2026-12-03): "imovel" (minúsculo,
     * sem acento), "VEÍCULO" e "IMÓVEIS" em caixa alta, tudo a mesma coisa
     * que "Imóvel"/"Veículo".
     */
    public function test_variantes_de_caixa_e_acento_mapeiam_para_os_nomes_mestre(): void
    {
        $this->assertSame('Imóveis', CategoriaMapper::categoriaNome('imovel'));
        $this->assertSame('Imóveis', CategoriaMapper::categoriaNome('IMÓVEIS'));
        $this->assertSame('Veículos', CategoriaMapper::categoriaNome('VEÍCULO'));
        $this->assertSame('Veículos', CategoriaMapper::categoriaNome('veiculos'));
    }

    public function test_rotulo_nao_reconhecido_devolve_null(): void
    {
        $this->assertNull(CategoriaMapper::categoriaNome('Veículos Pesados'));
        $this->assertNull(CategoriaMapper::categoriaNome('Capital de Giro'));
    }

    /**
     * nomesValidos() é a lista de categorias que uma carta importada pode
     * de fato ter — usada pra não oferecer, nos filtros de busca, as
     * categorias "mestre" do seeder que nenhuma carta nunca recebe (ver
     * fluxo confirmado pelo cliente, 2026-12-01).
     */
    public function test_nomes_validos_e_so_imoveis_e_veiculos(): void
    {
        $this->assertSame(['Veículos', 'Imóveis'], CategoriaMapper::nomesValidos());
    }
}
