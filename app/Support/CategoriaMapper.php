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
        'Veículo' => 'Veículos',
        'Veículos' => 'Veículos',
        'Imóvel' => 'Imóveis',
        'Imóveis' => 'Imóveis',
    ];

    public static function categoriaNome(string $raw): ?string
    {
        $raw = trim($raw);

        return self::DIRETO[$raw] ?? null;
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
