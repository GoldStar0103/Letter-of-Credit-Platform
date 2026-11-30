<?php

namespace App\Services;

use App\Contracts\Reservavel;
use App\Exceptions\ItemIndisponivelException;
use App\Models\Juncao;
use App\Models\Reserva;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ReservaService
{
    /**
     * Confirmado pelo cliente (2026-11-27): a reserva trava a carta por 24
     * horas e libera sozinha se o corretor não avançar.
     */
    private const MINUTOS_EXPIRACAO_PADRAO = 60 * 24;

    /**
     * Commission is a percentage of CRÉDITO (not of entrada), added on top
     * of the item's base entrada. Confirmed by the client:
     * crédito 100k, entrada (no sistema) 50k, comissão 4% => entrada final 54k.
     * For a junção, crédito/entrada are the sum across its member cartas.
     */
    public function calcularEntradaFinal(Reservavel $item, float $comissaoPct): float
    {
        $comissaoValor = $item->totalCredito() * ($comissaoPct / 100);

        return round($item->totalEntrada() + $comissaoValor, 2);
    }

    /**
     * Locks the carta/junção, re-checks availability under the lock (to close
     * the race between two corretores reserving the same item), then creates
     * the Reserva and flips the item (and, for a junção, every member carta)
     * to "reservada".
     *
     * @throws ItemIndisponivelException when the item is no longer available
     */
    public function reservar(Reservavel $item, User $corretor, float $comissaoPct, ?int $minutosExpiracao = null): Reserva
    {
        return DB::transaction(function () use ($item, $corretor, $comissaoPct, $minutosExpiracao) {
            $itemTravado = $item::query()->whereKey($item->getKey())->lockForUpdate()->first();

            if ($itemTravado === null || ! $itemTravado->estaDisponivel()) {
                throw new ItemIndisponivelException('Este item não está mais disponível.');
            }

            if ($itemTravado instanceof Juncao) {
                $cartasIndisponiveis = $itemTravado->cartas()
                    ->lockForUpdate()
                    ->get()
                    ->contains(fn ($carta) => ! $carta->estaDisponivel());

                if ($cartasIndisponiveis) {
                    throw new ItemIndisponivelException('Uma das cartas desta junção não está mais disponível.');
                }

                $itemTravado->cartas()->update(['status' => 'reservada']);
            }

            $itemTravado->marcarStatus('reservada');

            return Reserva::query()->create([
                'reservavel_type' => $itemTravado::class,
                'reservavel_id' => $itemTravado->getKey(),
                'corretor_id' => $corretor->id,
                'comissao_pct' => $comissaoPct,
                'entrada_final' => $this->calcularEntradaFinal($itemTravado, $comissaoPct),
                'status' => 'ativa',
                'expira_em' => now()->addMinutes($minutosExpiracao ?? self::MINUTOS_EXPIRACAO_PADRAO),
                // Link público (ver ReservaDocumentoController) que o
                // corretor manda pro cliente final enviar os documentos da
                // pré-análise, sem precisar de login.
                'documentos_token' => Str::random(40),
            ]);
        });
    }

    public function cancelar(Reserva $reserva): void
    {
        $this->finalizar($reserva, 'cancelada', 'disponivel');
    }

    public function concluir(Reserva $reserva): void
    {
        $this->finalizar($reserva, 'concluida', 'vendida');
    }

    public function expirar(Reserva $reserva): void
    {
        $this->finalizar($reserva, 'expirada', 'disponivel');
    }

    /**
     * Expires every active Reserva past its expira_em, releasing the
     * underlying cartas/junções back to "disponivel". Meant to run on a
     * schedule via ExpirarReservasCommand.
     */
    public function expirarVencidas(): int
    {
        $vencidas = Reserva::query()
            ->where('status', 'ativa')
            ->where('expira_em', '<', now())
            ->get();

        foreach ($vencidas as $reserva) {
            $this->expirar($reserva);
        }

        return $vencidas->count();
    }

    private function finalizar(Reserva $reserva, string $statusReserva, string $statusItem): void
    {
        DB::transaction(function () use ($reserva, $statusReserva, $statusItem) {
            $reserva->update(['status' => $statusReserva]);

            $item = $reserva->reservavel;
            $item->marcarStatus($statusItem);

            if ($item instanceof Juncao) {
                $item->cartas()->update(['status' => $statusItem]);
            }
        });
    }
}
