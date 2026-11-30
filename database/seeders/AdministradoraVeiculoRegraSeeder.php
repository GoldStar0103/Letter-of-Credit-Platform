<?php

namespace Database\Seeders;

use App\Models\Administradora;
use App\Models\AdministradoraVeiculoRegra;
use App\Support\AdministradoraNormalizer;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Encodes "REGRAS ADM CONTEMPLADAS - VEICULOS.pdf", sent by the client on
 * 2026-11-28, plus her follow-up answers about what the cells mean:
 *   1. A number is the oldest fabrication year the administradora accepts
 *      (ex: "5" = aceita veículos com até 5 anos de fabricação).
 *   2. "NOVOS"/"NOVAS" = só aceita bens novos (zero km), não usados.
 *   3. "+ GARANTIA"/"+ GARANTIAS" = aceita, mas exige alienar com garantia
 *      extra.
 *   4. These columns are NOT separate categorias — they're what that
 *      administradora lets you alienate using a "Veículos" carta (she
 *      confirmed this explicitly for Painel Solar; the rest of the table
 *      follows the identical ACEITA/NÃO/NOVOS/+GARANTIA pattern, so the
 *      same mechanism applies to all of them).
 * An empty cell in the PDF means "not informed", not "não aceita" — no
 * rule row is created for it, same convention as
 * AdministradoraImovelRegraSeeder.
 *
 * "RECON" here is the old name for "RACON" (confirmed by the client
 * 2026-11-30, see AdministradoraNormalizer), so this row merges into the
 * same administradora as the "RACON" row in AdministradoraImovelRegraSeeder.
 */
class AdministradoraVeiculoRegraSeeder extends Seeder
{
    use WithoutModelEvents;

    private const SUBTIPOS_NA_ORDEM_DO_PDF = [
        'carro_leve',
        'veiculos_leilao',
        'quitacao_financiamento',
        'pesados',
        'aeronaves',
        'maquinas_agricolas',
        'painel_solar',
        'embarcacoes',
        'implemento_rodoviarios',
        'linha_amarela',
    ];

    /** @var array<string, array<int, string>> administradora bruta => valor bruto por subtipo, na ordem acima ('' = não informado no PDF) */
    private const TABELA = [
        'ADEMICON' => ['5', 'ACEITA', '', 'ACEITA', 'ACEITA', 'ACEITA', 'NOVOS', 'ACEITA', '', 'ACEITA'],
        'BANCO DO BRASIL' => ['12', 'NÃO', 'ACEITA', '12', '8', 'ACEITA', 'NOVOS', '10', '', 'ACEITA'],
        'BRADESCO' => ['10', 'NÃO', 'ACEITA', '10', '8', '5', 'NOVOS', '8', 'NOVOS', '5'],
        'CAIXA CONSÓRCIOS' => ['8', 'NÃO', 'ACEITA', '10', '8', '10', 'NOVOS', '8', '10 + garantia', '10 + garantia'],
        'CNP - EMBRACON' => ['5', 'NÃO', 'ACEITA', '5', '8', 'NÃO', 'NOVOS', '8', 'NOVOS', 'NOVOS'],
        'EMBRACON' => ['5', 'NÃO', 'ACEITA', '7', 'NÃO', '5', 'NÃO', 'NÃO', '5 + GARANTIAS', '5 + GARANTIAS'],
        'EVOY' => ['5', 'NÃO', 'ACEITA', '5', 'NÃO', '5', 'NOVOS', '5', '5', '5'],
        'GAZIN' => ['12', 'NÃO', 'ACEITA', '15', 'NÃO', 'NÃO', 'NOVOS', 'NOVOS', '8', '8'],
        'HS CONSÓRCIO' => ['10', 'NÃO', 'ACEITA', '15', 'NÃO', '10', 'NOVOS', '8', '10', '10'],
        'ITAÚ' => ['8', 'NÃO', 'ACEITA', '8', 'NÃO', 'NÃO', 'NÃO', 'NÃO', 'NÃO', 'NÃO'],
        'MAGALU' => ['10', 'NÃO', 'NÃO', '20', '10', '7', 'NOVOS', 'NÃO', '7', '5'],
        'PORTO BANK' => ['8', 'NÃO', 'ACEITA', '8', 'NÃO', '6 + GARANTIAS', 'NÃO', 'NÃO', '6 + GARANTIAS', '6 + GARANTIAS'],
        'RECON' => ['10', 'NÃO', 'NÃO', '10', 'NÃO', 'NÃO', 'NÃO', 'NÃO', 'NÃO', 'NÃO'],
        'REMAZA' => ['7', 'NÃO', 'ACEITA', 'NÃO', 'NÃO', 'NÃO', 'NÃO', 'NÃO', 'NÃO', 'NÃO'],
        'RODOBENS' => ['7', 'NÃO', 'ACEITA', '7', 'NÃO', '7', 'NÃO', '10', '7', '7'],
        'SANTANDER' => ['9', 'NÃO', 'ACEITA', '7', 'NÃO', '7', 'NÃO', 'NÃO', '7 + GARANTIAS', '7 + GARANTIAS'],
        'SERELLO' => ['10', 'NÃO', 'ACEITA', '10', 'NÃO', '10', 'NÃO', 'NÃO', '10', '10'],
        'SERVOPA' => ['10', 'NÃO', 'ACEITA', '10', 'NÃO', 'NOVAS', 'NÃO', 'NOVAS', 'NOVAS', 'NOVAS'],
        'SICREDI' => ['10', 'NÃO', 'ACEITA', '10', 'NÃO', '5', 'NOVOS', '5', '5', '5'],
        'UNICOOB' => ['10', 'ACEITA', 'ACEITA', '10', 'NÃO', '10', 'NOVOS', '10', '10', '10'],
        'YAMAHA' => ['10', 'NÃO', 'ACEITA', '10', 'NÃO', 'ACEITA', 'NÃO', 'NÃO', 'NÃO', 'NÃO'],
        'ZEMA' => ['10', 'NÃO', 'ACEITA', 'ACEITA', 'NÃO', '10', 'NOVOS', 'NOVOS', '10 + GARANTIAS', '10 + GARANTIAS'],
        'ANCORA' => ['10', 'ACEITA', 'ACEITA', '10', 'NÃO', '5', 'NOVOS', '5', '5', '5'],
    ];

