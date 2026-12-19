<?php

namespace App\Modules\Orders\Application\ReassignOrderCustomer;

use App\Modules\Orders\Models\Order;
use BackedEnum;

class ReassignOrderCustomerResult
{
    public function __construct(
        public readonly Order $order,
        public readonly ?string $previousCustomerUuid,
        public readonly ?string $newCustomerUuid,
        public readonly string $reason,
        public readonly string $reassignedAt
    ) {}

    public function toArray(): array
    {
        $statusStr = $this->order->status instanceof BackedEnum ? $this->order->status->value : (string)$this->order->status;
        $fulfillmentStr = $this->order->fulfillment_status instanceof BackedEnum ? $this->order->fulfillment_status->value : (string)($this->order->fulfillment_status ?? 'PENDING');
        $paymentStr = $this->order->payment_status instanceof BackedEnum ? $this->order->payment_status->value : (string)($this->order->payment_status ?? 'PENDING');

        return [
            'order_uuid' => $this->order->uuid,
            'order_number' => $this->order->order_number,
            'status' => $statusStr,
            'fulfillment_status' => $fulfillmentStr,
            'payment_status' => $paymentStr,
            'previous_customer_uuid' => $this->previousCustomerUuid,
            'new_customer_uuid' => $this->newCustomerUuid,
            'reason' => $this->reason,
            'reassigned_at' => $this->reassignedAt,
        ];
    }
}
