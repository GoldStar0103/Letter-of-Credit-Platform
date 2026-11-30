<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CategoriaRequest;
use App\Models\Categoria;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Cadastro de categorias (Imóveis, Veículos, ...) direto pela tela — hoje só
 * dá pra criar/editar via tinker. Sem destroy: categorias com cartas
 * associadas não podem ser removidas por aqui.
 */
class CategoriaController extends Controller
{
    public function index(): View
    {
        return view('admin.categorias.index', [
            'categorias' => Categoria::query()->orderBy('nome')->get(),
        ]);
    }

    public function create(): View
    {
        return view('admin.categorias.create');
    }

    public function store(CategoriaRequest $request): RedirectResponse
    {
        $nome = $request->string('nome')->toString();

        Categoria::query()->create([
            'nome' => $nome,
            'slug' => Str::slug($nome),
        ]);

        return redirect()->route('admin.categorias.index')->with('status', 'Categoria criada com sucesso.');
    }

    public function edit(Categoria $categoria): View
    {
        return view('admin.categorias.edit', ['categoria' => $categoria]);
    }

    public function update(CategoriaRequest $request, Categoria $categoria): RedirectResponse
    {
        $nome = $request->string('nome')->toString();

        $categoria->update([
            'nome' => $nome,
            'slug' => Str::slug($nome),
        ]);

        return redirect()->route('admin.categorias.index')->with('status', 'Categoria atualizada.');
    }
}
