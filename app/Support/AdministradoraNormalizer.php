<?php

namespace App\Support;

/**
 * Normalizes the ADMINISTRADORA column from the client's spreadsheets.
 *
 * The real sample file (contempladas-hub-integracao.xlsx) mixes case and
 * abbreviations for the same brand (ITAU / Itaú / ITAÚ, HS / HS Consórcios,
 * CAIXA / Caixa / Caixa Consórcios, BBRASIL / Banco do Brasil, PORTO /
 * Porto Seguro). Those are merged below because they are unambiguously the
 * same administradora written differently.
 *
 * The client confirmed the groups below are genuinely different suppliers
 * (not the same brand written differently), so they are intentionally left
 * UNMERGED — each raw value becomes its own administradora:
 *   - PORTO (-> Porto Seguro) vs "PORTO AF" vs "PORTO VP"
 *   - MAGALU (-> Magalu) vs "MAGALU - F"
 * "PORTO BANK" was also confirmed (2026-11-27) to just be a mistake in the
 * client's file for "Porto Seguro", not a 4th supplier, so it's merged
 * below rather than left as its own administradora.
 * The client is updating the source spreadsheet with clearer names for
 * the groups above; until then the raw values keep arriving and importing
 * fine as distinct administradoras. Merging the junção feature only allows
 * cards from the SAME administradora, so a wrong merge here would silently
 * let incompatible cards be joined.
 *
 * Also confirmed by the client (2026-11-28):
 *   - "CNP" merged into Embracon; the current name is "CNP - Embracon".
 *   - "Sicoob" is the current name; "Unicoob" is the old one for the same
 *     administradora.
 *
 * Confirmed by the client (2026-11-30): "Racon" is the current name;
 * "Recon" is an old name for the same administradora. This resolves the
 * mismatch flagged in AdministradoraVeiculoRegraSeeder between its "RECON"
 * row and the "RACON" row in AdministradoraImovelRegraSeeder — both now
 * merge into "Racon".
 */
class AdministradoraNormalizer
{
    /** @var array<string, string> canonical nome => raw variants that mean the same thing */
    private const ALIASES = [
        'Itaú' => ['ITAU', 'Itaú', 'ITAÚ'],
        'Bradesco' => ['BRADESCO', 'Bradesco'],
        'Caixa Consórcios' => ['CAIXA', 'Caixa', 'Caixa Consórcios'],
        'HS Consórcios' => ['HS', 'HS Consórcios', 'HS Consórcio'],
        'Magalu' => ['MAGALU', 'Magalu'],
        'Santander' => ['SANTANDER', 'Santander'],
        'Serello' => ['SERELLO', 'Serello'],
        'Sicredi' => ['SICREDI', 'Sicredi'],
        'Zema' => ['ZEMA', 'Zema'],
        'Rodobens' => ['RODOBENS', 'Rodobens'],
        'Porto Seguro' => ['PORTO', 'Porto Seguro', 'PORTO BANK'],
        'Embracon' => ['EMBRACON', 'Embracon'],
        'Banco do Brasil' => ['BBRASIL', 'Banco do Brasil'],
        'CNP - Embracon' => ['CNP - Embracon', 'CNP-Embracon', 'CNP'],
        'Sicoob' => ['SICOOB', 'Sicoob', 'UNICOOB', 'Unicoob'],
        'Racon' => ['RACON', 'Racon', 'RECON', 'Recon'],
    ];

    /** @var array<string, string>|null lazily built reverse lookup: trimmed raw value => canonical nome */
    private static ?array $lookup = null;

    public static function canonicalName(string $raw): string
    {
        $raw = trim(preg_replace('/\s+/', ' ', $raw));

        return self::lookup()[mb_strtoupper($raw)] ?? $raw;
    }

    /**
     * Matching is case-insensitive: every raw variant in ALIASES is a
     * confirmed case/abbreviation of the same brand (see class docblock),
     * so a new casing of one of those exact strings (e.g. "BANCO DO
     * BRASIL" instead of "BBRASIL") should still merge instead of quietly
     * becoming a duplicate administradora.
     */
    private static function lookup(): array
    {
        if (self::$lookup !== null) {
            return self::$lookup;
        }

        self::$lookup = [];
        foreach (self::ALIASES as $canonical => $variants) {
            foreach ($variants as $variant) {
                self::$lookup[mb_strtoupper($variant)] = $canonical;
            }
        }

        return self::$lookup;
    }
}
