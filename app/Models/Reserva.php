<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class Reserva extends Model
{
    use HasFactory;

    protected $fillable = [
        'reservavel_type',
        'reservavel_id',
        'corretor_id',
        'comissao_pct',
        'entrada_final',
        'status',
        'expira_em',
        'documentos_token',
    ];

    protected function casts(): array
    {
        return [
            'comissao_pct' => 'decimal:2',
            'entrada_final' => 'decimal:2',
            'expira_em' => 'datetime',
        ];
    }

    public function reservavel(): MorphTo
    {
        return $this->morphTo();
    }

    public function corretor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'corretor_id');
    }

    public function documentos(): HasMany
    {
        return $this->hasMany(ReservaDocumento::class);
    }

    public function expirada(): bool
    {
        return $this->status === 'ativa' && $this->expira_em->isPast();
    }

    /**
     * "Pré-análise" completa quando o cliente final já enviou os 3
     * documentos confirmados (ver ReservaDocumento::TIPOS). Derivado da
     * relação "documentos" em vez de guardado numa coluna própria, pra não
     * correr o risco de desincronizar com os documentos de fato recebidos.
     * Espera "documentos" já carregado — não dispara consulta própria.
     */
    public function preAnaliseCompleta(): bool
    {
        return $this->documentos->pluck('tipo')->unique()->count() === count(ReservaDocumento::TIPOS);
    }
}
