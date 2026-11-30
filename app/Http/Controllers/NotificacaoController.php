<?php

namespace App\Http\Controllers;

use App\Http\Resources\NotificacaoResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\View\View;

class NotificacaoController extends Controller
{
    /**
     * Lista as notificações do corretor autenticado (mais recentes primeiro).
     */
    public function index(Request $request): AnonymousResourceCollection|View
    {
        $notificacoes = $request->user()->notifications()->paginate($request->integer('per_page', 25));

        if ($request->wantsJson()) {
            return NotificacaoResource::collection($notificacoes);
        }

        return view('notificacoes.index', ['notificacoes' => $notificacoes]);
    }

    public function marcarComoLida(Request $request, DatabaseNotification $notificacao): JsonResponse|RedirectResponse
    {
        abort_if(
            $notificacao->notifiable_type !== User::class || $notificacao->notifiable_id !== $request->user()->id,
            403,
            'Esta notificação não pertence a este corretor.'
        );

        $notificacao->markAsRead();

        if ($request->wantsJson()) {
            return response()->json(['message' => 'Notificação marcada como lida.']);
        }

        return redirect()->route('notificacoes.index')->with('status', 'Notificação marcada como lida.');
    }
}
