<?php

namespace App\Contracts;

/**
 * Implemented by every model that can be the target of a Reserva
 * (Carta and Juncao), so ReservaService can work with either without
 * caring which one it was handed.
 */
interface Reservavel
{
    public function totalCredito(): float;

    public function totalEntrada(): float;

    public function estaDisponivel(): bool;

    public function marcarStatus(string $status): void;
}
