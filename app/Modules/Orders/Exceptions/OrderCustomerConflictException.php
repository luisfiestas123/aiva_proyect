<?php

namespace App\Modules\Orders\Exceptions;

use RuntimeException;

class OrderCustomerConflictException extends RuntimeException
{
    public function __construct(string $message = 'Conflicto de concurrencia: el cliente de la orden fue modificado recientemente.')
    {
        parent::__construct($message);
    }
}
