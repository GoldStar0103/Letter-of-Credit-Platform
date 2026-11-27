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
}
