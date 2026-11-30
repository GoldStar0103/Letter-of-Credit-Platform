<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AdministradoraRequest;
use App\Models\Administradora;
use App\Models\AdministradoraImovelRegra;
use App\Models\AdministradoraVeiculoRegra;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Cadastro de administradoras e das regras de aceitação por subtipo (ver
 * AdministradoraImovelRegra/VeiculoRegra) direto pela tela — hoje só dá pra
 * ajustar via tinker. Sem destroy: administradoras com cartas associadas
 * não podem ser removidas por aqui.
 */
class AdministradoraController extends Controller
{
    public function index(): View
    {
        return view('admin.administradoras.index', [
            'administradoras' => Administradora::query()->orderBy('nome')->get(),
        ]);
    }

    public function create(): View
    {
        return view('admin.administradoras.create');
    }

    public function store(AdministradoraRequest $request): RedirectResponse
    {
        $nome = $request->string('nome')->toString();

        Administradora::query()->create([
            'nome' => $nome,
            'slug' => Str::slug($nome),
            'logo_path' => $request->string('logo_path')->toString() ?: null,
            'regras_url' => $request->string('regras_url')->toString() ?: null,
            'taxa_transferencia_pct' => $request->float('taxa_transferencia_pct'),
        ]);

        return redirect()->route('admin.administradoras.index')->with('status', 'Administradora criada com sucesso.');
    }

    public function edit(Administradora $administradora): View
    {
        return view('admin.administradoras.edit', [
            'administradora' => $administradora,
            'imovelRegras' => $administradora->imovelRegras->keyBy('subtipo'),
            'veiculoRegras' => $administradora->veiculoRegras->keyBy('subtipo'),
        ]);
    }

    public function update(AdministradoraRequest $request, Administradora $administradora): RedirectResponse
    {
        $nome = $request->string('nome')->toString();

        DB::transaction(function () use ($request, $administradora, $nome) {
            $administradora->update([
                'nome' => $nome,
                'slug' => Str::slug($nome),
                'logo_path' => $request->string('logo_path')->toString() ?: null,
                'regras_url' => $request->string('regras_url')->toString() ?: null,
                'taxa_transferencia_pct' => $request->float('taxa_transferencia_pct'),
            ]);

            $this->salvarRegrasImovel($request, $administradora);
            $this->salvarRegrasVeiculo($request, $administradora);
        });

        return redirect()->route('admin.administradoras.index')->with('status', 'Administradora atualizada.');
    }

    private function salvarRegrasImovel(Request $request, Administradora $administradora): void
    {
        foreach (AdministradoraImovelRegra::SUBTIPOS as $subtipo) {
            AdministradoraImovelRegra::query()->updateOrCreate(
                ['administradora_id' => $administradora->id, 'subtipo' => $subtipo],
                ['aceita' => $request->boolean("imovel.{$subtipo}")]
            );
        }
    }

    private function salvarRegrasVeiculo(Request $request, Administradora $administradora): void
    {
        foreach (AdministradoraVeiculoRegra::SUBTIPOS as $subtipo) {
            AdministradoraVeiculoRegra::query()->updateOrCreate(
                ['administradora_id' => $administradora->id, 'subtipo' => $subtipo],
                [
                    'aceita' => $request->boolean("veiculo.{$subtipo}.aceita"),
                    'limite_ano_fabricacao' => $request->filled("veiculo.{$subtipo}.limite_ano_fabricacao")
                        ? $request->integer("veiculo.{$subtipo}.limite_ano_fabricacao")
                        : null,
                    'apenas_novos' => $request->boolean("veiculo.{$subtipo}.apenas_novos"),
                    'exige_garantia_extra' => $request->boolean("veiculo.{$subtipo}.exige_garantia_extra"),
                ]
            );
        }
    }
}
