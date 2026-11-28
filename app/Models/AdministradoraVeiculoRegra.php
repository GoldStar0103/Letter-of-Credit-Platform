<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AdministradoraVeiculoRegra extends Model
{
    /**
     * Confirmado pelo cliente (REGRAS ADM CONTEMPLADAS - VEICULOS.pdf,
     * 2026-11-28): são os bens que podem ser alienados usando a carta de
     * Veículos daquela administradora, não categorias próprias.
     */
    public const SUBTIPOS = [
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

    protected $fillable = [
        'administradora_id',
        'subtipo',
        'aceita',
        'limite_ano_fabricacao',
        'apenas_novos',
        'exige_garantia_extra',
    ];

    protected function casts(): array
    {
        return [
            'aceita' => 'boolean',
            'apenas_novos' => 'boolean',
            'exige_garantia_extra' => 'boolean',
        ];
    }

    public function administradora(): BelongsTo
    {
        return $this->belongsTo(Administradora::class);
    }
}
