<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReservaDocumento extends Model
{
    use HasFactory;

    /**
     * Confirmado pelo cliente: RG, comprovante de renda e comprovante de
     * residência — nenhum outro tipo é aceito.
     */
    public const TIPOS = ['rg', 'comprovante_renda', 'comprovante_residencia'];

    /**
     * Rótulo legível de cada tipo, pra exibir no formulário de upload e no
     * painel do corretor.
     *
     * @var array<string, string>
     */
    public const ROTULOS = [
        'rg' => 'RG',
        'comprovante_renda' => 'Comprovante de renda',
        'comprovante_residencia' => 'Comprovante de residência',
    ];

    protected $fillable = ['reserva_id', 'tipo', 'path', 'nome_original'];

    public function reserva(): BelongsTo
    {
        return $this->belongsTo(Reserva::class);
    }
}
