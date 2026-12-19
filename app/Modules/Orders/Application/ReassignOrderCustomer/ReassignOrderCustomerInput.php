<?php

namespace App\Modules\Orders\Application\ReassignOrderCustomer;

class ReassignOrderCustomerInput
{
    public function __construct(
        public readonly int $tenantId,
        public readonly string $orderUuid,
        public readonly ?string $newCustomerUuid,
        public readonly ?string $expectedCustomerUuid,
        public readonly bool $expectedCustomerPresent,
        public readonly string $reason,
        public readonly bool $allowUnlink = false
    ) {}
}
