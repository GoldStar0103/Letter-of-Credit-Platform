<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Administradora extends Model
{
    use HasFactory;

    protected $fillable = [
        'nome',
        'slug',
        'logo_path',
        'regras_url',
        'taxa_transferencia_pct',
    ];

    protected function casts(): array
    {
        return [
            'taxa_transferencia_pct' => 'decimal:2',
        ];
    }

    public function cartas(): HasMany
    {
        return $this->hasMany(Carta::class);
    }

    public function imovelRegras(): HasMany
    {
        return $this->hasMany(AdministradoraImovelRegra::class);
    }

    public function veiculoRegras(): HasMany
    {
        return $this->hasMany(AdministradoraVeiculoRegra::class);
    }

    /**
     * Whether this administradora's "Imóveis" cartas can be used for the
     * given subtipo (ver AdministradoraImovelRegra::SUBTIPOS) — a rule of
     * the administradora, not of the carta. No row for the subtipo means
     * "not confirmed yet", so this returns false rather than guessing.
     */
    public function aceitaImovel(string $subtipo): bool
    {
        return (bool) $this->imovelRegras()->where('subtipo', $subtipo)->value('aceita');
    }

    /**
     * Whether this administradora's "Veículos" cartas podem ser alienadas
     * para o subtipo dado (ver AdministradoraVeiculoRegra::SUBTIPOS). Mesma
     * regra do aceitaImovel(): sem linha confirmada, retorna false.
     */
    public function aceitaVeiculo(string $subtipo): bool
    {
        return (bool) $this->veiculoRegras()->where('subtipo', $subtipo)->value('aceita');
    }

    /**
     * Detalhes completos da regra (limite de ano, só novos, garantia
     * extra) para exibir ao corretor — null quando não há regra confirmada
     * para esse subtipo.
     */
    public function regraVeiculo(string $subtipo): ?AdministradoraVeiculoRegra
    {
        return $this->veiculoRegras()->where('subtipo', $subtipo)->first();
    }
}
