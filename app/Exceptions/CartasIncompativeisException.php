<?php

namespace App\Exceptions;

use Exception;

/**
 * Thrown when a junção is requested for cartas that can't be combined:
 * not found, not disponível, or not all from the same administradora e
 * categoria (regra confirmada pelo cliente: "não pode fazer a junção de
 * categorias diferentes").
 */
class CartasIncompativeisException extends Exception
{
    //
}
