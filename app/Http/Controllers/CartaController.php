<?php

namespace App\Http\Controllers;

use App\Http\Resources\CartaResource;
use App\Models\AdministradoraImovelRegra;
use App\Models\AdministradoraVeiculoRegra;
use App\Models\Carta;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class CartaController extends Controller
{
    /**
     * List cartas disponíveis para o catálogo do corretor, filtráveis por
     * categoria e administradora.
     *
     * imovel_subtipo filtra cartas de Imóveis pela regra da administradora
     * (ver AdministradoraImovelRegra::SUBTIPOS), e veiculo_subtipo filtra
     * cartas de Veículos pela regra equivalente (ver
     * AdministradoraVeiculoRegra::SUBTIPOS) — nenhum dos dois é um campo da
     * carta.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $imovelSubtipo = $request->string('imovel_subtipo')->toString();
        $veiculoSubtipo = $request->string('veiculo_subtipo')->toString();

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
            ->latest()
            ->paginate($request->integer('per_page', 25));

        return CartaResource::collection($cartas);
    }
}
