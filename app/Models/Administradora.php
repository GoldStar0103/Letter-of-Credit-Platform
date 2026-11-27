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
}
