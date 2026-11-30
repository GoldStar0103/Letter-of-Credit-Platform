<?php

namespace App\Http\Resources;

use App\Models\ReservaDocumento;
use App\Support\ResumoReservaFormatter;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ReservaResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $resumo = ResumoReservaFormatter::gerar($this->resource);

        return [
            'id' => $this->id,
            'reservavel_type' => class_basename($this->reservavel_type),
            'reservavel_id' => $this->reservavel_id,
            'corretor' => $this->corretor?->name,
            'comissao_pct' => $this->comissao_pct,
            'entrada_final' => $this->entrada_final,
            'status' => $this->status,
            'expira_em' => $this->expira_em?->toIso8601String(),
            // Ver brief: "Geração de Informações" + "Botão de reserva que
            // gera um link direto para o WhatsApp" — texto pronto pra
            // copiar e, no mesmo formato, um link wa.me sem destinatário
            // fixo (abre o seletor de contato do corretor).
            'resumo' => $resumo,
            'whatsapp_link' => 'https://wa.me/?text='.rawurlencode($resumo),
            // Ver brief: "link de formulário para receber os documentos
            // dos clientes" + "processo de pré-análise". Espera a relação
            // "documentos" já carregada (ver ReservaController).
            'documentos_upload_link' => $this->documentos_token
                ? route('reservas.documentos.show', $this->documentos_token)
                : null,
            'documentos_pendentes' => array_values(array_diff(ReservaDocumento::TIPOS, $this->documentos->pluck('tipo')->all())),
            'pre_analise_completa' => $this->preAnaliseCompleta(),
        ];
    }
}
