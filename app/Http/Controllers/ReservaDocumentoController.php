<?php

namespace App\Http\Controllers;

use App\Http\Requests\ReservaDocumentoStoreRequest;
use App\Models\Reserva;
use App\Models\ReservaDocumento;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * show()/store() são públicos (sem login), por trás do link de
 * documentos_token de uma Reserva — ver brief: "link de formulário para
 * receber os documentos dos clientes" (RG, comprovante de renda,
 * comprovante de residência). O corretor manda esse link pro cliente
 * final, que não tem conta no sistema. download() já exige login: é o
 * corretor (ou admin) revendo o que o cliente enviou.
 */
class ReservaDocumentoController extends Controller
{
    public function show(Request $request, string $token): JsonResponse|View
    {
        $reserva = $this->localizarReserva($token);

        $enviados = $reserva->documentos->pluck('tipo')->all();
        $pendentes = array_values(array_diff(ReservaDocumento::TIPOS, $enviados));

        if ($request->wantsJson()) {
            return response()->json([
                'reserva_id' => $reserva->id,
                'status' => $reserva->status,
                'documentos_enviados' => $enviados,
                'documentos_pendentes' => $pendentes,
            ]);
        }

        return view('reservas.documentos.show', [
            'token' => $token,
            'reserva' => $reserva,
            'enviados' => $enviados,
            'pendentes' => $pendentes,
        ]);
    }

    public function store(ReservaDocumentoStoreRequest $request, string $token): JsonResponse|RedirectResponse
    {
        $reserva = $this->localizarReserva($token);

        abort_if($reserva->status !== 'ativa', 410, 'Esta reserva não está mais ativa; não é possível enviar documentos.');

        $arquivo = $request->file('arquivo');
        $path = $arquivo->store("reservas/{$reserva->id}/documentos", 'local');

        ReservaDocumento::query()->updateOrCreate(
            ['reserva_id' => $reserva->id, 'tipo' => $request->string('tipo')->toString()],
            ['path' => $path, 'nome_original' => $arquivo->getClientOriginalName()]
        );

        if ($request->wantsJson()) {
            return response()->json(['message' => 'Documento recebido.'], 201);
        }

        return redirect()->route('reservas.documentos.show', $token)->with('status', 'Documento recebido com sucesso.');
    }

    /**
     * Baixa um documento já recebido — só o corretor dono da reserva ou um
     * admin, pra revisar na pré-análise.
     */
    public function download(Request $request, Reserva $reserva, string $tipo): StreamedResponse
    {
        abort_if(
            ! $request->user()->isAdmin() && $reserva->corretor_id !== $request->user()->id,
            403,
            'Esta reserva não pertence a este corretor.'
        );

        $documento = $reserva->documentos()->where('tipo', $tipo)->firstOrFail();

        return Storage::disk('local')->download($documento->path, $documento->nome_original);
    }

    private function localizarReserva(string $token): Reserva
    {
        return Reserva::query()->with('documentos')->where('documentos_token', $token)->firstOrFail();
    }
}
