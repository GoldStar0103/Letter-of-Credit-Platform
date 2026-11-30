<?php

namespace App\Http\Controllers;

use App\Exceptions\CartasIncompativeisException;
use App\Http\Requests\JuncaoStoreRequest;
use App\Http\Resources\JuncaoResource;
use App\Models\Carta;
use App\Models\Juncao;
use App\Services\JuncaoService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\View\View;

class JuncaoController extends Controller
{
    /**
     * Colunas pelas quais o corretor pode ordenar as junções (mesmas três
     * do brief: "menor entrada, menor saldo devedor e menor parcela").
     */
    private const COLUNAS_ORDENACAO = [
        'credito' => 'credito',
        'entrada' => 'entrada',
        'saldo_devedor' => 'saldo_devedor',
        'parcela' => 'valor_parcela',
    ];

    public function __construct(private readonly JuncaoService $juncaoService) {}

    public function index(Request $request): AnonymousResourceCollection|View
    {
        $colunaOrdenacao = self::COLUNAS_ORDENACAO[$request->string('ordenar_por')->toString()] ?? null;

        $juncoes = Juncao::query()
            ->with(['categoria', 'administradora', 'cartas'])
            ->when($request->integer('categoria_id'), fn ($query, $categoriaId) => $query->where('categoria_id', $categoriaId))
            ->when($request->integer('administradora_id'), fn ($query, $administradoraId) => $query->where('administradora_id', $administradoraId))
            ->where('status', $request->string('status')->toString() ?: 'disponivel')
            ->when(
                $colunaOrdenacao,
                fn ($query, $coluna) => $query->withSum('cartas as ordenacao_total', $coluna)->orderBy('ordenacao_total'),
                fn ($query) => $query->latest()
            )
            ->paginate($request->integer('per_page', 25));

        if ($request->wantsJson()) {
            return JuncaoResource::collection($juncoes);
        }

        return view('juncoes.index', [
            'juncoes' => $juncoes,
            'cartasDisponiveis' => Carta::query()->with(['categoria', 'administradora'])->where('status', 'disponivel')->orderBy('categoria_id')->orderBy('administradora_id')->get(),
        ]);
    }

    public function store(JuncaoStoreRequest $request): JuncaoResource|JsonResponse|RedirectResponse
    {
        try {
            $juncao = $this->juncaoService->criar($request->input('carta_ids'), $request->user());
        } catch (CartasIncompativeisException $e) {
            if ($request->wantsJson()) {
                return response()->json(['message' => $e->getMessage()], 422);
            }

            return redirect()->route('juncoes.index')->with('erro', $e->getMessage());
        }

        if ($request->wantsJson()) {
            return new JuncaoResource($juncao->load(['categoria', 'administradora', 'cartas']));
        }

        return redirect()->route('juncoes.index')->with('status', 'Junção criada com sucesso.');
    }
}
