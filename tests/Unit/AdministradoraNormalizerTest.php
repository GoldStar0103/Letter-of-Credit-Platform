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
            'Porto Bank é Porto Seguro (erro confirmado pelo cliente)' => ['PORTO BANK', 'Porto Seguro'],
            'HS Consórcio no singular (regras adm imóveis.pdf)' => ['HS CONSÓRCIO', 'HS Consórcios'],
        ];
    }

    #[DataProvider('variantesConhecidas')]
    public function test_variantes_conhecidas_sao_normalizadas_independente_de_caixa(string $bruto, string $canonicoEsperado): void
    {
        $this->assertSame($canonicoEsperado, AdministradoraNormalizer::canonicalName($bruto));
    }

    /**
     * CNP e Embracon seguem como administradoras separadas (confirmado pelo
     * cliente), então não devem cair no mesmo nome canônico de "CNP -
     * Embracon".
     */
    public function test_cnp_e_embracon_isolados_nao_se_misturam(): void
    {
        $this->assertSame('CNP', AdministradoraNormalizer::canonicalName('CNP'));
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
