<?php

namespace Tests\Unit;

use App\Support\AdministradoraNormalizer;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AdministradoraNormalizerTest extends TestCase
{
    /**
     * @return array<string, array{string, string}>
     */
    public static function variantesConhecidas(): array
    {
        return [
            'Itaú minúsculo acentuado' => ['ITAÚ', 'Itaú'],
            'Banco do Brasil abreviado' => ['BBRASIL', 'Banco do Brasil'],
            'Banco do Brasil por extenso em caixa alta' => ['BANCO DO BRASIL', 'Banco do Brasil'],
            'Caixa abreviado' => ['CAIXA', 'Caixa Consórcios'],
            'Caixa Consórcios por extenso em caixa alta' => ['CAIXA CONSÓRCIOS', 'Caixa Consórcios'],
            'CNP-Embracon sem espaço' => ['CNP-Embracon', 'CNP - Embracon'],
            'CNP sozinho é CNP - Embracon (fusão confirmada pelo cliente)' => ['CNP', 'CNP - Embracon'],
            'Porto Bank é Porto Seguro (erro confirmado pelo cliente)' => ['PORTO BANK', 'Porto Seguro'],
            'HS Consórcio no singular (regras adm imóveis.pdf)' => ['HS CONSÓRCIO', 'HS Consórcios'],
            'Sicoob em caixa alta' => ['SICOOB', 'Sicoob'],
            'Unicoob é o nome antigo da Sicoob (confirmado pelo cliente)' => ['UNICOOB', 'Sicoob'],
            'Racon em caixa alta' => ['RACON', 'Racon'],
            'Recon é o nome antigo da Racon (confirmado pelo cliente)' => ['RECON', 'Racon'],
        ];
    }

    #[DataProvider('variantesConhecidas')]
    public function test_variantes_conhecidas_sao_normalizadas_independente_de_caixa(string $bruto, string $canonicoEsperado): void
    {
        $this->assertSame($canonicoEsperado, AdministradoraNormalizer::canonicalName($bruto));
    }

    /**
     * Embracon segue como administradora separada de "CNP - Embracon"
     * (confirmado pelo cliente): a fusão deu um nome novo à CNP, mas não fez
     * da Embracon "sozinha" a mesma coisa.
     */
    public function test_embracon_isolada_nao_se_mistura_com_cnp_embracon(): void
    {
        $this->assertSame('Embracon', AdministradoraNormalizer::canonicalName('EMBRACON'));
    }

    /**
     * Um nome que não está em nenhum alias conhecido não deve ser
     * silenciosamente fundido com nada.
     */
    public function test_nome_desconhecido_nao_e_fundido_com_nada(): void
    {
        $this->assertSame('PORTO XYZ', AdministradoraNormalizer::canonicalName('PORTO XYZ'));
    }
}
