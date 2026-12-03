<?php

namespace App\Support;

/**
 * Maps the raw CATEGORIA label from the client's spreadsheet to one of the
 * master categories (see CategoriaSeeder), when the mapping is unambiguous.
 *
 * "Imóvel"/"Imóveis" maps straight to the single "Imóveis" category: the
 * client confirmed urbano vs rural isn't decided per carta, it's a rule of
 * the administradora (see Administradora::aceitaImovelRural()).
 */
class CategoriaMapper
{
    private const DIRETO = [
        'VEICULO' => 'Veículos',
        'VEICULOS' => 'Veículos',
        'IMOVEL' => 'Imóveis',
        'IMOVEIS' => 'Imóveis',
    ];

    public static function categoriaNome(string $raw): ?string
    {
        return self::DIRETO[self::normalizar($raw)] ?? null;
    }

    /**
     * Casa sem se importar com caixa ou acento: um arquivo real do cliente
     * trouxe "imovel", "VEÍCULO" e "IMÓVEIS" pra dizer a mesma coisa que
     * "Imóvel"/"Veículo" (confirmado em 2026-12-03) — sem normalizar isso,
     * a maior parte das linhas de um lote real cai em "precisa_revisao" por
     * um detalhe de digitação, não por categoria de fato desconhecida.
     */
    private static function normalizar(string $valor): string
    {
        $valor = trim(mb_strtoupper($valor));

        return strtr($valor, [
            'Á' => 'A', 'À' => 'A', 'Â' => 'A', 'Ã' => 'A',
            'É' => 'E', 'Ê' => 'E',
            'Í' => 'I',
            'Ó' => 'O', 'Õ' => 'O', 'Ô' => 'O',
            'Ú' => 'U',
            'Ç' => 'C',
        ]);
    }

    /**
     * Os únicos nomes que categoriaNome() pode devolver — ou seja, os
     * únicos dois valores que uma carta importada pode realmente ter como
     * categoria_id. As outras categorias "mestre" do CategoriaSeeder
     * (Veículos Pesados, Embarcações, Capital de Giro etc.) nunca são
     * atribuídas por aqui: no fluxo real, Urbano/Rural/Capital de
     * Giro/Quitação são subtipos da administradora (ver
     * AdministradoraImovelRegra/VeiculoRegra::SUBTIPOS), não categorias da
     * carta — ver o fluxo confirmado pelo cliente (2026-12-01).
     *
     * @return array<int, string>
     */
    public static function nomesValidos(): array
    {
        return array_values(array_unique(self::DIRETO));
    }
}
