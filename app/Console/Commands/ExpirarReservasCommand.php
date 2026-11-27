<?php

namespace App\Console\Commands;

use App\Services\ReservaService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('reservas:expirar')]
#[Description('Expira reservas vencidas e libera as cartas/junções de volta para "disponivel"')]
class ExpirarReservasCommand extends Command
{
    public function handle(ReservaService $reservaService): int
    {
        $total = $reservaService->expirarVencidas();

        $this->info("Reservas expiradas: {$total}");

        return self::SUCCESS;
    }
}
