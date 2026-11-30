<?php

namespace App\Http\Controllers;

use App\Http\Requests\ReservarItemRequest;
use App\Models\Carta;
use App\Models\Juncao;
use App\Services\ReservaService;
use Barryvdh\DomPDF\Facade\Pdf;
use Symfony\Component\HttpFoundation\Response;

/**
 * Gera a "ficha" em PDF de uma carta ou junção disponível, com a marca do
 * corretor logado — ver brief: "Ferramenta para gerar e copiar informações
 * finais... para fácil compartilhamento". É a versão em PDF do resumo que já
 * existe pro WhatsApp (ver ResumoReservaFormatter), pensada pra enviar ou
 * imprimir. Reaproveita ReservarItemRequest: mesmas regras de tipo/id/
 * comissão da reserva, só que aqui é só leitura — não cria nada.
 */
class FichaController extends Controller
{
    public function __construct(private readonly ReservaService $reservaService) {}

    public function mostrar(ReservarItemRequest $request): Response
    {
        $item = $request->string('tipo')->toString() === 'carta'
            ? Carta::query()->with(['categoria', 'administradora'])->findOrFail($request->integer('id'))
            : Juncao::query()->with(['categoria', 'administradora', 'cartas'])->findOrFail($request->integer('id'));

        $comissaoPct = $request->float('comissao_pct');

        $pdf = Pdf::loadView('fichas.ficha', [
            'item' => $item,
            'corretor' => $request->user(),
            'comissaoPct' => $comissaoPct,
            'entradaFinal' => $this->reservaService->calcularEntradaFinal($item, $comissaoPct),
        ]);

        $codigo = $item instanceof Carta ? $item->codigo : "juncao-{$item->id}";

        return $pdf->stream("ficha-{$codigo}.pdf");
    }
}
