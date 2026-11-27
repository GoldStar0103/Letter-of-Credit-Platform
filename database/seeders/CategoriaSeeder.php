<?php

namespace Database\Seeders;

use App\Models\Categoria;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class CategoriaSeeder extends Seeder
{
    /**
     * The master categories agreed with the client in the project brief.
     *
     * "Imóveis" is a single category: the client confirmed urbano vs rural
     * is NOT a property of the carta, it's a rule of the administradora
     * (e.g. Porto allows rural, CNP doesn't) — see
     * Administradora::aceitaImovelRural()/aceitaImovelUrbano().
     */
    private const NOMES = [
        'Veículos',
        'Imóveis',
        'Veículos Pesados',
        'Embarcações',
        'Aeronaves',
        'Máquinas Rurais',
        'Máquinas com Garantias Extras',
        'Capital de Giro',
        'Quitação de Financiamento',
    ];

    public function run(): void
    {
        foreach (self::NOMES as $nome) {
            Categoria::query()->firstOrCreate(
                ['nome' => $nome],
                ['slug' => Str::slug($nome)]
            );
        }
    }
}
