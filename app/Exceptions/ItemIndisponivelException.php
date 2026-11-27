<?php

namespace App\Exceptions;

use Exception;

/**
 * Thrown when a Carta or Juncao fails the availability check at the moment
 * a Reserva is being created (e.g. another corretor reserved it first).
 */
class ItemIndisponivelException extends Exception
{
    //
}
