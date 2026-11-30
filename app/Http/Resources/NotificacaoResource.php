<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class NotificacaoResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'mensagem' => $this->data['mensagem'] ?? null,
            'categoria' => $this->data['categoria'] ?? null,
            'quantidade' => $this->data['quantidade'] ?? null,
            'lida' => $this->read_at !== null,
            'criado_em' => $this->created_at->toIso8601String(),
        ];
    }
}
