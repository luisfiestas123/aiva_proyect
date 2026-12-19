<?php

namespace App\Modules\Orders\Exceptions;

use RuntimeException;

class CustomerNotFoundInTenantException extends RuntimeException
{
    public function __construct(string $message = 'El cliente especificado no existe o no pertenece al tenant activo.')
    {
        parent::__construct($message);
    }
}
