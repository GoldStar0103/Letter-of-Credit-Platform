<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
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

    public function expirada(): bool
    {
        return $this->status === 'ativa' && $this->expira_em->isPast();
    }
}
