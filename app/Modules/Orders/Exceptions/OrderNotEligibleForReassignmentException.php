<?php

namespace App\Modules\Orders\Exceptions;

use RuntimeException;

class OrderNotEligibleForReassignmentException extends RuntimeException
{
    public function __construct(string $message = 'La orden no es elegible para reasignación de cliente en su estado actual.')
    {
        parent::__construct($message);
    }
}
