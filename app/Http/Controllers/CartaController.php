<?php

namespace App\Http\Controllers;

use App\Http\Resources\CartaResource;
use App\Models\Administradora;
use App\Models\AdministradoraImovelRegra;
use App\Models\AdministradoraVeiculoRegra;
use App\Models\Carta;
use App\Models\Categoria;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\View\View;

class CartaController extends Controller
{
    /**
     * Colunas pelas quais o corretor pode ordenar o catálogo (ver brief:
     * "menor parcela, menor saldo devedor ou menor entrada"). Mapeado
     * explicitamente pra nunca passar um nome de coluna vindo da query
     * string direto pro orderBy.
     */
    private const COLUNAS_ORDENACAO = [
        'credito' => 'credito',
        'entrada' => 'entrada',
        'saldo_devedor' => 'saldo_devedor',
        'parcela' => 'valor_parcela',
    ];

    /**
     * List cartas disponíveis para o catálogo do corretor, filtráveis por
     * categoria e administradora.
     *
     * imovel_subtipo filtra cartas de Imóveis pela regra da administradora
     * (ver AdministradoraImovelRegra::SUBTIPOS), e veiculo_subtipo filtra
     * cartas de Veículos pela regra equivalente (ver
     * AdministradoraVeiculoRegra::SUBTIPOS) — nenhum dos dois é um campo da
     * carta.
     *
     * ordenar_por aceita um dos valores de self::COLUNAS_ORDENACAO; sem
     * isso, mantém o comportamento padrão (mais recentes primeiro).
     *
     * Responde em JSON para quem pede (testes, futuros consumidores de
     * API) e em HTML — o catálogo público — para o navegador.
     */
    public function index(Request $request): AnonymousResourceCollection|View
    {
        $imovelSubtipo = $request->string('imovel_subtipo')->toString();
        $veiculoSubtipo = $request->string('veiculo_subtipo')->toString();
        $colunaOrdenacao = self::COLUNAS_ORDENACAO[$request->string('ordenar_por')->toString()] ?? null;

        $cartas = Carta::query()
            ->with(['categoria', 'administradora'])
            ->when($request->integer('categoria_id'), fn ($query, $categoriaId) => $query->where('categoria_id', $categoriaId))
            ->when($request->integer('administradora_id'), fn ($query, $administradoraId) => $query->where('administradora_id', $administradoraId))
            ->when(in_array($imovelSubtipo, AdministradoraImovelRegra::SUBTIPOS, true), function ($query) use ($imovelSubtipo) {
                $query->whereHas(
                    'administradora.imovelRegras',
                    fn ($q) => $q->where('subtipo', $imovelSubtipo)->where('aceita', true)
                );
            })
            ->when(in_array($veiculoSubtipo, AdministradoraVeiculoRegra::SUBTIPOS, true), function ($query) use ($veiculoSubtipo) {
                $query->whereHas(
                    'administradora.veiculoRegras',
                    fn ($q) => $q->where('subtipo', $veiculoSubtipo)->where('aceita', true)
                );
            })
            ->where('status', $request->string('status')->toString() ?: 'disponivel')
            ->when($colunaOrdenacao, fn ($query, $coluna) => $query->orderBy($coluna), fn ($query) => $query->latest())
            ->paginate($request->integer('per_page', 25));

        if ($request->wantsJson()) {
            return CartaResource::collection($cartas);
        }

        return view('cartas.index', [
            'cartas' => $cartas,
            'categorias' => Categoria::query()->orderBy('nome')->get(),
            'administradoras' => Administradora::query()->orderBy('nome')->get(),
            'imovelSubtipos' => AdministradoraImovelRegra::SUBTIPOS,
            'veiculoSubtipos' => AdministradoraVeiculoRegra::SUBTIPOS,
            'ordenarPor' => $request->string('ordenar_por')->toString(),
        ]);
    }
}
