<?php

namespace App\Http\Controllers;

use App\Http\Resources\CartaResource;
use App\Models\AdministradoraImovelRegra;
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
     * (ver AdministradoraImovelRegra::SUBTIPOS), não por um campo da carta.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $imovelSubtipo = $request->string('imovel_subtipo')->toString();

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
            ->where('status', $request->string('status')->toString() ?: 'disponivel')
            ->latest()
            ->paginate($request->integer('per_page', 25));

        return CartaResource::collection($cartas);
    }
}
