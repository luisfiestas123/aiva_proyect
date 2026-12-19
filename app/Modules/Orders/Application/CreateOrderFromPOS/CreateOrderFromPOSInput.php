<?php

namespace App\Modules\Orders\Application\CreateOrderFromPOS;

class CreateOrderFromPOSInput
{
    public function __construct(
        public readonly int $tenantId,
        public readonly string $customerPhone,
        public readonly string $customerName,
        public readonly array $entities,
        public readonly ?string $customerUuid = null,
        public readonly ?int $conversationId = null,
        public readonly ?string $deliveryAddress = null,
        public readonly string $orderType = 'PICKUP',
        public readonly bool $sendWhatsAppSummary = false
    ) {}
}
