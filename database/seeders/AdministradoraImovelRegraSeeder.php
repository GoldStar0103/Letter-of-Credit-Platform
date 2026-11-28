<?php

namespace Database\Seeders;

use App\Models\Administradora;
use App\Models\AdministradoraImovelRegra;
use App\Support\AdministradoraNormalizer;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Encodes "regras adm imóveis.pdf", sent by the client on 2026-11-27: for
 * each administradora's "Imóveis" cartas, which of the 7 usages
 * (AdministradoraImovelRegra::SUBTIPOS) it allows.
 *
 * Column order in the PDF: IMÓVEL URBANO | IMÓVEL RURAL | NA PLANTA |
 * QUITAÇÃO DE FINANCIAMENTO | TERRENOS URBANOS | QUITAÇÃO DE HOME EQUITY |
 * CAPITAL DE GIRO — matching SUBTIPOS order below.
 *
 * Administradoras below that don't exist yet (Servopa, Ademicon, Evoy)
 * aren't in any carta import so far; they're created here anyway so the
 * rule isn't lost when their cartas eventually show up.
 *
 * The 'UNICOOB' key below resolves through AdministradoraNormalizer to
 * "Sicoob" (confirmed 2026-11-28: Sicoob is the current name, Unicoob the
 * old one for the same administradora), so this rule also covers cartas
 * imported under either raw name.
 *
 * NOT covered by this PDF at all: ANCORA, MYCON, PORTO AF, PORTO VP,
 * VOLKSWAGEM EMBRACON.
 */
class AdministradoraImovelRegraSeeder extends Seeder
{
    use WithoutModelEvents;

    private const SUBTIPOS_NA_ORDEM_DO_PDF = [
        'urbano',
        'rural',
        'na_planta',
        'quitacao_financiamento',
        'terrenos_urbanos',
        'quitacao_home_equity',
        'capital_de_giro',
    ];

    /** @var array<string, array<int, bool>> administradora bruta => aceita por subtipo, na ordem acima */
    private const REGRAS = [
        'BANCO DO BRASIL' => [true, true, false, true, true, false, false],
        'BRADESCO' => [true, true, false, true, true, false, true],
        'ITAÚ' => [true, false, false, true, true, false, false],
        'SERVOPA' => [true, true, false, true, true, true, true],
        'CNP - EMBRACON' => [true, false, false, false, true, false, true],
        'SANTANDER' => [true, true, false, true, true, false, false],
        'CAIXA CONSÓRCIOS' => [true, true, true, true, true, false, false],
        'GAZIN' => [true, false, false, false, true, false, false],
        'HS CONSÓRCIO' => [true, true, false, true, true, true, true],
        'MAGALU' => [true, true, false, true, true, false, false],
        'PORTO BANK' => [true, true, true, true, true, false, true],
        'RACON' => [true, false, true, true, true, false, false],
        'REMAZA' => [true, false, false, true, true, true, true],
        'RODOBENS' => [true, true, true, true, true, true, true],
        'SERELLO' => [true, false, false, true, true, false, false],
        'SICREDI' => [true, true, false, true, true, false, false],
        'UNICOOB' => [true, true, false, true, true, false, false],
        'YAMAHA' => [true, false, false, true, true, true, false],
        'ZEMA' => [true, true, false, true, true, false, false],
        'EMBRACON' => [true, true, true, true, true, false, false],
        'ADEMICON' => [true, true, true, true, true, true, true],
        'EVOY' => [true, true, false, true, true, false, false],
    ];

    public function run(): void
    {
        foreach (self::REGRAS as $nomeBruto => $aceitaPorSubtipo) {
            $nomeCanonico = AdministradoraNormalizer::canonicalName($nomeBruto);

            $administradora = Administradora::query()->firstOrCreate(
                ['nome' => $nomeCanonico],
                ['slug' => Str::slug($nomeCanonico)]
            );

            foreach (self::SUBTIPOS_NA_ORDEM_DO_PDF as $indice => $subtipo) {
                AdministradoraImovelRegra::query()->updateOrCreate(
                    ['administradora_id' => $administradora->id, 'subtipo' => $subtipo],
                    ['aceita' => $aceitaPorSubtipo[$indice]]
                );
            }
        }
    }
}
