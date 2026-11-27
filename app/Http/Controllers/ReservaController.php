<?php

namespace App\Http\Controllers;

use App\Exceptions\ItemIndisponivelException;
use App\Http\Requests\ReservarItemRequest;
use App\Http\Resources\ReservaResource;
use App\Models\Carta;
use App\Models\Juncao;
use App\Models\Reserva;
use App\Services\ReservaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ReservaController extends Controller
{
    public function __construct(private readonly ReservaService $reservaService) {}

    /**
     * Lista as reservas do corretor autenticado (ou de todos, para um admin).
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $reservas = Reserva::query()
            ->with(['reservavel', 'corretor'])
            ->when(! $request->user()->isAdmin(), fn ($query) => $query->where('corretor_id', $request->user()->id))
            ->latest()
            ->paginate($request->integer('per_page', 25));

        return ReservaResource::collection($reservas);
    }

    public function store(ReservarItemRequest $request): ReservaResource|JsonResponse
    {
        $item = $request->string('tipo')->toString() === 'carta'
            ? Carta::query()->findOrFail($request->integer('id'))
            : Juncao::query()->findOrFail($request->integer('id'));

        try {
            $reserva = $this->reservaService->reservar(
                $item,
                $request->user(),
                $request->float('comissao_pct'),
                $request->integer('minutos_expiracao') ?: null,
            );
        } catch (ItemIndisponivelException $e) {
            return response()->json(['message' => $e->getMessage()], 409);
        }

        return new ReservaResource($reserva->load(['reservavel', 'corretor']));
    }

    public function cancelar(Request $request, Reserva $reserva): ReservaResource
    {
        $this->autorizarAcesso($request, $reserva);

        $this->reservaService->cancelar($reserva);

        return new ReservaResource($reserva->refresh()->load(['reservavel', 'corretor']));
    }

    public function concluir(Request $request, Reserva $reserva): ReservaResource
    {
        $this->autorizarAcesso($request, $reserva);

        $this->reservaService->concluir($reserva);

        return new ReservaResource($reserva->refresh()->load(['reservavel', 'corretor']));
    }

    private function autorizarAcesso(Request $request, Reserva $reserva): void
    {
        abort_if(
            ! $request->user()->isAdmin() && $reserva->corretor_id !== $request->user()->id,
            403,
            'Esta reserva não pertence a este corretor.'
        );
    }
}
