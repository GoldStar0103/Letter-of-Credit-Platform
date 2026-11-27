<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ReservaResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'reservavel_type' => class_basename($this->reservavel_type),
            'reservavel_id' => $this->reservavel_id,
            'corretor' => $this->corretor?->name,
            'comissao_pct' => $this->comissao_pct,
            'entrada_final' => $this->entrada_final,
            'status' => $this->status,
            'expira_em' => $this->expira_em?->toIso8601String(),
        ];
    }
}
