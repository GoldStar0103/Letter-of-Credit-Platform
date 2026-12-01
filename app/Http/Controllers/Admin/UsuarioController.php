<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UsuarioRequest;
use App\Models\Categoria;
use App\Models\User;
use App\Support\CategoriaMapper;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * Criação/edição de contas de corretor direto pela tela — hoje só dá pra
 * criar via tinker. Sem destroy: reservas de um corretor são
 * cascadeOnDelete, então remover conta por aqui é arriscado demais pra uma
 * ação de um clique.
 */
class UsuarioController extends Controller
{
    public function index(): View
    {
        return view('admin.usuarios.index', [
            'usuarios' => User::query()->orderBy('name')->get(),
        ]);
    }

    public function create(): View
    {
        return view('admin.usuarios.create', [
            // Só as categorias que uma carta pode de fato ter (ver
            // CategoriaMapper::nomesValidos) — escolher outra deixaria o
            // corretor com uma categoria de interesse que nunca dispara
            // notificação, porque nenhuma carta é importada com ela.
            'categorias' => Categoria::query()->whereIn('nome', CategoriaMapper::nomesValidos())->orderBy('nome')->get(),
        ]);
    }

    public function store(UsuarioRequest $request): RedirectResponse
    {
        User::query()->create([
            'name' => $request->string('name')->toString(),
            'email' => $request->string('email')->toString(),
            'password' => $request->string('password')->toString(),
            'role' => $request->string('role')->toString(),
            'comissao_padrao' => $request->filled('comissao_padrao') ? $request->float('comissao_padrao') : null,
            'categoria_interesse_id' => $request->integer('categoria_interesse_id') ?: null,
        ]);

        return redirect()->route('admin.usuarios.index')->with('status', 'Corretor criado com sucesso.');
    }

    public function edit(User $usuario): View
    {
        return view('admin.usuarios.edit', [
            'usuario' => $usuario,
            'categorias' => Categoria::query()->whereIn('nome', CategoriaMapper::nomesValidos())->orderBy('nome')->get(),
        ]);
    }

    public function update(UsuarioRequest $request, User $usuario): RedirectResponse
    {
        $dados = [
            'name' => $request->string('name')->toString(),
            'email' => $request->string('email')->toString(),
            'role' => $request->string('role')->toString(),
            'comissao_padrao' => $request->filled('comissao_padrao') ? $request->float('comissao_padrao') : null,
            'categoria_interesse_id' => $request->integer('categoria_interesse_id') ?: null,
        ];

        if ($request->filled('password')) {
            $dados['password'] = $request->string('password')->toString();
        }

        $usuario->update($dados);

        return redirect()->route('admin.usuarios.index')->with('status', 'Corretor atualizado.');
    }
}