    public function run(): void
    {
        foreach (self::TABELA as $nomeBruto => $valoresPorSubtipo) {
            $nomeCanonico = AdministradoraNormalizer::canonicalName($nomeBruto);

            $administradora = Administradora::query()->firstOrCreate(
                ['nome' => $nomeCanonico],
                ['slug' => Str::slug($nomeCanonico)]
            );

            foreach (self::SUBTIPOS_NA_ORDEM_DO_PDF as $indice => $subtipo) {
                $valorBruto = $valoresPorSubtipo[$indice];

                if ($valorBruto === '') {
                    continue;
                }

                AdministradoraVeiculoRegra::query()->updateOrCreate(
                    ['administradora_id' => $administradora->id, 'subtipo' => $subtipo],
                    self::parseValor($valorBruto)
                );
            }
        }
    }

    /**
     * @return array{aceita: bool, limite_ano_fabricacao: ?int, apenas_novos: bool, exige_garantia_extra: bool}
     */
    private static function parseValor(string $valorBruto): array
    {
        $valor = trim($valorBruto);
        $valorMaiusculo = mb_strtoupper($valor);

        if ($valorMaiusculo === 'NÃO') {
            return ['aceita' => false, 'limite_ano_fabricacao' => null, 'apenas_novos' => false, 'exige_garantia_extra' => false];
        }

        if ($valorMaiusculo === 'ACEITA') {
            return ['aceita' => true, 'limite_ano_fabricacao' => null, 'apenas_novos' => false, 'exige_garantia_extra' => false];
        }

        if (in_array($valorMaiusculo, ['NOVOS', 'NOVAS'], true)) {
            return ['aceita' => true, 'limite_ano_fabricacao' => null, 'apenas_novos' => true, 'exige_garantia_extra' => false];
        }

        if (preg_match('/^(\d+)\s*\+\s*GARANTIAS?$/u', $valorMaiusculo, $match) === 1) {
            return ['aceita' => true, 'limite_ano_fabricacao' => (int) $match[1], 'apenas_novos' => false, 'exige_garantia_extra' => true];
        }

        if (ctype_digit($valor)) {
            return ['aceita' => true, 'limite_ano_fabricacao' => (int) $valor, 'apenas_novos' => false, 'exige_garantia_extra' => false];
        }

        throw new RuntimeException("Valor não reconhecido na tabela de regras de veículos: \"{$valorBruto}\"");
    }
}
