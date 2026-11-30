<?php

namespace App\Notifications;

use App\Models\Categoria;
use Illuminate\Notifications\Notification;

/**
 * Enviada a cada corretor com categoria_interesse_id definido quando um
 * import semanal traz cartas novas dessa categoria (ideia confirmada com o
 * cliente: "as melhores cartas saem rápido, e quem é avisado primeiro fecha
 * a venda"). Canal "database": fica disponível via GET /notificacoes sem
 * depender de um provedor de e-mail configurado.
 */
class NovaCartaNaCategoriaFavorita extends Notification
{
    public function __construct(
        private readonly Categoria $categoria,
        private readonly int $quantidade,
    ) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'categoria_id' => $this->categoria->id,
            'categoria' => $this->categoria->nome,
            'quantidade' => $this->quantidade,
            'mensagem' => "Chegaram {$this->quantidade} cartas novas de {$this->categoria->nome}.",
        ];
    }
}
