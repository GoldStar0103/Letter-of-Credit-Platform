<?php

namespace App\Models;

use App\Contracts\Reservavel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class Juncao extends Model implements Reservavel
{
    use HasFactory;

    protected $table = 'juncoes';

    protected $fillable = ['categoria_id', 'administradora_id', 'created_by', 'status'];

    public function categoria(): BelongsTo
    {
        return $this->belongsTo(Categoria::class);
    }

    public function administradora(): BelongsTo
    {
        return $this->belongsTo(Administradora::class);
    }

    public function criadoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function cartas(): BelongsToMany
    {
        return $this->belongsToMany(Carta::class, 'juncao_carta');
    }

    public function reservas(): MorphMany
    {
        return $this->morphMany(Reserva::class, 'reservavel');
    }

    public function totalCredito(): float
    {
        return (float) $this->cartas()->sum('cartas.credito');
    }

    public function totalEntrada(): float
    {
        return (float) $this->cartas()->sum('cartas.entrada');
    }

    public function totalSaldoDevedor(): float
    {
        return (float) $this->cartas()->sum('cartas.saldo_devedor');
    }

    public function totalParcela(): float
    {
        return (float) $this->cartas()->sum('cartas.valor_parcela');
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
