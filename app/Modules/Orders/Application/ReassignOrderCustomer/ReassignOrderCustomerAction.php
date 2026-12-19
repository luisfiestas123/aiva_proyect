<?php

namespace App\Modules\Orders\Application\ReassignOrderCustomer;

use App\Core\Services\AuditService;
use App\Core\Services\PermissionService;
use App\Modules\CRM\Models\Customer;
use App\Modules\Identity\Models\User;
use App\Modules\Orders\Exceptions\CustomerNotFoundInTenantException;
use App\Modules\Orders\Exceptions\OrderCustomerConflictException;
use App\Modules\Orders\Exceptions\OrderNotEligibleForReassignmentException;
use App\Modules\Orders\Models\Order;
use BackedEnum;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class ReassignOrderCustomerAction
{
    public function __construct(
        private readonly PermissionService $permissionService,
        private readonly AuditService $auditService
    ) {}

    public function execute(ReassignOrderCustomerInput $input): ReassignOrderCustomerResult
    {
        // 1. Autoridad del Operador: Autenticación, Permiso order:reassign_customer y Aislamiento de Tenant
        $user = Auth::user();
        if (!$user instanceof User) {
            throw new AuthenticationException('Acceso no autenticado: la reasignación de cliente requiere un supervisor humano autenticado.');
        }

        if (!$this->permissionService->userCan($user, 'order:reassign_customer')) {
            throw new AuthorizationException('Acceso denegado: el operador no posee el permiso order:reassign_customer.');
        }

        if ((int)$user->tenant_id !== (int)$input->tenantId) {
            throw new AuthorizationException("Violación de aislamiento: el operador no pertenece al tenant {$input->tenantId}.");
        }

        // 2. Validación de Contrato de Entrada y Motivo
        if (!$input->expectedCustomerPresent) {
            throw new \InvalidArgumentException('El campo expected_customer_uuid es obligatorio en la solicitud de reasignación.');
        }

        $cleanReason = trim($input->reason);
        if (mb_strlen($cleanReason) < 5) {
            throw new \InvalidArgumentException('El motivo de reasignación debe tener al menos 5 caracteres.');
        }

        if ($input->newCustomerUuid === null && !$input->allowUnlink) {
            throw new \InvalidArgumentException('Para desvincular un cliente (GUEST) se requiere confirmación explícita (allow_unlink = true).');
        }

        // 3. Ejecución Transaccional Atómica con Bloqueo Pesimista
        return DB::transaction(function () use ($input, $user, $cleanReason) {
            // 4. Recuperar y bloquear la orden con lockForUpdate()
            $order = Order::where('tenant_id', $input->tenantId)
                ->where('uuid', $input->orderUuid)
                ->lockForUpdate()
                ->first();

            if (!$order) {
                throw new ModelNotFoundException("Pedido comercial con UUID '{$input->orderUuid}' no encontrado.");
            }

            // 5. Resolver identidad del cliente actual de la orden bloqueada
            $currentCustomerUuid = null;
            if ($order->customer_id !== null) {
                $currentCustomer = Customer::where('tenant_id', $input->tenantId)
                    ->where('id', $order->customer_id)
                    ->first();
                $currentCustomerUuid = $currentCustomer?->uuid;
            }

            // 6. Detección de Conflictos de Concurrencia (expected_customer_uuid vs actual)
            if ($currentCustomerUuid !== $input->expectedCustomerUuid) {
                $actualDesc = $currentCustomerUuid ?? 'GUEST';
                $expectedDesc = $input->expectedCustomerUuid ?? 'GUEST';
                throw new OrderCustomerConflictException(
                    "Conflicto de concurrencia: el cliente actual de la orden ('{$actualDesc}') no coincide con el esperado ('{$expectedDesc}')."
                );
            }

            // 7. Idempotencia: Si el cliente nuevo es idéntico al actual, retornar sin duplicar evento ni auditoría
            if ($currentCustomerUuid === $input->newCustomerUuid) {
                $persistedAt = $order->updated_at?->toIso8601String() ?? now()->toIso8601String();
                return new ReassignOrderCustomerResult(
                    order: $order,
                    previousCustomerUuid: $currentCustomerUuid,
                    newCustomerUuid: $input->newCustomerUuid,
                    reason: $cleanReason,
                    reassignedAt: $persistedAt
                );
            }

            // 8. Matriz de Elegibilidad Fail-Closed: Estado Comercial
            $orderStatusStr = $order->status instanceof BackedEnum ? $order->status->value : (string)$order->status;
            $allowedCommercialStatuses = ['NEW', 'PENDING_CONFIRMATION', 'CONFIRMED'];
            if (!in_array($orderStatusStr, $allowedCommercialStatuses, true)) {
                throw new OrderNotEligibleForReassignmentException(
                    "Estado comercial no elegible para reasignación: '{$orderStatusStr}'."
                );
            }

            // Matriz de Elegibilidad Fail-Closed: Fulfillment Logístico
            $fulfillmentStr = $order->fulfillment_status instanceof BackedEnum
                ? $order->fulfillment_status->value
                : (string)($order->fulfillment_status ?? 'PENDING');
            $allowedFulfillments = ['PENDING', 'PREPARING', 'READY'];
            if (!in_array($fulfillmentStr, $allowedFulfillments, true)) {
                throw new OrderNotEligibleForReassignmentException(
                    "Estado de fulfillment no elegible para reasignación: '{$fulfillmentStr}'."
                );
            }

            // Matriz de Elegibilidad Fail-Closed: Estado Financiero
            $paymentStr = $order->payment_status instanceof BackedEnum
                ? $order->payment_status->value
                : (string)($order->payment_status ?? 'PENDING');
            $allowedPayments = ['PENDING', 'PARTIALLY_PAID', 'PAID', 'FAILED'];
            if (!in_array($paymentStr, $allowedPayments, true)) {
                throw new OrderNotEligibleForReassignmentException(
                    "Estado financiero no elegible para reasignación: '{$paymentStr}'."
                );
            }

            // Matriz de Elegibilidad: Documentación Fiscal
            $hasFiscalDoc = DB::table('order_events')
                ->where('tenant_id', $input->tenantId)
                ->where('order_id', $order->id)
                ->whereIn('event_type', ['INVOICE_ISSUED', 'FISCAL_DOCUMENT_ISSUED'])
                ->exists();

            if ($hasFiscalDoc) {
                throw new OrderNotEligibleForReassignmentException(
                    'No se puede reasignar el cliente: la orden ya cuenta con un comprobante fiscal emitido e inmutable.'
                );
            }

            // 9. Resolver el nuevo cliente por UUID dentro del mismo tenant
            $newCustomerId = null;
            if ($input->newCustomerUuid !== null) {
                $newCustomer = Customer::where('tenant_id', $input->tenantId)
                    ->where('uuid', $input->newCustomerUuid)
                    ->first();

                if (!$newCustomer) {
                    throw new CustomerNotFoundInTenantException(
                        "El cliente con UUID '{$input->newCustomerUuid}' no existe o no pertenece al tenant {$input->tenantId}."
                    );
                }

                $newCustomerId = $newCustomer->id;
            }

            // 10. Mutación Exclusiva de orders.customer_id
            $oldCustomerId = $order->customer_id;
            $order->customer_id = $newCustomerId;
            $order->save();
            $reassignedAt = now()->toIso8601String();

            // 11. Registrar Evento Oficial en order_events
            DB::table('order_events')->insert([
                'tenant_id' => $input->tenantId,
                'order_id' => $order->id,
                'event_type' => 'CUSTOMER_REASSIGNED',
                'previous_state' => null,
                'new_state' => $orderStatusStr,
                'actor_type' => 'USER',
                'actor_id' => $user->id,
                'metadata' => json_encode([
                    'channel' => 'SUPERVISION_PANEL',
                    'old_customer_id' => $oldCustomerId,
                    'old_customer_uuid' => $currentCustomerUuid,
                    'new_customer_id' => $newCustomerId,
                    'new_customer_uuid' => $input->newCustomerUuid,
                    'reason' => $cleanReason,
                    'order_status' => $orderStatusStr,
                    'fulfillment_status' => $fulfillmentStr,
                    'payment_status' => $paymentStr,
                    'payment_retained' => true,
                ]),
                'created_at' => now(),
            ]);

            // 12. Registrar Auditoría Oficial en audit_logs dentro de la misma transacción
            $this->auditService->record(
                module: 'ORDERS',
                action: 'ORDER_CUSTOMER_REASSIGNED',
                oldValues: [
                    'order_id' => $order->id,
                    'order_number' => $order->order_number,
                    'customer_id' => $oldCustomerId,
                    'customer_uuid' => $currentCustomerUuid,
                ],
                newValues: [
                    'order_id' => $order->id,
                    'order_number' => $order->order_number,
                    'customer_id' => $newCustomerId,
                    'customer_uuid' => $input->newCustomerUuid,
                    'reason' => $cleanReason,
                    'actor_id' => $user->id,
                ]
            );

            return new ReassignOrderCustomerResult(
                order: $order,
                previousCustomerUuid: $currentCustomerUuid,
                newCustomerUuid: $input->newCustomerUuid,
                reason: $cleanReason,
                reassignedAt: $reassignedAt
            );
        });
    }
}
