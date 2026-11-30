<?php

namespace App\Http\Controllers;

use App\Http\Resources\AdministradoraResource;
use App\Models\Administradora;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\View\View;

class AdministradoraController extends Controller
{
    /**
     * Seção pública com o link das regras de cada administradora (ver
     * brief: "Regras das Administradoras: Seção com links para as regras
     * específicas de cada administradora").
     */
    public function index(Request $request): AnonymousResourceCollection|View
    {
        $administradoras = Administradora::query()->orderBy('nome')->get();

        if ($request->wantsJson()) {
            return AdministradoraResource::collection($administradoras);
        }

        return view('administradoras.index', ['administradoras' => $administradoras]);
    }
}
