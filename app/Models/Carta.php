<?php

namespace App\Models;

use App\Contracts\Reservavel;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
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

    /**
     * Restringe a cartas de Imóveis cuja administradora aceita o subtipo
     * dado (ver AdministradoraImovelRegra::SUBTIPOS) — não é um campo da
     * carta, é uma regra da administradora. $subtipo fora da lista não
     * filtra nada (comportamento igual a antes dessa virar scope).
     */
    #[Scope]
    protected function doImovelSubtipo(Builder $query, ?string $subtipo): Builder
    {
        if (! in_array($subtipo, AdministradoraImovelRegra::SUBTIPOS, true)) {
            return $query;
        }

        return $query->whereHas(
            'administradora.imovelRegras',
            fn ($q) => $q->where('subtipo', $subtipo)->where('aceita', true)
        );
    }

    /**
     * Restringe a cartas de Veículos cuja administradora aceita o subtipo
     * dado (ver AdministradoraVeiculoRegra::SUBTIPOS). $anoFabricacao é
     * opcional e só se aplica junto de um subtipo válido — compara contra
     * o limite_ano_fabricacao da regra (ver briefing: "subcategorias, ex:
     * ano de fabricação do carro"); sem limite configurado, a regra aceita
     * qualquer ano.
     */
    #[Scope]
    protected function doVeiculoSubtipo(Builder $query, ?string $subtipo, ?int $anoFabricacao = null): Builder
    {
        if (! in_array($subtipo, AdministradoraVeiculoRegra::SUBTIPOS, true)) {
            return $query;
        }

        return $query->whereHas('administradora.veiculoRegras', function ($q) use ($subtipo, $anoFabricacao) {
            $q->where('subtipo', $subtipo)->where('aceita', true);

            if ($anoFabricacao !== null) {
                $q->where(fn ($q2) => $q2->whereNull('limite_ano_fabricacao')->orWhere('limite_ano_fabricacao', '<=', $anoFabricacao));
            }
        });
    }
}
