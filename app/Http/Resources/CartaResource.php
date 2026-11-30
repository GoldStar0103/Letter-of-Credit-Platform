<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CartaResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'codigo' => $this->codigo,
            'categoria' => $this->categoria?->nome,
            'categoria_bruta' => $this->categoria_bruta,
            'subcategoria' => $this->subcategoria,
            'precisa_revisao' => $this->precisa_revisao,
            'administradora' => $this->administradora?->nome,
            'credito' => $this->credito,
            'entrada' => $this->entrada,
            'saldo_devedor' => $this->saldo_devedor,
            'prazo_meses' => $this->prazo_meses,
            'valor_parcela' => $this->valor_parcela,
            'status' => $this->status,
            'data_atualizacao' => $this->data_atualizacao?->toDateString(),
            // Selo de confiança pro corretor (ver proposta: "passa confiança
            // num mercado em que o cliente desconfia de golpe").
            'atualizada_hoje' => $this->atualizadaHoje(),
        ];
    }
}
