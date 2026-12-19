<?php

namespace App\Modules\Orders\Application\CreateOrderFromPOS;

use App\Core\Contracts\EventBus\EventBusInterface;
use App\Core\Enums\OrderStatus;
use App\Core\Enums\PaymentMethod;
use App\Core\Enums\PaymentStatus;
use App\Core\Events\OrderCreated;
use App\Core\Services\AuditService;
use App\Core\Services\PermissionService;
use App\Modules\Business\Repositories\ProductRepository;
use App\Modules\CRM\Models\Customer;
use App\Modules\Identity\Models\User;
use App\Modules\Messaging\Application\SendMessage\SendMessageAction;
use App\Modules\Messaging\Application\SendMessage\SendMessageInput;
use App\Modules\Orders\Exceptions\CustomerNotFoundInTenantException;
use App\Modules\Orders\Models\Order;
use App\Modules\Orders\Repositories\OrderItemRepository;
use App\Modules\Orders\Repositories\OrderRepository;
use App\Modules\Orders\Services\OrderCalculator;
use App\Modules\Orders\Services\OrderNumberGenerator;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class CreateOrderFromPOSAction
{
    public function __construct(
        private readonly ProductRepository $productRepository,
        private readonly OrderCalculator $orderCalculator,
        private readonly OrderNumberGenerator $numberGenerator,
        private readonly OrderRepository $orderRepository,
        private readonly OrderItemRepository $itemRepository,
        private readonly SendMessageAction $sendMessageAction,
        private readonly EventBusInterface $eventBus,
        private readonly PermissionService $permissionService,
        private readonly AuditService $auditService
    ) {}

    public function execute(CreateOrderFromPOSInput $input): CreateOrderFromPOSResult
    {
        // 1. Autoridad del Operador POS: Autenticación, Permiso order:create y Aislamiento de Tenant
        $user = Auth::user();
        if (!$user instanceof User) {
            throw new AuthenticationException('Acceso no autenticado: la creación POS requiere un operador humano autenticado.');
        }

        if (!$this->permissionService->userCan($user, 'order:create')) {
            throw new AuthorizationException('Acceso denegado: el operador no posee el permiso order:create.');
        }

        if ((int)$user->tenant_id !== (int)$input->tenantId) {
            throw new AuthorizationException("Violación de aislamiento: el operador no pertenece al tenant {$input->tenantId}.");
        }

        // 2. Resolución explícita del cliente por UUID dentro del tenant activo
        $customerId = null;
        if (!empty($input->customerUuid)) {
            $customer = Customer::where('tenant_id', $input->tenantId)
                ->where('uuid', $input->customerUuid)
                ->first();

            if (!$customer) {
                throw new CustomerNotFoundInTenantException("El cliente con UUID '{$input->customerUuid}' no existe o no pertenece al tenant {$input->tenantId}.");
            }

            $customerId = $customer->id;
        }

        // 3. Mapear catálogo y calcular precios con autoridad de MySQL
        $rawItems = [];
        foreach ($input->entities as $entity) {
            $searchTerm = $entity['product'] ?? ($entity['name'] ?? '');
            $quantity = (int) ($entity['quantity'] ?? 1);

            $paginator = $this->productRepository->paginate($input->tenantId, search: $searchTerm, limit: 1);
            $matchedProduct = $paginator->items()[0] ?? null;

            if ($matchedProduct) {
                $rawItems[] = [
                    'product_id' => $matchedProduct->id,
                    'product_uuid' => $matchedProduct->uuid,
                    'product_name' => $matchedProduct->name,
                    'sku' => $matchedProduct->sku,
                    'base_price' => (float) $matchedProduct->base_price,
                    'quantity' => $quantity,
                    'selected_options' => [],
                ];
            } else {
                $rawItems[] = [
                    'product_name' => $searchTerm,
                    'base_price' => (float) ($entity['price'] ?? 0.00),
                    'quantity' => $quantity,
                    'selected_options' => [],
                ];
            }
        }

        $calculated = $this->orderCalculator->calculate(
            tenantId: $input->tenantId,
            items: $rawItems,
            orderType: $input->orderType
        );

        $orderNumber = $this->numberGenerator->generate($input->tenantId);

        // 4. Persistencia Atómica: Orden, Ítems, Único Evento ORDER_CREATED y Auditoría
        $order = DB::transaction(function () use ($input, $orderNumber, $calculated, $customerId, $user) {
            // Verificación de pertenencia al tenant en el límite de persistencia
            if ($customerId !== null) {
                $belongs = DB::table('customers')
                    ->where('tenant_id', $input->tenantId)
                    ->where('id', $customerId)
                    ->exists();

                if (!$belongs) {
                    throw new \InvalidArgumentException("Violación de aislamiento multi-tenant: el cliente ID {$customerId} no pertenece al tenant {$input->tenantId}.");
                }
            }

            // Persistir orden mediante operación especializada de persistencia POS
            $ord = $this->persistPosOrder([
                'tenant_id' => $input->tenantId,
                'conversation_id' => $input->conversationId,
                'order_number' => $orderNumber,
                'customer_name' => $input->customerName,
                'customer_phone' => $input->customerPhone,
                'delivery_address' => $input->deliveryAddress,
                'order_type' => $input->orderType,
                'status' => OrderStatus::PENDING_CONFIRMATION->value,
                'payment_status' => PaymentStatus::PENDING->value,
                'payment_method' => PaymentMethod::CASH->value,
                'subtotal' => $calculated['subtotal'],
                'delivery_fee' => $calculated['delivery_fee'],
                'discount_amount' => $calculated['discount_amount'],
                'total_amount' => $calculated['total_amount'],
            ], $customerId);

            foreach ($calculated['items'] as $itemData) {
                $this->itemRepository->create([
                    'tenant_id' => $input->tenantId,
                    'order_id' => $ord->id,
                    'product_id' => $itemData['product_id'],
                    'product_name' => $itemData['product_name'],
                    'unit_price' => $itemData['unit_price'],
                    'quantity' => $itemData['quantity'],
                    'subtotal' => $itemData['subtotal'],
                    'options_snapshot' => $itemData['options_snapshot'],
                ]);
            }

            // Único evento oficial ORDER_CREATED para canal POS con atribución del actor humano
            DB::table('order_events')->insert([
                'tenant_id' => $input->tenantId,
                'order_id' => $ord->id,
                'event_type' => 'ORDER_CREATED',
                'previous_state' => null,
                'new_state' => OrderStatus::PENDING_CONFIRMATION->value,
                'actor_type' => 'USER',
                'actor_id' => $user->id,
                'metadata' => json_encode(array_filter([
                    'channel' => 'POS',
                    'customer_id' => $customerId,
                    'customer_uuid' => $input->customerUuid,
                ])),
                'created_at' => now(),
            ]);

            // Auditoría oficial atómica: si se vinculó un cliente, se registra en audit_logs dentro de la transacción
            if ($customerId !== null) {
                $this->auditService->record(
                    module: 'ORDERS',
                    action: 'ORDER_CREATED_WITH_CUSTOMER',
                    oldValues: null,
                    newValues: [
                        'order_id' => $ord->id,
                        'order_number' => $ord->order_number,
                        'customer_id' => $customerId,
                        'customer_uuid' => $input->customerUuid,
                    ]
                );
            }

            return $ord;
        });

        // 5. Resumen comercial
        $summary = "📋 *Resumen de Pedido POS {$order->order_number}:*\n";
        foreach ($calculated['items'] as $it) {
            $summary .= "• {$it['quantity']}x {$it['product_name']} (S/ " . number_format($it['subtotal'], 2) . ")\n";
        }
        if ($calculated['delivery_fee'] > 0) {
            $summary .= "🛵 Delivery: S/ " . number_format($calculated['delivery_fee'], 2) . "\n";
        }
        $summary .= "💰 *Total: S/ " . number_format($order->total_amount, 2) . "*\n";

        if ($input->sendWhatsAppSummary && $input->customerPhone) {
            try {
                $this->sendMessageAction->execute(new SendMessageInput(
                    tenantId: $input->tenantId,
                    recipientPhone: $input->customerPhone,
                    content: $summary,
                    senderType: 'USER',
                    conversationId: $input->conversationId
                ));
            } catch (\Throwable $e) {}
        }

        $this->eventBus->dispatch(new OrderCreated($order));

        return new CreateOrderFromPOSResult($order->load('items'), $summary, $input->customerUuid);
    }

    /**
     * Operación especializada de persistencia exclusiva del flujo POS.
     * Asigna customer_id explícitamente en el modelo fuera de mass-assignment.
     */
    private function persistPosOrder(array $data, ?int $customerId): Order
    {
        $order = new Order($data);
        if ($customerId !== null) {
            $order->customer_id = $customerId;
        }
        $order->save();
        return $order;
    }
}
