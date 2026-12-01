<?php

namespace App\Http\Controllers;

use App\Models\Administradora;
use App\Models\AdministradoraImovelRegra;
use App\Models\AdministradoraVeiculoRegra;
use App\Models\Categoria;
use App\Services\PropostaJuncaoService;
use App\Support\CategoriaMapper;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __construct(private readonly PropostaJuncaoService $propostaJuncaoService) {}

    /**
     * Página inicial: busca por crédito desejado que devolve até 3
     * propostas de junção (menor parcela, menor entrada, menor saldo
     * devedor) — ver brief do cliente (2026-11-30): "ele quer 3 opções e
     * só". Visível sem login; reservar uma proposta continua exigindo
     * login (reaproveita JuncaoController::store).
     */
    public function index(Request $request): View
    {
        $creditoDesejado = $request->float('credito_desejado');

        $propostas = null;

        if ($creditoDesejado > 0) {
            $propostas = $this->propostaJuncaoService->gerar([
                'categoria_id' => $request->integer('categoria_id') ?: null,
                'administradora_id' => $request->integer('administradora_id') ?: null,
                'imovel_subtipo' => $request->string('imovel_subtipo')->toString() ?: null,
                'veiculo_subtipo' => $request->string('veiculo_subtipo')->toString() ?: null,
                'ano_fabricacao' => $request->integer('ano_fabricacao') ?: null,
                'credito_desejado' => $creditoDesejado,
                'entrada_maxima' => $request->float('entrada_maxima') ?: null,
                'parcela_maxima' => $request->float('parcela_maxima') ?: null,
            ]);
        }

        return view('home.index', [
            'propostas' => $propostas,
            // Só Imóveis e Veículos — ver o mesmo comentário em
            // CartaController::index.
            'categorias' => Categoria::query()->whereIn('nome', CategoriaMapper::nomesValidos())->orderBy('nome')->get(),
            'administradoras' => Administradora::query()->orderBy('nome')->get(),
            'imovelSubtipos' => AdministradoraImovelRegra::SUBTIPOS,
            'veiculoSubtipos' => AdministradoraVeiculoRegra::SUBTIPOS,
        ]);
    }
}
