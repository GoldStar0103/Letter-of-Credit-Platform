<?php

namespace App\Http\Controllers;

use App\Exceptions\ItemIndisponivelException;
use App\Http\Requests\ReservarItemRequest;
use App\Http\Resources\ReservaResource;
use App\Models\Carta;
use App\Models\Juncao;
use App\Models\Reserva;
use App\Services\ReservaService;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\View\View;

class ReservaController extends Controller
{
    public function __construct(private readonly ReservaService $reservaService) {}

    /**
     * Lista as reservas do corretor autenticado (ou de todos, para um admin).
     */
    public function index(Request $request): AnonymousResourceCollection|View
    {
        $reservas = Reserva::query()
            ->with(self::relacoesParaResumo())
            ->when(! $request->user()->isAdmin(), fn ($query) => $query->where('corretor_id', $request->user()->id))
            ->latest()
            ->paginate($request->integer('per_page', 25));

        if ($request->wantsJson()) {
            return ReservaResource::collection($reservas);
        }

        return view('reservas.index', ['reservas' => $reservas]);
    }

    public function store(ReservarItemRequest $request): ReservaResource|JsonResponse|RedirectResponse
    {
        $item = $request->string('tipo')->toString() === 'carta'
            ? Carta::query()->findOrFail($request->integer('id'))
            : Juncao::query()->findOrFail($request->integer('id'));

        try {
            $reserva = $this->reservaService->reservar($item, $request->user(), $request->float('comissao_pct'));
        } catch (ItemIndisponivelException $e) {
            if ($request->wantsJson()) {
                return response()->json(['message' => $e->getMessage()], 409);
            }

            return redirect()->back()->with('erro', $e->getMessage());
        }

        if ($request->wantsJson()) {
            return new ReservaResource($reserva->load(self::relacoesParaResumo()));
        }

        return redirect()->route('reservas.index')->with('status', 'Reserva criada com sucesso.');
    }

    public function cancelar(Request $request, Reserva $reserva): ReservaResource|RedirectResponse
    {
        $this->autorizarAcesso($request, $reserva);

        $this->reservaService->cancelar($reserva);

        if ($request->wantsJson()) {
            return new ReservaResource($reserva->refresh()->load(self::relacoesParaResumo()));
        }

        return redirect()->route('reservas.index')->with('status', 'Reserva cancelada.');
    }

    public function concluir(Request $request, Reserva $reserva): ReservaResource|RedirectResponse
    {
        $this->autorizarAcesso($request, $reserva);

        $this->reservaService->concluir($reserva);

        if ($request->wantsJson()) {
            return new ReservaResource($reserva->refresh()->load(self::relacoesParaResumo()));
        }

        return redirect()->route('reservas.index')->with('status', 'Reserva concluída.');
    }

    private function autorizarAcesso(Request $request, Reserva $reserva): void
    {
        abort_if(
            ! $request->user()->isAdmin() && $reserva->corretor_id !== $request->user()->id,
            403,
            'Esta reserva não pertence a este corretor.'
        );
    }

    /**
     * Carrega tudo que ReservaResource precisa sem N+1: corretor, os
     * documentos da pré-análise, e — pro resumo de copiar/WhatsApp —
     * categoria e administradora da carta, ou da junção (e, pra essa, suas
     * cartas).
     *
     * @return array<string, mixed>
     */
    private static function relacoesParaResumo(): array
    {
        return [
            'corretor',
            'documentos',
            'reservavel' => fn (MorphTo $morphTo) => $morphTo->morphWith([
                Carta::class => ['categoria', 'administradora'],
                Juncao::class => ['categoria', 'administradora', 'cartas'],
            ]),
        ];
    }
}
