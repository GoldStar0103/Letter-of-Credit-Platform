<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AdministradoraImovelRegra extends Model
{
    /**
     * The 7 usages confirmed by the client's "regras adm imóveis.pdf".
     * A value here is the only thing accepted by the imovel_subtipo filter
     * (see CartaController) — anything else is rejected rather than
     * silently ignored or guessed.
     */
    public const SUBTIPOS = [
        'urbano',
        'rural',
        'na_planta',
        'terrenos_urbanos',
        'quitacao_financiamento',
        'quitacao_home_equity',
        'capital_de_giro',
    ];

    protected $fillable = ['administradora_id', 'subtipo', 'aceita'];

    protected function casts(): array
    {
        return [
            'aceita' => 'boolean',
        ];
    }

    public function administradora(): BelongsTo
    {
        return $this->belongsTo(Administradora::class);
    }
}
