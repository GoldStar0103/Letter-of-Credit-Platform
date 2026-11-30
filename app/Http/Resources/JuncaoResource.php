<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class JuncaoResource extends JsonResource
{
    /**
     * Totais somados a partir da relação "cartas" já carregada pelo
     * controller — nunca dispara consulta própria, pra não virar N+1 numa
     * listagem paginada de junções.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'categoria' => $this->categoria?->nome,
            'administradora' => $this->administradora?->nome,
            'status' => $this->status,
            'total_credito' => (float) $this->cartas->sum('credito'),
            'total_entrada' => (float) $this->cartas->sum('entrada'),
            'total_saldo_devedor' => (float) $this->cartas->sum('saldo_devedor'),
            'total_parcela' => (float) $this->cartas->sum('valor_parcela'),
            'cartas' => $this->cartas->pluck('codigo'),
        ];
    }
}
