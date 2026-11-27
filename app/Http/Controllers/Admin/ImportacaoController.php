<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\UploadCartasRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\Console\Output\BufferedOutput;

class ImportacaoController extends Controller
{
    public function create(): View
    {
        return view('admin.importacoes.create');
    }

    /**
     * Sobe a planilha semanal e roda a mesma lógica do comando
     * `cartas:import` (substitui o estoque disponível), direto pela tela —
     * o cliente confirmou que ela mesma, como admin, vai subir o arquivo
     * toda semana, sem envio pra equipe de desenvolvimento.
     */
    public function store(UploadCartasRequest $request): RedirectResponse
    {
        $caminhoRelativo = $request->file('arquivo')->storeAs('imports', 'cartas-semanal.xlsx');
        $caminhoAbsoluto = Storage::disk('local')->path($caminhoRelativo);

        $saida = new BufferedOutput;

        Artisan::call('cartas:import', [
            'caminho' => $caminhoAbsoluto,
            '--dry-run' => $request->boolean('dry_run'),
        ], $saida);

        return redirect()->route('admin.importacoes.create')->with('status', trim($saida->fetch()));
    }
}
