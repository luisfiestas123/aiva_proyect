<?php

namespace App\Modules\Orders\Controllers;

use App\Core\Services\TenantContext;
use App\Modules\Orders\Application\ConfirmOrder\ConfirmOrderAction;
use App\Modules\Orders\Application\ConfirmOrder\ConfirmOrderInput;
use App\Modules\Orders\Application\CreateOrderFromPOS\CreateOrderFromPOSAction;
use App\Modules\Orders\Application\CreateOrderFromPOS\CreateOrderFromPOSInput;
use App\Modules\Orders\Application\ListOrders\ListOrdersAction;
use App\Modules\Orders\Application\ListOrders\ListOrdersInput;
use App\Modules\Orders\Application\ReassignOrderCustomer\ReassignOrderCustomerAction;
use App\Modules\Orders\Application\ReassignOrderCustomer\ReassignOrderCustomerInput;
use App\Modules\Orders\Application\UpdateOrderStatus\UpdateOrderStatusAction;
use App\Modules\Orders\Application\UpdateOrderStatus\UpdateOrderStatusInput;
use App\Modules\Orders\Exceptions\CustomerNotFoundInTenantException;
use App\Modules\Orders\Exceptions\OrderCustomerConflictException;
use App\Modules\Orders\Exceptions\OrderNotEligibleForReassignmentException;
use App\Modules\Orders\Requests\CreateOrderRequest;
use App\Modules\Orders\Requests\ReassignOrderCustomerRequest;
use App\Modules\Orders\Requests\UpdateOrderStatusRequest;
use App\Shared\Responses\ApiResponse;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class OrderController extends Controller
{
    public function index(Request $request, ListOrdersAction $action): JsonResponse
    {
        $tenantId = TenantContext::getTenantId();

        $input = new ListOrdersInput(
            tenantId: $tenantId,
            status: $request->query('status'),
            search: $request->query('search'),
            page: (int) $request->query('page', 1),
            limit: (int) $request->query('limit', 15)
        );

        $result = $action->execute($input);

        return ApiResponse::success(
            data: $result->toArray(),
            message: 'Pedidos comerciales recuperados exitosamente'
        );
    }

    public function store(CreateOrderRequest $request, CreateOrderFromPOSAction $action): JsonResponse
    {
        $tenantId = TenantContext::getTenantId();

        $input = new CreateOrderFromPOSInput(
            tenantId: $tenantId,
            customerPhone: $request->validated('customer_phone'),
            customerName: $request->validated('customer_name'),
            entities: $request->validated('entities', []),
            customerUuid: $request->validated('customer_uuid'),
            conversationId: $request->validated('conversation_id'),
            deliveryAddress: $request->validated('delivery_address'),
            orderType: $request->validated('order_type', 'DELIVERY'),
            sendWhatsAppSummary: (bool) $request->validated('send_whatsapp_summary', true)
        );

        try {
            $result = $action->execute($input);

            return ApiResponse::created(
                data: $result->toArray(),
                message: 'Pedido comercial registrado correctamente'
            );
        } catch (CustomerNotFoundInTenantException $e) {
            return ApiResponse::error(
                message: $e->getMessage(),
                code: 404
            );
        } catch (AuthorizationException $e) {
            return ApiResponse::error(
                message: $e->getMessage(),
                code: 403
            );
        } catch (AuthenticationException $e) {
            return ApiResponse::error(
                message: $e->getMessage(),
                code: 401
            );
        }
    }

    public function confirm(string $uuid, Request $request, ConfirmOrderAction $action): JsonResponse
    {
        $input = new ConfirmOrderInput(
            orderUuid: $uuid,
            paymentMethod: $request->input('payment_method', 'CASH'),
            notifyWhatsApp: (bool) $request->input('notify_whatsapp', true)
        );

        $result = $action->execute($input);

        return ApiResponse::success(
            data: $result->toArray(),
            message: 'Pedido confirmado exitosamente'
        );
    }

    public function updateStatus(string $uuid, UpdateOrderStatusRequest $request, UpdateOrderStatusAction $action): JsonResponse
    {
        $input = new UpdateOrderStatusInput(
            orderUuid: $uuid,
            newStatus: $request->validated('status'),
            notifyWhatsApp: (bool) $request->validated('notify_whatsapp', true)
        );

        $result = $action->execute($input);

        return ApiResponse::success(
            data: $result->toArray(),
            message: 'Estado del pedido actualizado correctamente'
        );
    }

    public function reassignCustomer(string $uuid, ReassignOrderCustomerRequest $request, ReassignOrderCustomerAction $action): JsonResponse
    {
        $tenantId = TenantContext::getTenantId();

        $input = new ReassignOrderCustomerInput(
            tenantId: $tenantId,
            orderUuid: $uuid,
            newCustomerUuid: $request->input('customer_uuid'),
            expectedCustomerUuid: $request->input('expected_customer_uuid'),
            expectedCustomerPresent: $request->has('expected_customer_uuid'),
            reason: (string) $request->input('reason', ''),
            allowUnlink: (bool) $request->input('allow_unlink', false)
        );

        try {
            $result = $action->execute($input);

            return ApiResponse::success(
                data: $result->toArray(),
                message: 'Cliente de la orden reasignado exitosamente.'
            );
        } catch (CustomerNotFoundInTenantException $e) {
            return ApiResponse::error(
                message: $e->getMessage(),
                code: 404
            );
        } catch (ModelNotFoundException $e) {
            return ApiResponse::error(
                message: 'Pedido comercial no encontrado.',
                code: 404
            );
        } catch (OrderCustomerConflictException $e) {
            return ApiResponse::error(
                message: $e->getMessage(),
                code: 409
            );
        } catch (OrderNotEligibleForReassignmentException $e) {
            return ApiResponse::error(
                message: $e->getMessage(),
                code: 422
            );
        } catch (\InvalidArgumentException $e) {
            return ApiResponse::error(
                message: $e->getMessage(),
                code: 422
            );
        } catch (AuthorizationException $e) {
            return ApiResponse::error(
                message: $e->getMessage(),
                code: 403
            );
        } catch (AuthenticationException $e) {
            return ApiResponse::error(
                message: $e->getMessage(),
                code: 401
            );
        }
    }
}
