<?php

namespace App\Models;

use App\Contracts\Reservavel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class Carta extends Model implements Reservavel
{
    use HasFactory;

    protected $fillable = [
        'codigo',
        'categoria_id',
        'categoria_bruta',
        'subcategoria',
        'precisa_revisao',
        'administradora_id',
        'credito',
        'entrada',
        'saldo_devedor',
        'prazo_meses',
        'valor_parcela',
        'status',
        'data_atualizacao',
        'origem_importacao',
        'import_batch_id',
    ];

    protected function casts(): array
    {
        return [
            'precisa_revisao' => 'boolean',
            'credito' => 'decimal:2',
            'entrada' => 'decimal:2',
            'saldo_devedor' => 'decimal:2',
            'valor_parcela' => 'decimal:2',
            'data_atualizacao' => 'date',
        ];
    }

    public function categoria(): BelongsTo
    {
        return $this->belongsTo(Categoria::class);
    }

    public function administradora(): BelongsTo
    {
        return $this->belongsTo(Administradora::class);
    }

    public function juncoes(): BelongsToMany
    {
        return $this->belongsToMany(Juncao::class, 'juncao_carta');
    }

    public function historico(): HasMany
    {
        return $this->hasMany(ValorHistory::class);
    }

    public function reservas(): MorphMany
    {
        return $this->morphMany(Reserva::class, 'reservavel');
    }

    public function atualizadaHoje(): bool
    {
        return $this->data_atualizacao?->isToday() ?? false;
    }

    public function totalCredito(): float
    {
        return (float) $this->credito;
    }

    public function totalEntrada(): float
    {
        return (float) $this->entrada;
    }

    public function estaDisponivel(): bool
    {
        return $this->status === 'disponivel';
    }

    public function marcarStatus(string $status): void
    {
        $this->update(['status' => $status]);
    }
}
