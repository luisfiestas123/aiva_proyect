@extends('layouts.app')

@section('title', 'AIVA — Operations Center & Order Engine')

@section('content')
<div class="space-y-6">

    <!-- PAGE HEADER -->
    <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
        <div>
            <div class="flex items-center space-x-3">
                <h1 class="text-2xl font-extrabold text-slate-900 dark:text-white tracking-tight">Operations Center</h1>
                <span class="px-2.5 py-0.5 bg-blue-50 dark:bg-blue-900/40 text-blue-600 dark:text-blue-400 border border-blue-200 dark:border-blue-800 rounded-full text-xs font-bold">
                    v21.0 4-Dimension Live SQL
                </span>
            </div>
            <p class="text-xs text-slate-500 dark:text-slate-400 mt-1 font-medium">Central de mando operativa en vivo: Alertas de 4 Dimensiones, Pedidos Multicanal y Logística de Reparto.</p>
        </div>

        @php
            $userTenantService = new \App\Modules\Tenant\Services\UserTenantAccessService();
            $currentTenantId = $tenantId ?? $userTenantService->getActiveTenantId();
            $allowedTenants = $userTenantService->getAllowedTenants();
            $currentBizName = \Illuminate\Support\Facades\DB::table('business_profiles')->where('tenant_id', $currentTenantId)->value('commercial_name') 
                ?? \Illuminate\Support\Facades\DB::table('tenants')->where('id', $currentTenantId)->value('name') 
                ?? "Negocio #{$currentTenantId}";

            $permissionService = app(\App\Core\Services\PermissionService::class);
            $currentUser = auth()->user();
            $canReassignCustomer = $currentUser && $permissionService->userCan($currentUser, \App\Core\Enums\Permission\OrderPermission::REASSIGN_CUSTOMER->value);
        @endphp

        <div class="flex flex-wrap items-center gap-3">
            <div class="flex items-center space-x-2 bg-slate-100 dark:bg-slate-900 px-3.5 py-2 rounded-xl border border-slate-200 dark:border-slate-800 shadow-sm">
                <span class="w-2.5 h-2.5 rounded-full bg-emerald-500 shrink-0"></span>
                <span class="text-xs font-extrabold text-slate-800 dark:text-slate-200">
                    {{ $currentBizName }} (Tenant {{ $currentTenantId }})
                </span>
            </div>
            <a href="/knowledge" class="px-4 py-2 bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 text-slate-700 dark:text-slate-200 text-xs font-bold rounded-xl border border-slate-200 dark:border-slate-700 transition">
                Knowledge Hub
            </a>
            <a href="/dashboard" class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold rounded-xl transition shadow-sm">
                WhatsApp Inbox
            </a>
        </div>
    </div>

    <!-- OPERATIONAL ALERTS BAR (SQL REAL VIVO) -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
        <div class="bg-white dark:bg-[#111827] border-l-4 border-red-500 border-t border-r border-b border-slate-200 dark:border-slate-800 p-5 rounded-2xl shadow-sm flex items-center justify-between">
            <div>
                <span class="text-xs font-bold text-red-600 dark:text-red-400 uppercase tracking-wider">Atención Pendiente</span>
                <div id="alert-attention-count" class="text-3xl font-extrabold text-slate-900 dark:text-white mt-1">0</div>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">Conversaciones requieren operador humano</p>
            </div>
            <div class="p-3 bg-red-50 dark:bg-red-950 text-red-600 dark:text-red-400 rounded-xl">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
            </div>
        </div>

        <div class="bg-white dark:bg-[#111827] border-l-4 border-amber-500 border-t border-r border-b border-slate-200 dark:border-slate-800 p-5 rounded-2xl shadow-sm flex items-center justify-between">
            <div>
                <span class="text-xs font-bold text-amber-600 dark:text-amber-400 uppercase tracking-wider">Pagos Pendientes</span>
                <div id="alert-payments-count" class="text-3xl font-extrabold text-slate-900 dark:text-white mt-1">0</div>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">Esperando confirmación Yape/Transferencia</p>
            </div>
            <div class="p-3 bg-amber-50 dark:bg-amber-950 text-amber-600 dark:text-amber-400 rounded-xl">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </div>
        </div>

        <div class="bg-white dark:bg-[#111827] border-l-4 border-emerald-500 border-t border-r border-b border-slate-200 dark:border-slate-800 p-5 rounded-2xl shadow-sm flex items-center justify-between">
            <div>
                <span class="text-xs font-bold text-emerald-600 dark:text-emerald-400 uppercase tracking-wider">Deliveries Listos</span>
                <div id="alert-deliveries-count" class="text-3xl font-extrabold text-slate-900 dark:text-white mt-1">0</div>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">Listos para asignación de motorizado</p>
            </div>
            <div class="p-3 bg-emerald-50 dark:bg-emerald-950 text-emerald-600 dark:text-emerald-400 rounded-xl">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8m-9 4h4"/></svg>
            </div>
        </div>
    </div>

    <!-- FILTRO DE FECHA SUPERIOR (HOY POR DEFECTO / HISTÓRICO) -->
    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-3 bg-white dark:bg-[#111827] p-4 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm">
        <div class="flex items-center space-x-2">
            <span class="text-xs font-bold text-slate-700 dark:text-slate-300 flex items-center space-x-1">
                <span>📅 Filtrar Ventas y Pedidos por Fecha:</span>
            </span>
            <button onclick="setDateFilter('TODAY')" id="filter-btn-today" class="px-3 py-1.5 bg-blue-600 text-white rounded-xl text-xs font-extrabold transition shadow-sm">
                Hoy ({{ date('d/m/Y') }})
            </button>
            <button onclick="setDateFilter('ALL')" id="filter-btn-all" class="px-3 py-1.5 bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 hover:bg-slate-200 rounded-xl text-xs font-bold transition">
                Todos (Histórico)
            </button>
        </div>
        <div class="flex items-center space-x-2 w-full sm:w-auto">
            <span class="text-xs text-slate-500 font-semibold">Seleccionar Fecha:</span>
            <input type="date" id="custom-date-picker" onchange="setDateFilter(this.value)" class="bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl px-3 py-1 text-xs text-slate-800 dark:text-slate-200 outline-none focus:ring-2 focus:ring-blue-500">
        </div>
    </div>

    <!-- SMART DELIVERY BOARD (DINÁMICO CON ZONAS REALES) -->
    <div class="bg-white dark:bg-[#111827] border border-slate-200 dark:border-slate-800 p-6 rounded-2xl shadow-sm space-y-4">
        <div class="flex justify-between items-center border-b border-slate-100 dark:border-slate-800 pb-4">
            <div>
                <h2 class="text-base font-bold text-slate-900 dark:text-white flex items-center space-x-2">
                    <svg class="w-5 h-5 text-blue-600 dark:text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                    <span>Smart Delivery Board (Rutas Agrupadas por Zona)</span>
                </h2>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">Consolidación automática de pedidos por zonas de entrega. Haz clic en una tarjeta para ver el detalle de la venta.</p>
            </div>
            <span id="active-zones-badge" class="text-xs bg-blue-50 dark:bg-blue-900/30 text-blue-600 dark:text-blue-400 px-3 py-1 rounded-full font-bold border border-blue-200 dark:border-blue-800">
                0 Zonas Activas
            </span>
        </div>

        <div id="delivery-board-grid" class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <p class="text-xs text-slate-400 text-center py-6 col-span-3">Cargando mapa de zonas de delivery en tiempo real...</p>
        </div>
    </div>

    <!-- TABLA DE PEDIDOS MULTICANAL EN VIVO (4 DIMENSIONES) -->
    <div class="bg-white dark:bg-[#111827] border border-slate-200 dark:border-slate-800 rounded-2xl p-6 shadow-sm space-y-4">
        <div class="flex flex-col sm:flex-row justify-between items-center border-b border-slate-100 dark:border-slate-800 pb-3 gap-2">
            <h2 class="text-base font-bold text-slate-900 dark:text-white">Monitoreo de Pedidos en Vivo (Matriz 4D)</h2>
            <div class="flex items-center space-x-3">
                <span class="text-xs text-slate-400 font-semibold">Mostrar:</span>
                <select id="select-page-size" onchange="changePageSize(this.value)" class="text-xs bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl px-2.5 py-1 text-slate-700 dark:text-slate-300 font-bold focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <option value="5">5 por página</option>
                    <option value="10" selected>10 por página</option>
                    <option value="20">20 por página</option>
                    <option value="50">50 por página</option>
                </select>
            </div>
        </div>

        <div class="overflow-x-auto max-h-[480px] overflow-y-auto rounded-xl border border-slate-100 dark:border-slate-800/80">
            <table class="w-full text-left text-sm text-slate-700 dark:text-slate-300">
                <thead class="sticky top-0 z-10 bg-slate-100 dark:bg-slate-900 text-xs font-bold uppercase text-slate-400 border-b border-slate-200 dark:border-slate-800 shadow-sm">
                    <tr>
                        <th class="py-3 px-4">Orden #</th>
                        <th class="py-3 px-4">Cliente / WhatsApp</th>
                        <th class="py-3 px-4">Canal</th>
                        <th class="py-3 px-4">Total (S/)</th>
                        <th class="py-3 px-4">Pago</th>
                        <th class="py-3 px-4">Delivery</th>
                        <th class="py-3 px-4">Atención</th>
                    </tr>
                </thead>
                <tbody id="orders-table-body" class="divide-y divide-slate-100 dark:divide-slate-800/60">
                    <tr>
                        <td colspan="7" class="py-8 text-center text-xs text-slate-400">Cargando pedidos en vivo desde la base de datos...</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- PAGINACIÓN Y CONTROL DE VISTA DE LA TABLA -->
        <div class="flex flex-col sm:flex-row justify-between items-center pt-4 border-t border-slate-100 dark:border-slate-800 gap-3 text-xs">
            <div class="text-slate-400 font-medium" id="pagination-info">
                Mostrando 0 - 0 de 0 pedidos
            </div>
            <div class="flex items-center space-x-2">
                <button id="btn-prev-page" onclick="changePage(-1)" class="px-3 py-1.5 bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 rounded-xl font-bold transition disabled:opacity-40 disabled:cursor-not-allowed">
                    ◀ Anterior
                </button>
                <span id="page-num-display" class="font-extrabold text-slate-800 dark:text-slate-200 px-2 py-1 bg-slate-50 dark:bg-slate-900 rounded-lg border border-slate-200 dark:border-slate-800">
                    Página 1
                </span>
                <button id="btn-next-page" onclick="changePage(1)" class="px-3 py-1.5 bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 rounded-xl font-bold transition disabled:opacity-40 disabled:cursor-not-allowed">
                    Siguiente ▶
                </button>
            </div>
        </div>
    </div>

</div>

<!-- MODAL INTERACTIVO DE FICHA DETALLADA DEL PEDIDO -->
<div id="modal-order-details" class="hidden fixed inset-0 bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4 z-50">
    <div class="bg-white dark:bg-[#111827] border border-slate-200 dark:border-slate-800 w-full max-w-xl rounded-2xl p-6 space-y-5 shadow-2xl">
        <div class="flex justify-between items-center border-b border-slate-100 dark:border-slate-800 pb-3">
            <div class="flex items-center space-x-3">
                <div class="p-2.5 rounded-xl bg-blue-50 dark:bg-blue-950 text-blue-600 dark:text-blue-400 font-extrabold text-sm">
                    📦
                </div>
                <div>
                    <h3 id="modal-order-num" class="text-base font-extrabold text-slate-900 dark:text-white">Cargando Pedido...</h3>
                    <p id="modal-order-date" class="text-xs text-slate-400 font-medium"></p>
                </div>
            </div>
            <button onclick="closeOrderModal()" class="text-slate-400 hover:text-slate-600 dark:hover:text-white text-xl font-bold">&times;</button>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div class="bg-slate-50 dark:bg-slate-900/50 p-3.5 rounded-xl border border-slate-200 dark:border-slate-800 space-y-1">
                <div class="flex items-center justify-between">
                    <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">👤 Cliente & Contacto</span>
                    <span id="modal-order-customer-type-badge" class="text-[9px] px-1.5 py-0.5 rounded font-extrabold uppercase"></span>
                </div>
                <p id="modal-order-customer" class="text-xs font-extrabold text-slate-900 dark:text-white"></p>
                <p id="modal-order-phone" class="text-[11px] text-slate-500 font-mono"></p>
                <p id="modal-order-customer-uuid" class="text-[10px] text-slate-400 font-mono truncate hidden"></p>
            </div>

            <div class="bg-slate-50 dark:bg-slate-900/50 p-3.5 rounded-xl border border-slate-200 dark:border-slate-800 space-y-1">
                <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">📍 Dirección de Delivery</span>
                <p id="modal-order-address" class="text-xs font-bold text-slate-900 dark:text-white"></p>
                <p id="modal-order-zone" class="text-[11px] text-blue-600 dark:text-blue-400 font-semibold"></p>
            </div>
        </div>

        <div class="grid grid-cols-3 gap-3">
            <div class="bg-slate-50 dark:bg-slate-900/50 p-3 rounded-xl border border-slate-200 dark:border-slate-800">
                <span class="text-[10px] font-bold text-slate-400 uppercase">Monto Total</span>
                <p id="modal-order-total" class="text-lg font-extrabold text-emerald-600 dark:text-emerald-400 mt-0.5">S/ 0.00</p>
            </div>
            <div class="bg-slate-50 dark:bg-slate-900/50 p-3 rounded-xl border border-slate-200 dark:border-slate-800">
                <span class="text-[10px] font-bold text-slate-400 uppercase">Estado de Pago</span>
                <div id="modal-order-payment-status" class="mt-1"></div>
            </div>
            <div class="bg-slate-50 dark:bg-slate-900/50 p-3 rounded-xl border border-slate-200 dark:border-slate-800">
                <span class="text-[10px] font-bold text-slate-400 uppercase">Estado Delivery</span>
                <div id="modal-order-fulfillment-status" class="mt-1"></div>
            </div>
        </div>

        <div class="border-t border-slate-100 dark:border-slate-800 pt-3 space-y-2">
            <h4 class="text-xs font-extrabold text-slate-800 dark:text-slate-200">Acciones Rápidas de Estado:</h4>
            <div class="flex flex-wrap gap-2">
                <button onclick="updateSelectedOrderStatus('PAID')" class="px-3 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs rounded-xl transition shadow-sm">✓ Marcar PAGADO</button>
                <button onclick="updateSelectedOrderStatus('OUT_FOR_DELIVERY')" class="px-3 py-1.5 bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs rounded-xl transition shadow-sm">🚚 En Camino</button>
                <button onclick="updateSelectedOrderStatus('DELIVERED')" class="px-3 py-1.5 bg-purple-600 hover:bg-purple-700 text-white font-bold text-xs rounded-xl transition shadow-sm">✅ Entregado</button>
                <button onclick="updateSelectedOrderStatus('CANCELLED')" class="px-3 py-1.5 bg-rose-600 hover:bg-rose-700 text-white font-bold text-xs rounded-xl transition shadow-sm">❌ Cancelar Pedido</button>
            </div>
        </div>

        @if($canReassignCustomer)
        <div class="border-t border-slate-100 dark:border-slate-800 pt-3 space-y-2" id="order-supervision-actions">
            <div class="flex items-center justify-between">
                <h4 class="text-xs font-extrabold text-slate-800 dark:text-slate-200">Supervisión y Atribución Comercial:</h4>
                <span class="text-[10px] px-2 py-0.5 rounded-full bg-indigo-50 dark:bg-indigo-950 text-indigo-600 dark:text-indigo-400 font-bold border border-indigo-200 dark:border-indigo-800">
                    order:reassign_customer
                </span>
            </div>
            <div class="flex flex-wrap gap-2">
                <button type="button" id="btn-open-reassign-modal" onclick="openReassignModal()" class="inline-flex items-center space-x-1.5 px-3.5 py-1.5 bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-xs rounded-xl transition shadow-sm">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"/></svg>
                    <span>Reasignar cliente</span>
                </button>
            </div>
        </div>
        @endif
    </div>
</div>

@if($canReassignCustomer)
<!-- MODAL DE REASIGNACIÓN COMERCIAL DE CLIENTE (PAQUETE 03.1) -->
<div id="modal-reassign-customer" class="hidden fixed inset-0 bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4 z-50">
    <div class="bg-white dark:bg-[#111827] border border-slate-200 dark:border-slate-800 w-full max-w-lg rounded-2xl p-6 space-y-5 shadow-2xl">
        <!-- HEADER -->
        <div class="flex justify-between items-center border-b border-slate-100 dark:border-slate-800 pb-3">
            <div class="flex items-center space-x-3">
                <div class="p-2.5 rounded-xl bg-indigo-50 dark:bg-indigo-950 text-indigo-600 dark:text-indigo-400 font-extrabold text-sm">
                    🔄
                </div>
                <div>
                    <h3 class="text-base font-extrabold text-slate-900 dark:text-white">Reasignar Cliente Comercial</h3>
                    <p id="reassign-modal-order-info" class="text-xs text-slate-400 font-medium"></p>
                </div>
            </div>
            <button type="button" onclick="closeReassignModal()" class="text-slate-400 hover:text-slate-600 dark:hover:text-white text-xl font-bold">&times;</button>
        </div>

        <!-- ALERTA DE ERROR -->
        <div id="reassign-alert-error" class="hidden p-3.5 bg-rose-50 dark:bg-rose-950/60 border border-rose-200 dark:border-rose-800 rounded-xl text-xs text-rose-700 dark:text-rose-300 space-y-2">
            <div class="flex items-center space-x-2 font-bold">
                <svg class="w-4 h-4 text-rose-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                <span id="reassign-error-title">Error en la reasignación</span>
            </div>
            <p id="reassign-error-message" class="text-[11px]"></p>
            <div id="reassign-conflict-actions" class="hidden pt-1">
                <button type="button" onclick="handleConflictReload()" class="px-3 py-1 bg-rose-600 hover:bg-rose-700 text-white rounded-lg text-[11px] font-bold transition shadow-sm">
                    🔄 Recargar Pedido Actualizado
                </button>
            </div>
        </div>

        <!-- ALERTA DE ÉXITO -->
        <div id="reassign-alert-success" class="hidden p-3 bg-emerald-50 dark:bg-emerald-950/60 border border-emerald-200 dark:border-emerald-800 rounded-xl text-xs text-emerald-700 dark:text-emerald-300 flex items-center space-x-2">
            <svg class="w-4 h-4 text-emerald-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
            <span id="reassign-success-message" class="font-bold">Cliente reasignado exitosamente.</span>
        </div>

        <!-- SECCIÓN DE CLIENTE ACTUAL -->
        <div class="bg-slate-50 dark:bg-slate-900/50 p-3.5 rounded-xl border border-slate-200 dark:border-slate-800 space-y-1">
            <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Atribución Actual</span>
            <div class="flex items-center justify-between">
                <div>
                    <p id="reassign-current-customer-name" class="text-xs font-extrabold text-slate-900 dark:text-white"></p>
                    <p id="reassign-current-customer-phone" class="text-[11px] text-slate-500 font-mono"></p>
                </div>
                <span id="reassign-current-customer-badge" class="text-[10px] px-2 py-0.5 rounded-full font-bold"></span>
            </div>
        </div>

        <!-- MODO DE REASIGNACIÓN -->
        <div class="space-y-2">
            <label class="text-xs font-bold text-slate-700 dark:text-slate-300">Tipo de Reasignación:</label>
            <div class="grid grid-cols-2 gap-2 text-xs">
                <label class="flex items-center space-x-2 p-2.5 rounded-xl border border-slate-200 dark:border-slate-800 cursor-pointer hover:bg-slate-50 dark:hover:bg-slate-900/40">
                    <input type="radio" name="reassign_mode" value="link" checked onchange="toggleReassignMode('link')" class="text-indigo-600 focus:ring-indigo-500">
                    <span class="font-bold text-slate-800 dark:text-slate-200">Vincular a Cliente</span>
                </label>
                <label class="flex items-center space-x-2 p-2.5 rounded-xl border border-slate-200 dark:border-slate-800 cursor-pointer hover:bg-slate-50 dark:hover:bg-slate-900/40">
                    <input type="radio" name="reassign_mode" value="unlink" onchange="toggleReassignMode('unlink')" class="text-indigo-600 focus:ring-indigo-500">
                    <span class="font-bold text-slate-800 dark:text-slate-200">Desvincular (GUEST)</span>
                </label>
            </div>
        </div>

        <!-- BÚSQUEDA Y SELECCIÓN DE CLIENTE (VISIBLE CUANDO MODE === 'link') -->
        <div id="reassign-link-section" class="space-y-3">
            <label class="text-xs font-bold text-slate-700 dark:text-slate-300">Buscar Cliente en el CRM (Mismo Tenant):</label>
            <div class="flex space-x-2">
                <input type="text" id="reassign-search-input" placeholder="Buscar por nombre, correo o teléfono..." onkeyup="if(event.key === 'Enter') searchCustomersForReassignment()" class="flex-1 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl px-3 py-1.5 text-xs text-slate-800 dark:text-slate-200 outline-none focus:ring-2 focus:ring-indigo-500">
                <button type="button" onclick="searchCustomersForReassignment()" class="px-3 py-1.5 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl text-xs font-bold transition">
                    Buscar
                </button>
            </div>

            <!-- RESULTADOS DE BÚSQUEDA -->
            <div id="reassign-search-results" class="max-h-36 overflow-y-auto space-y-1 rounded-xl border border-slate-200 dark:border-slate-800 p-1 hidden">
            </div>

            <!-- CLIENTE NUEVO SELECCIONADO -->
            <div id="reassign-selected-customer-card" class="hidden p-3 bg-indigo-50/60 dark:bg-indigo-950/40 border border-indigo-200 dark:border-indigo-800 rounded-xl">
                <div class="flex justify-between items-center">
                    <div>
                        <span class="text-[10px] font-bold text-indigo-500 uppercase tracking-wider">Cliente Seleccionado</span>
                        <p id="reassign-selected-customer-name" class="text-xs font-extrabold text-slate-900 dark:text-white"></p>
                        <p id="reassign-selected-customer-meta" class="text-[11px] text-slate-500 font-mono"></p>
                    </div>
                    <button type="button" onclick="clearSelectedReassignCustomer()" class="text-slate-400 hover:text-rose-600 text-xs font-bold">&times; Quitar</button>
                </div>
            </div>
        </div>

        <!-- ADVERTENCIA DE DESVINCULACIÓN (VISIBLE CUANDO MODE === 'unlink') -->
        <div id="reassign-unlink-section" class="hidden p-3.5 bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-800 rounded-xl text-xs text-amber-800 dark:text-amber-200 space-y-1">
            <span class="font-extrabold text-amber-900 dark:text-amber-100 flex items-center space-x-1">
                <span>⚠️ Desvinculación Explícita a GUEST</span>
            </span>
            <p class="text-[11px]">La orden quedará desvinculada de cualquier cliente registrado (atribución comercial GUEST). Se enviará el parámetro obligatorio <code class="bg-amber-100 dark:bg-amber-900/60 px-1 py-0.5 rounded font-mono text-[10px]">allow_unlink: true</code>.</p>
        </div>

        <!-- MOTIVO OBLIGATORIO (MÍNIMO 5 CARACTERES TRAS TRIM) -->
        <div class="space-y-1.5">
            <div class="flex justify-between items-center">
                <label for="reassign-reason" class="text-xs font-bold text-slate-700 dark:text-slate-300">
                    Motivo de la reasignación <span class="text-rose-500">*</span>
                </label>
                <span id="reassign-char-count" class="text-[10px] text-slate-400 font-mono">0 / mín. 5</span>
            </div>
            <textarea id="reassign-reason" rows="2" oninput="validateReassignForm()" placeholder="Explique la causa comercial de la reasignación (mínimo 5 caracteres)..." class="w-full bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl p-2.5 text-xs text-slate-800 dark:text-slate-200 outline-none focus:ring-2 focus:ring-indigo-500"></textarea>
            <p id="reassign-reason-error" class="hidden text-[10px] text-rose-500 font-bold">El motivo debe tener al menos 5 caracteres válidos (sin contar espacios en blanco vacíos).</p>
        </div>

        <!-- PASO DE CONFIRMACIÓN PREVIA -->
        <div id="reassign-confirmation-box" class="hidden p-3.5 bg-slate-100 dark:bg-slate-900 border border-slate-300 dark:border-slate-700 rounded-xl text-xs space-y-2">
            <div class="font-extrabold text-slate-900 dark:text-white flex items-center space-x-1.5">
                <span>📋 Resumen de la Operación a Ejecutar:</span>
            </div>
            <div class="space-y-1 text-[11px] text-slate-600 dark:text-slate-400">
                <p>• <strong>Orden:</strong> <span id="reassign-confirm-order-num" class="font-mono text-slate-800 dark:text-slate-200"></span></p>
                <p>• <strong>Atribución Actual:</strong> <span id="reassign-confirm-current-cust" class="font-bold text-slate-800 dark:text-slate-200"></span></p>
                <p>• <strong>Nueva Atribución:</strong> <span id="reassign-confirm-new-cust" class="font-bold text-indigo-600 dark:text-indigo-400"></span></p>
                <p>• <strong>Precondición Concurrencia:</strong> <span id="reassign-confirm-expected-uuid" class="font-mono text-[10px] text-slate-500"></span></p>
                <p>• <strong>Motivo Auditado:</strong> <span id="reassign-confirm-reason" class="italic text-slate-800 dark:text-slate-200"></span></p>
            </div>
        </div>

        <!-- BOTONES DE ACCIÓN -->
        <div class="flex justify-end items-center space-x-2 pt-2 border-t border-slate-100 dark:border-slate-800">
            <button type="button" onclick="closeReassignModal()" class="px-4 py-2 bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-300 text-xs font-bold rounded-xl transition">
                Cancelar
            </button>
            <button type="button" id="btn-reassign-confirm-step" onclick="showReassignConfirmation()" disabled class="px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold rounded-xl transition shadow-sm disabled:opacity-40 disabled:cursor-not-allowed">
                Continuar a Confirmación ▶
            </button>
            <button type="button" id="btn-reassign-submit" onclick="executeReassignment()" class="hidden px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold rounded-xl transition shadow-sm">
                ✓ Confirmar y Ejecutar Reasignación
            </button>
        </div>
    </div>
</div>
@endif
    </div>
</div>
@endsection

@section('scripts')
<script>
    let activeTenantId = Number('{{ $tenantId ?? "" }}') || (window.activeTenantId ? Number(window.activeTenantId) : null);
    let operationsRequestSequence = 0;
    let currentDateFilter = 'TODAY';
    let currentLoadedOrders = [];
    let selectedOrder = null;
    let currentPage = 1;
    let pageSize = 10;

    function changePageSize(newSize) {
        pageSize = parseInt(newSize) || 10;
        currentPage = 1;
        renderOrdersTable(currentLoadedOrders);
    }

    document.addEventListener('DOMContentLoaded', () => {
        loadOperationsData();
        setInterval(loadOperationsData, 10000);
    });

    function clearOperationsUI() {
        currentLoadedOrders = [];
        const tbody = document.getElementById('orders-table-body');
        if (tbody) {
            tbody.innerHTML = `<tr><td colspan="7" class="py-8 text-center text-xs text-slate-400">Actualizando datos operativos...</td></tr>`;
        }
    }

    function setDateFilter(filterValue) {
        currentDateFilter = filterValue;
        const btnToday = document.getElementById('filter-btn-today');
        const btnAll = document.getElementById('filter-btn-all');

        if (filterValue === 'TODAY') {
            btnToday.className = "px-3 py-1.5 bg-blue-600 text-white rounded-xl text-xs font-extrabold transition shadow-sm";
            btnAll.className = "px-3 py-1.5 bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 hover:bg-slate-200 rounded-xl text-xs font-bold transition";
        } else if (filterValue === 'ALL') {
            btnAll.className = "px-3 py-1.5 bg-blue-600 text-white rounded-xl text-xs font-extrabold transition shadow-sm";
            btnToday.className = "px-3 py-1.5 bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 hover:bg-slate-200 rounded-xl text-xs font-bold transition";
        } else {
            btnToday.className = "px-3 py-1.5 bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 hover:bg-slate-200 rounded-xl text-xs font-bold transition";
            btnAll.className = "px-3 py-1.5 bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 hover:bg-slate-200 rounded-xl text-xs font-bold transition";
        }

        clearOperationsUI();
        loadOperationsData();
    }

    async function loadOperationsData() {
        if (!activeTenantId) return;
        const reqId = ++operationsRequestSequence;
        const correlationId = 'OP_REQ_' + Date.now() + '_' + reqId;

        try {
            const res = await fetch(`/api/v1/operations/data?tenant_id=${activeTenantId}&date_filter=${currentDateFilter}`, {
                headers: {
                    'X-Correlation-ID': correlationId
                }
            });

            if (!res.ok) {
                if (res.status === 403) {
                    console.error('P3.13-10: Acceso denegado al Tenant ID', activeTenantId);
                }
                return;
            }

            const data = await res.json();

            // P3.13-10: Anti-Stale check mediante request_sequence
            if (reqId !== operationsRequestSequence) {
                console.log('P3.13-10: Descartando respuesta stale de petición', reqId, 'actual:', operationsRequestSequence);
                return;
            }

            currentLoadedOrders = data.orders || [];

            document.getElementById('alert-attention-count').innerText = data.alerts.attention_required || 0;
            document.getElementById('alert-payments-count').innerText = data.alerts.pending_payments || 0;
            document.getElementById('alert-deliveries-count').innerText = data.alerts.ready_deliveries || 0;

            renderDeliveryBoard(data.delivery_board || {});
            renderOrdersTable(currentLoadedOrders);

        } catch (err) {
            console.error('Error cargando datos operativos:', err);
        }
    }

    function renderDeliveryBoard(boardData) {
        const grid = document.getElementById('delivery-board-grid');
        const badge = document.getElementById('active-zones-badge');
        const zones = Object.keys(boardData);

        badge.innerText = `${zones.length} Zonas Activas`;

        if (zones.length === 0) {
            grid.innerHTML = `
                <div class="col-span-3 text-center py-6 text-xs text-slate-400">
                    No hay pedidos de delivery registrados para esta fecha (${currentDateFilter === 'TODAY' ? 'Hoy' : currentDateFilter}).
                </div>
            `;
            return;
        }

        grid.innerHTML = zones.map(zoneName => {
            const items = boardData[zoneName];
            return `
                <div class="bg-slate-50 dark:bg-slate-900/50 p-4 rounded-xl border border-slate-200 dark:border-slate-800 space-y-3">
                    <div class="flex justify-between items-center border-b border-slate-200 dark:border-slate-800 pb-2">
                        <span class="font-extrabold text-xs text-slate-900 dark:text-white uppercase tracking-wider">${zoneName}</span>
                        <span class="text-[10px] bg-blue-50 dark:bg-blue-950 text-blue-600 dark:text-blue-400 px-2 py-0.5 rounded-full font-bold">${items.length} pedidos</span>
                    </div>
                    <div class="space-y-2 max-h-48 overflow-y-auto pr-1">
                        ${items.map(o => `
                            <div onclick="openOrderModal(${o.id})" class="p-2.5 bg-white dark:bg-slate-900 rounded-lg border border-slate-200 dark:border-slate-800 text-xs flex justify-between items-center cursor-pointer hover:border-blue-500 hover:shadow-md transition">
                                <div>
                                    <span class="font-bold text-slate-800 dark:text-slate-200">${o.order_number}</span>
                                    <p class="text-[10px] text-slate-400 truncate max-w-[120px]">${o.customer_name || 'Cliente'}</p>
                                </div>
                                <span class="font-extrabold text-emerald-600 dark:text-emerald-400">S/ ${parseFloat(o.total_amount).toFixed(2)}</span>
                            </div>
                        `).join('')}
                    </div>
                </div>
            `;
        }).join('');
    }

    function renderOrdersTable(orders) {
        const tbody = document.getElementById('orders-table-body');
        if (!orders || orders.length === 0) {
            tbody.innerHTML = `<tr><td colspan="7" class="py-8 text-center text-xs text-slate-400">No hay pedidos registrados para la fecha seleccionada.</td></tr>`;
            document.getElementById('pagination-info').innerText = 'Mostrando 0 - 0 de 0 pedidos';
            document.getElementById('btn-prev-page').disabled = true;
            document.getElementById('btn-next-page').disabled = true;
            document.getElementById('page-num-display').innerText = 'Página 1 de 1';
            return;
        }

        const totalOrders = orders.length;
        const totalPages = Math.ceil(totalOrders / pageSize) || 1;
        if (currentPage > totalPages) currentPage = totalPages;
        if (currentPage < 1) currentPage = 1;

        const startIndex = (currentPage - 1) * pageSize;
        const endIndex = Math.min(startIndex + pageSize, totalOrders);
        const paginatedOrders = orders.slice(startIndex, endIndex);

        tbody.innerHTML = paginatedOrders.map(o => `
            <tr onclick="openOrderModal(${o.id})" class="hover:bg-slate-50 dark:hover:bg-slate-900/40 transition cursor-pointer">
                <td class="py-3 px-4 font-bold text-slate-900 dark:text-white">${o.order_number}</td>
                <td class="py-3 px-4">
                    <div class="flex items-center space-x-1.5">
                        <p class="font-bold text-slate-800 dark:text-slate-200 text-xs">${o.customer_registered_name || o.customer_name || 'Cliente WhatsApp'}</p>
                        <span class="text-[9px] px-1.5 py-0.2 rounded font-extrabold ${o.customer_uuid ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-950 dark:text-emerald-300 border border-emerald-300 dark:border-emerald-800' : 'bg-slate-100 text-slate-500 dark:bg-slate-800 dark:text-slate-400 border border-slate-300 dark:border-slate-700'}">${o.customer_uuid ? 'VINCULADO' : 'GUEST'}</span>
                    </div>
                    <p class="text-[10px] text-slate-400 font-mono">${o.customer_phone || ''}</p>
                </td>
                <td class="py-3 px-4">
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-blue-50 dark:bg-blue-950 text-blue-600 dark:text-blue-400 border border-blue-200 dark:border-blue-800">
                        ${o.channel}
                    </span>
                </td>
                <td class="py-3 px-4 font-bold text-emerald-600 dark:text-emerald-400">S/ ${parseFloat(o.total_amount).toFixed(2)}</td>
                <td class="py-3 px-4">
                    <span class="px-2 py-0.5 rounded-md text-[10px] font-bold ${o.payment_status === 'PAID' ? 'bg-emerald-50 dark:bg-emerald-950 text-emerald-600 dark:text-emerald-400 border border-emerald-200 dark:border-emerald-800' : 'bg-amber-50 dark:bg-amber-950 text-amber-600 dark:text-amber-400 border border-amber-200 dark:border-amber-800'}">
                        ${o.payment_status}
                    </span>
                </td>
                <td class="py-3 px-4">
                    <span class="px-2 py-0.5 rounded-md text-[10px] font-bold ${(o.status === 'CANCELLED' || o.fulfillment_status === 'CANCELLED') ? 'bg-rose-50 dark:bg-rose-950 text-rose-600 dark:text-rose-400 border border-rose-200 dark:border-rose-800' : 'bg-purple-50 dark:bg-purple-950 text-purple-600 dark:text-purple-400 border border-purple-200 dark:border-purple-800'}">
                        ${(o.status === 'CANCELLED' || o.fulfillment_status === 'CANCELLED') ? 'CANCELLED' : o.fulfillment_status}
                    </span>
                </td>
                <td class="py-3 px-4">
                    <span class="px-2 py-0.5 rounded-md text-[10px] font-bold ${o.attention_status === 'HUMAN_REQUIRED' ? 'bg-red-50 dark:bg-red-950 text-red-600 dark:text-red-400 border border-red-200 dark:border-red-800' : 'bg-blue-50 dark:bg-blue-950 text-blue-600 dark:text-blue-400 border border-blue-200 dark:border-blue-800'}">
                        ${o.attention_status}
                    </span>
                </td>
            </tr>
        `).join('');

        document.getElementById('pagination-info').innerText = `Mostrando ${startIndex + 1} - ${endIndex} de ${totalOrders} pedidos`;
        document.getElementById('btn-prev-page').disabled = (currentPage <= 1);
        document.getElementById('btn-next-page').disabled = (currentPage >= totalPages);
        document.getElementById('page-num-display').innerText = `Página ${currentPage} de ${totalPages}`;
    }

    function changePage(direction) {
        currentPage += direction;
        renderOrdersTable(currentLoadedOrders);
    }

    function openOrderModal(orderId) {
        selectedOrder = currentLoadedOrders.find(o => o.id == orderId);
        if (!selectedOrder) return;

        document.getElementById('modal-order-num').innerText = selectedOrder.order_number || ('Pedido #' + selectedOrder.id);
        document.getElementById('modal-order-date').innerText = 'Registrado: ' + (selectedOrder.created_at || 'Reciente');
        
        const isLinked = !!selectedOrder.customer_uuid;
        const displayName = isLinked
            ? (selectedOrder.customer_registered_name || selectedOrder.customer_name || 'Cliente Vinculado')
            : (selectedOrder.customer_name ? `${selectedOrder.customer_name} (GUEST)` : 'GUEST (Sin vincular)');

        document.getElementById('modal-order-customer').innerText = displayName;
        document.getElementById('modal-order-phone').innerText = 'WhatsApp: ' + (selectedOrder.customer_phone || 'S/N');

        const custBadgeEl = document.getElementById('modal-order-customer-type-badge');
        if (custBadgeEl) {
            custBadgeEl.innerText = isLinked ? 'VINCULADO' : 'GUEST';
            custBadgeEl.className = isLinked
                ? 'text-[9px] px-1.5 py-0.5 rounded font-extrabold uppercase bg-emerald-100 text-emerald-700 dark:bg-emerald-950 dark:text-emerald-300 border border-emerald-300 dark:border-emerald-800'
                : 'text-[9px] px-1.5 py-0.5 rounded font-extrabold uppercase bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-400 border border-slate-300 dark:border-slate-700';
        }

        const custUuidEl = document.getElementById('modal-order-customer-uuid');
        if (custUuidEl) {
            if (isLinked) {
                custUuidEl.innerText = 'UUID: ' + selectedOrder.customer_uuid;
                custUuidEl.classList.remove('hidden');
            } else {
                custUuidEl.innerText = '';
                custUuidEl.classList.add('hidden');
            }
        }

        document.getElementById('modal-order-address').innerText = selectedOrder.delivery_address || 'Dirección de Delivery Registrada';
        document.getElementById('modal-order-zone').innerText = 'Zona de Reparto: ' + (selectedOrder.delivery_zone || 'General');
        document.getElementById('modal-order-total').innerText = 'S/ ' + parseFloat(selectedOrder.total_amount || 0).toFixed(2);

        document.getElementById('modal-order-payment-status').innerHTML = `
            <span class="px-2 py-1 rounded-md text-xs font-extrabold ${selectedOrder.payment_status === 'PAID' ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-700'}">
                ${selectedOrder.payment_status === 'PAID' ? '✓ PAGADO (VERIFICADO)' : '⏳ PENDIENTE DE PAGO'}
            </span>
        `;

        document.getElementById('modal-order-fulfillment-status').innerHTML = `
            <span class="px-2 py-1 rounded-md text-xs font-extrabold bg-blue-100 text-blue-700">
                ${selectedOrder.fulfillment_status || 'PENDIENTE'}
            </span>
        `;

        document.getElementById('modal-order-details').classList.remove('hidden');
    }

    function closeOrderModal() {
        document.getElementById('modal-order-details').classList.add('hidden');
    }

    async function updateSelectedOrderStatus(newStatus) {
        if (!selectedOrder) return;
        try {
            await fetch(`/api/v1/operations/orders/${selectedOrder.id}/status`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                body: JSON.stringify({ status: newStatus })
            });
            closeOrderModal();
            loadOperationsData();
        } catch (e) {
            console.error('Error actualizando pedido:', e);
        }
    }

    // =========================================================================
    // PAQUETE 03.1: GESTIÓN DE REASIGNACIÓN COMERCIAL DE CLIENTES
    // =========================================================================
    let reassignTargetCustomer = null;

    function openReassignModal() {
        if (!selectedOrder) return;

        // Reset UI alerts
        hideReassignAlerts();
        resetConfirmationStep();

        // Header info
        document.getElementById('reassign-modal-order-info').innerText = `${selectedOrder.order_number} (UUID: ${selectedOrder.uuid})`;

        // Current attribution display
        const isLinked = !!selectedOrder.customer_uuid;
        const currentName = isLinked
            ? (selectedOrder.customer_registered_name || selectedOrder.customer_name || 'Cliente Vinculado')
            : (selectedOrder.customer_name ? `${selectedOrder.customer_name} (GUEST)` : 'GUEST (Sin vincular)');

        document.getElementById('reassign-current-customer-name').innerText = currentName;
        document.getElementById('reassign-current-customer-phone').innerText = selectedOrder.customer_phone ? ('Tel: ' + selectedOrder.customer_phone) : 'Sin teléfono registrado';

        const currentBadge = document.getElementById('reassign-current-customer-badge');
        currentBadge.innerText = isLinked ? 'VINCULADO' : 'GUEST';
        currentBadge.className = isLinked
            ? 'text-[10px] px-2 py-0.5 rounded-full font-bold bg-emerald-100 text-emerald-700 dark:bg-emerald-950 dark:text-emerald-300 border border-emerald-300 dark:border-emerald-800'
            : 'text-[10px] px-2 py-0.5 rounded-full font-bold bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-400 border border-slate-300 dark:border-slate-700';

        // Default mode: link
        const linkRadio = document.querySelector('input[name="reassign_mode"][value="link"]');
        if (linkRadio) linkRadio.checked = true;
        toggleReassignMode('link');

        // Clear target customer & search
        clearSelectedReassignCustomer();
        document.getElementById('reassign-search-input').value = '';
        document.getElementById('reassign-search-results').classList.add('hidden');
        document.getElementById('reassign-search-results').innerHTML = '';

        // Clear reason
        document.getElementById('reassign-reason').value = '';
        document.getElementById('reassign-char-count').innerText = '0 / mín. 5';
        document.getElementById('reassign-reason-error').classList.add('hidden');

        validateReassignForm();

        const modal = document.getElementById('modal-reassign-customer');
        if (modal) modal.classList.remove('hidden');
    }

    function closeReassignModal() {
        const modal = document.getElementById('modal-reassign-customer');
        if (modal) modal.classList.add('hidden');
        hideReassignAlerts();
    }

    function toggleReassignMode(mode) {
        const linkSection = document.getElementById('reassign-link-section');
        const unlinkSection = document.getElementById('reassign-unlink-section');

        if (mode === 'unlink') {
            if (linkSection) linkSection.classList.add('hidden');
            if (unlinkSection) unlinkSection.classList.remove('hidden');
            reassignTargetCustomer = null;
        } else {
            if (linkSection) linkSection.classList.remove('hidden');
            if (unlinkSection) unlinkSection.classList.add('hidden');
        }

        resetConfirmationStep();
        validateReassignForm();
    }

    async function searchCustomersForReassignment() {
        const queryInput = document.getElementById('reassign-search-input');
        const query = (queryInput ? queryInput.value : '').trim();
        const resultsContainer = document.getElementById('reassign-search-results');

        if (!resultsContainer) return;

        resultsContainer.innerHTML = '<p class="text-[11px] text-slate-400 p-2 text-center">Buscando clientes en el CRM...</p>';
        resultsContainer.classList.remove('hidden');

        try {
            const res = await fetch(`/api/v1/crm/customers?tenant_id=${activeTenantId}&search=${encodeURIComponent(query)}`, {
                headers: { 'Accept': 'application/json' }
            });

            if (!res.ok) {
                resultsContainer.innerHTML = '<p class="text-[11px] text-rose-500 p-2 text-center">Error al consultar el CRM.</p>';
                return;
            }

            const data = await res.json();
            const customers = data.customers || [];

            if (customers.length === 0) {
                resultsContainer.innerHTML = '<p class="text-[11px] text-slate-400 p-2 text-center">No se encontraron clientes registrados con ese criterio.</p>';
                return;
            }

            resultsContainer.innerHTML = customers.map(c => `
                <div onclick="selectReassignCustomer('${c.uuid}', '${escapeHtml(c.name || 'Sin Nombre')}', '${escapeHtml(c.phone || '')}', '${escapeHtml(c.email || '')}')" class="p-2 bg-white dark:bg-slate-900 rounded-lg border border-slate-200 dark:border-slate-800 hover:border-indigo-500 cursor-pointer transition flex justify-between items-center text-xs">
                    <div>
                        <p class="font-bold text-slate-800 dark:text-slate-200">${escapeHtml(c.name || 'Cliente')}</p>
                        <p class="text-[10px] text-slate-400 font-mono">${escapeHtml(c.phone || 'Sin tel')} ${c.email ? '• ' + escapeHtml(c.email) : ''}</p>
                    </div>
                    <span class="text-[9px] px-1.5 py-0.5 rounded bg-indigo-50 dark:bg-indigo-950 text-indigo-600 dark:text-indigo-400 font-bold">Seleccionar</span>
                </div>
            `).join('');

        } catch (err) {
            console.error('Error buscando clientes:', err);
            resultsContainer.innerHTML = '<p class="text-[11px] text-rose-500 p-2 text-center">Error de conexión con el servicio de clientes.</p>';
        }
    }

    function selectReassignCustomer(uuid, name, phone, email) {
        reassignTargetCustomer = { uuid, name, phone, email };

        const card = document.getElementById('reassign-selected-customer-card');
        const nameEl = document.getElementById('reassign-selected-customer-name');
        const metaEl = document.getElementById('reassign-selected-customer-meta');

        if (nameEl) nameEl.innerText = name;
        if (metaEl) metaEl.innerText = `${phone || 'Sin tel'} • UUID: ${uuid}`;
        if (card) card.classList.remove('hidden');

        const resultsContainer = document.getElementById('reassign-search-results');
        if (resultsContainer) resultsContainer.classList.add('hidden');

        resetConfirmationStep();
        validateReassignForm();
    }

    function clearSelectedReassignCustomer() {
        reassignTargetCustomer = null;
        const card = document.getElementById('reassign-selected-customer-card');
        if (card) card.classList.add('hidden');
        resetConfirmationStep();
        validateReassignForm();
    }

    function validateReassignForm() {
        const reasonInput = document.getElementById('reassign-reason');
        const reason = reasonInput ? reasonInput.value.trim() : '';
        const countEl = document.getElementById('reassign-char-count');
        const errorEl = document.getElementById('reassign-reason-error');
        const confirmStepBtn = document.getElementById('btn-reassign-confirm-step');

        if (countEl) countEl.innerText = `${reason.length} / mín. 5`;

        const isReasonValid = reason.length >= 5;
        if (errorEl) {
            if (reason.length > 0 && !isReasonValid) {
                errorEl.classList.remove('hidden');
            } else {
                errorEl.classList.add('hidden');
            }
        }

        const mode = document.querySelector('input[name="reassign_mode"]:checked')?.value || 'link';
        const isTargetValid = (mode === 'unlink') ? true : (reassignTargetCustomer !== null);

        const canProceed = isReasonValid && isTargetValid;
        if (confirmStepBtn) {
            confirmStepBtn.disabled = !canProceed;
        }

        return canProceed;
    }

    function resetConfirmationStep() {
        const confirmBox = document.getElementById('reassign-confirmation-box');
        const confirmStepBtn = document.getElementById('btn-reassign-confirm-step');
        const submitBtn = document.getElementById('btn-reassign-submit');

        if (confirmBox) confirmBox.classList.add('hidden');
        if (confirmStepBtn) confirmStepBtn.classList.remove('hidden');
        if (submitBtn) {
            submitBtn.classList.add('hidden');
            submitBtn.disabled = false;
            submitBtn.innerText = '✓ Confirmar y Ejecutar Reasignación';
        }
    }

    function showReassignConfirmation() {
        if (!validateReassignForm()) return;

        const mode = document.querySelector('input[name="reassign_mode"]:checked')?.value || 'link';
        const isUnlink = (mode === 'unlink');
        const reason = document.getElementById('reassign-reason').value.trim();

        const currentName = selectedOrder.customer_registered_name || selectedOrder.customer_name || 'GUEST';
        const newName = isUnlink ? 'GUEST (Desvinculado)' : (reassignTargetCustomer ? reassignTargetCustomer.name : 'No seleccionado');
        const expectedUuid = selectedOrder.customer_uuid || 'null (GUEST)';

        document.getElementById('reassign-confirm-order-num').innerText = `${selectedOrder.order_number} (${selectedOrder.uuid})`;
        document.getElementById('reassign-confirm-current-cust').innerText = currentName;
        document.getElementById('reassign-confirm-new-cust').innerText = newName;
        document.getElementById('reassign-confirm-expected-uuid').innerText = expectedUuid;
        document.getElementById('reassign-confirm-reason').innerText = `"${reason}"`;

        document.getElementById('reassign-confirmation-box').classList.remove('hidden');
        document.getElementById('btn-reassign-confirm-step').classList.add('hidden');
        document.getElementById('btn-reassign-submit').classList.remove('hidden');
    }

    async function executeReassignment() {
        if (!selectedOrder) return;
        if (!validateReassignForm()) return;

        const mode = document.querySelector('input[name="reassign_mode"]:checked')?.value || 'link';
        const isUnlink = (mode === 'unlink');
        const newCustUuid = isUnlink ? null : (reassignTargetCustomer ? reassignTargetCustomer.uuid : null);
        const expectedCustUuid = selectedOrder.customer_uuid || null;
        const reason = document.getElementById('reassign-reason').value.trim();

        const submitBtn = document.getElementById('btn-reassign-submit');
        if (submitBtn) {
            submitBtn.disabled = true;
            submitBtn.innerText = '⏳ Procesando reasignación...';
        }

        hideReassignAlerts();

        const payload = {
            customer_uuid: newCustUuid,
            expected_customer_uuid: expectedCustUuid,
            reason: reason,
            allow_unlink: isUnlink
        };

        try {
            const res = await fetch(`/api/v1/orders/${selectedOrder.uuid}/customer`, {
                method: 'PATCH',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: JSON.stringify(payload)
            });

            if (res.status === 200) {
                // Éxito
                const successAlert = document.getElementById('reassign-alert-success');
                if (successAlert) successAlert.classList.remove('hidden');

                // Actualizar modelo local de la orden en caliente
                selectedOrder.customer_uuid = newCustUuid;
                selectedOrder.customer_registered_name = isUnlink ? null : reassignTargetCustomer.name;
                if (isUnlink) {
                    selectedOrder.customer_name = (selectedOrder.customer_name ? selectedOrder.customer_name.replace(/\s*\(GUEST\)/i, '') : 'Cliente') + ' (GUEST)';
                } else {
                    selectedOrder.customer_name = reassignTargetCustomer.name;
                }

                // Refrescar modal de detalle abierto
                const isLinkedNow = !!newCustUuid;
                const modalCustEl = document.getElementById('modal-order-customer');
                if (modalCustEl) modalCustEl.innerText = selectedOrder.customer_name;

                const custBadgeEl = document.getElementById('modal-order-customer-type-badge');
                if (custBadgeEl) {
                    custBadgeEl.innerText = isLinkedNow ? 'VINCULADO' : 'GUEST';
                    custBadgeEl.className = isLinkedNow
                        ? 'text-[9px] px-1.5 py-0.5 rounded font-extrabold uppercase bg-emerald-100 text-emerald-700 dark:bg-emerald-950 dark:text-emerald-300 border border-emerald-300 dark:border-emerald-800'
                        : 'text-[9px] px-1.5 py-0.5 rounded font-extrabold uppercase bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-400 border border-slate-300 dark:border-slate-700';
                }

                const custUuidEl = document.getElementById('modal-order-customer-uuid');
                if (custUuidEl) {
                    if (isLinkedNow) {
                        custUuidEl.innerText = 'UUID: ' + newCustUuid;
                        custUuidEl.classList.remove('hidden');
                    } else {
                        custUuidEl.innerText = '';
                        custUuidEl.classList.add('hidden');
                    }
                }

                // Actualizar en array de pedidos en vivo y re-renderizar tabla sin recargar página
                const idx = currentLoadedOrders.findIndex(o => o.id === selectedOrder.id);
                if (idx !== -1) {
                    currentLoadedOrders[idx] = { ...selectedOrder };
                    renderOrdersTable(currentLoadedOrders);
                }

                // Cerrar modal de reasignación tras breve pausa y refrescar datos
                setTimeout(() => {
                    closeReassignModal();
                    loadOperationsData();
                }, 1200);

            } else if (res.status === 401) {
                showReassignError('Sesión Expirada', 'Su sesión ha expirado o no está autenticado. Por favor vuelva a iniciar sesión.');
                if (submitBtn) { submitBtn.disabled = false; submitBtn.innerText = '✓ Confirmar y Ejecutar Reasignación'; }

            } else if (res.status === 403) {
                showReassignError('Acceso Denegado (403)', 'No posee autorización efectiva para reasignar clientes en esta orden. Se requiere el permiso [order:reassign_customer].');
                if (submitBtn) { submitBtn.disabled = false; submitBtn.innerText = '✓ Confirmar y Ejecutar Reasignación'; }

            } else if (res.status === 404) {
                showReassignError('Recurso No Encontrado (404)', 'La orden o el cliente especificado no existe o no pertenece a este tenant.');
                if (submitBtn) { submitBtn.disabled = false; submitBtn.innerText = '✓ Confirmar y Ejecutar Reasignación'; }

            } else if (res.status === 409) {
                // Conflicto de Concurrencia - Exigir recarga y reconfirmación. NO auto-reintentar.
                const errData = await res.json().catch(() => ({}));
                const conflictMsg = errData.message || 'Otro operador modificó la atribución de este pedido mientras editaba.';
                showReassignError('Conflicto de Concurrencia (409)', `${conflictMsg} Por favor recargue la orden y confirme nuevamente.`);
                document.getElementById('reassign-conflict-actions').classList.remove('hidden');
                // Mantener botón deshabilitado para evitar reintentos obsoletos
                if (submitBtn) { submitBtn.disabled = true; submitBtn.innerText = '⚠️ Concurrencia Detectada (Recargue Orden)'; }

            } else if (res.status === 422) {
                const errData = await res.json().catch(() => ({}));
                let msg = errData.message || 'Datos de reasignación no válidos.';
                if (errData.errors) {
                    const errorList = Object.values(errData.errors).flat().join(' ');
                    if (errorList) msg += ' ' + errorList;
                }
                showReassignError('Validación Rechazada (422)', msg);
                if (submitBtn) { submitBtn.disabled = false; submitBtn.innerText = '✓ Confirmar y Ejecutar Reasignación'; }

            } else {
                const errData = await res.json().catch(() => ({}));
                showReassignError(`Error del Servidor (${res.status})`, errData.message || 'Ocurrió un error inesperado al procesar la reasignación.');
                if (submitBtn) { submitBtn.disabled = false; submitBtn.innerText = '✓ Confirmar y Ejecutar Reasignación'; }
            }

        } catch (err) {
            console.error('Error al ejecutar reasignación:', err);
            showReassignError('Error de Conexión', 'No se pudo comunicar con el servidor para reasignar la orden.');
            if (submitBtn) { submitBtn.disabled = false; submitBtn.innerText = '✓ Confirmar y Ejecutar Reasignación'; }
        }
    }

    async function handleConflictReload() {
        await loadOperationsData();
        if (selectedOrder) {
            const reloaded = currentLoadedOrders.find(o => o.id === selectedOrder.id);
            if (reloaded) {
                selectedOrder = reloaded;
                openOrderModal(selectedOrder.id);
                openReassignModal();
            } else {
                closeReassignModal();
                closeOrderModal();
            }
        }
    }

    function showReassignError(title, message) {
        const errorAlert = document.getElementById('reassign-alert-error');
        const titleEl = document.getElementById('reassign-error-title');
        const msgEl = document.getElementById('reassign-error-message');

        if (titleEl) titleEl.innerText = title;
        if (msgEl) msgEl.innerText = message;
        if (errorAlert) errorAlert.classList.remove('hidden');
    }

    function hideReassignAlerts() {
        const errorAlert = document.getElementById('reassign-alert-error');
        const successAlert = document.getElementById('reassign-alert-success');
        const conflictActions = document.getElementById('reassign-conflict-actions');

        if (errorAlert) errorAlert.classList.add('hidden');
        if (successAlert) successAlert.classList.add('hidden');
        if (conflictActions) conflictActions.classList.add('hidden');
    }

    function escapeHtml(str) {
        if (!str) return '';
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }
</script>
@endsection
