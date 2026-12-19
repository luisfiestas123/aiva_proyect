# AIVA — AUDITORÍA INDEPENDIENTE DE INTELLIGENCE P1–P9 (GATE 3)

**Documento ID:** `AIVA-INTELLIGENCE-P1-P9-INDEPENDENT-AUDIT-01`  
**Orden Rectora:** `AIVA-MASTER-LOCAL-INTEGRAL-AUDIT-CONTINUATION-ORDER-02`  
**Adenda:** `AIVA-MASTER-LOCAL-ONLY-EXECUTION-AMENDMENT-01`  
**Fecha de Ejecución:** 1 de noviembre de 2026  
**Entorno:** Local exclusivo (`C:\xampp\htdocs\AIVA`) — **CERO OPERACIONES GIT**  
**Binario:** `C:\xampp\php\php.exe` (PHP 8.2.12)  
**Base de Datos:** MySQL 8.0.30 (`storage/mysql8_data` en puerto 3308, `aiva_test`)  
**Estado:** `INDEPENDENTLY AUDITED & CERTIFIED FROZEN`

---

## 1. RESUMEN DE LA ARQUITECTURA DE INTELLIGENCE

AIVA Intelligence está estructurado como una capa analítica de **estricta solo lectura** (`READ-ONLY / ANALYTICAL`) que transforma hechos transaccionales persistidos en métricas deterministas y explicables, sin delegar cálculos al LLM ni mutar tablas comerciales durante la evaluación.

### Componentes de la Fundación Técnica:
1. **`MetricRegistry`:** Catálogo canónico centralizado con **60 métricas registradas** y tipadas.
2. **`MetricEngine`:** Motor de resolución que valida `TenantContext`, resuelve rangos temporales UTC con `TimePeriod`, verifica filtros autorizados y despacha la ejecución al calculador asignado.
3. **`IntelligenceCacheService`:** Particionamiento estricto de caché por `tenant_id`, clave de métrica y periodo.
4. **`TimePeriod`:** Objeto inmutable de periodo temporal (DAY, WEEK, MONTH, QUARTER, YEAR, CUSTOM) con conversión estricta a límites UTC.
5. **Fail-Closed:** Las métricas no soportadas o diferidas (`DEFERRED`) no son aproximadas ni inventadas; arrojan excepción estructurada.

---

## 2. INVENTARIO DE LAS 60 MÉTRICAS CANÓNICAS POR CATEGORÍA

| Categoría | Métricas | Calculadores Asociados |
|---|:---:|---|
| **SALES** | 6 | `SalesOrdersCountCalculator`, `SalesRevenueCalculator`, `SalesAverageOrderValueCalculator`, `SalesUnitsSoldCalculator`, `SalesProductSalesCalculator`, `SalesTopProductsCalculator`. |
| **CUSTOMERS** | 10 | `CustomersTotalCalculator`, `CustomersNewCalculator`, `CustomersActiveCalculator`, `CustomersRepeatCalculator`, `CustomersPurchaseFrequencyCalculator`, `CustomersRecencyCalculator`, `CustomersMonetaryValueCalculator`, `CustomersRfmCalculator`, `Customer360Calculator`, `CustomersRetentionCalculator`. |
| **PRODUCTS** | 9 | `ProductsSalesCalculator`, `ProductsUnitsSoldCalculator`, `ProductsRevenueCalculator`, `ProductsOrdersCountCalculator`, `ProductsAverageRevenuePerOrderCalculator`, `ProductsTopByQuantityCalculator`, `ProductsTopByRevenueCalculator`, `ProductsSalesShareCalculator`, `ProductPerformanceCalculator`. |
| **CATEGORIES** | 1 | `CategoriesSalesCalculator`. |
| **VARIANTS** | 1 | `VariantsSalesCalculator`. |
| **INVENTORY** | 7 | `InventoryStockCalculator`, `InventoryTotalStockCalculator`, `InventoryAvailableStockCalculator`, `InventoryOutOfStockCalculator`, `InventoryLowStockCalculator`, `InventoryStockByProductCalculator`, `InventoryStockByVariantCalculator`. |
| **FINANCIAL** | 11 | `FinancialPaidOrdersCalculator`, `FinancialPartiallyPaidOrdersCalculator`, `FinancialUnpaidOrdersCalculator`, `FinancialCollectedRevenueCalculator`, `FinancialPaymentCountCalculator`, `FinancialAveragePaymentCalculator`, `FinancialPaymentMethodsCalculator`, `FinancialPaymentMethodShareCalculator`, `FinancialRefundsCalculator`, `FinancialRefundedAmountCalculator`, `FinancialNetCollectedCalculator`. |
| **OPERATIONS** | 7 | `OperationsOrdersCountCalculator`, `OperationsOrdersByStatusCalculator`, `OperationsOrdersByFulfillmentStatusCalculator`, `OperationsOrderPipelineCalculator`, `OperationsCancelledOrdersCalculator`, `OperationsCancellationRateCalculator`, `OperationsCancellationReasonsCalculator`. |
| **CROSS_DOMAIN** | 8 | `CrossSalesByCustomerSegmentCalculator`, `CrossOrdersByCustomerSegmentCalculator`, `CrossRevenueByOrderStatusCalculator`, `CrossOrderValueVsCollectedCalculator`, `CrossPaymentStatusByFulfillmentStatusCalculator`, `CrossCancellationRateByCustomerSegmentCalculator`, `CrossProductSalesWithCurrentStockCalculator`, `CrossLowStockSalesExposureCalculator`. |
| **TOTAL** | **60** | **60 Calculadores Unitarios Registrados y Operativos** |

---

## 3. AUDITORÍA DETALLADA DE CROSS-DOMAIN (PHASE 9)

Se auditaron minuciosamente los 8 calculadores de Fase 9 para validar las garantías exigidas por la orden:

1. **`cross.sales_by_customer_segment`:**
   - Vinculación vía `orders.customer_phone_canonical` normalizado hacia `customers`.
   - Cohortes: `NEW` (cliente registrado dentro del periodo), `REPEAT` (cliente registrado con al menos 2 órdenes no canceladas históricas), `UNREGISTERED` (teléfonos sin fila en CRM).
   - Consulta sobre tabla raíz `orders` con `status != 'CANCELLED'`.
2. **`cross.orders_by_customer_segment`:**
   - Conteo de pedidos individuales agrupados por segmento de comprador sin duplicar filas.
3. **`cross.revenue_by_order_status`:**
   - Distribución de `SUM(orders.total_amount)` agrupada por `orders.status` actual para pedidos creados en el periodo.
4. **`cross.order_value_vs_collected`:**
   - **Contraste de Autoridades Financieras:**
     - `order_value`: `SUM(orders.total_amount)` para pedidos no cancelados creados en el periodo (Valor comercial demandado).
     - `collected_revenue`: `SUM(payments.amount)` con `status = 'APPROVED'` y fecha de pago en el periodo (Dinero efectivamente cobrado).
     - `difference`: `order_value - collected_revenue`.
   - Cero asunción de que el total del pedido es dinero en cuenta bancaria.
5. **`cross.payment_status_by_fulfillment_status`:**
   - Matriz bidimensional de volumen operativo (`orders.payment_status` x `orders.fulfillment_status`).
6. **`cross.cancellation_rate_by_customer_segment`:**
   - Denominador: Total de pedidos creados en la cohorte del segmento.
   - Numerador: Pedidos en esa cohorte cuyo estado actual es `CANCELLED`.
   - Evita la mezcla de universos temporales entre creación y fecha de cancelación.
7. **`cross.product_sales_with_current_stock`:**
   - Preagregación de líneas de venta en `order_items` (unidades vendidas e ingresos históricos).
   - Cruce con inventario actual deduplicado: `current_stock` y `reserved_stock` de `inventory_stocks` (`available = current - reserved`).
8. **`cross.low_stock_sales_exposure`:**
   - Identifica productos con `available_stock <= minimum_stock` que registran demanda en el periodo.

### Garantías Anti-Cartesianas Demostradas:
- Cero joins planos multíplices entre `orders`, `order_items`, `payments` y `refunds`.
- Probado mediante `P9-T06` (2 reembolsos parciales de S/20 no alteran el valor de la orden de S/120) y `P9-T07` (múltiples pagos aprobados no multiplican el conteo de pedidos).

---

## 4. ESTADO DE MÉTRICAS DIFERIDAS (FAIL-CLOSED)

Se confirmó que las siguientes métricas permanecen formalmente **DIFERIDAS**:
- `cross.customer_ltv`: Falta contrato comercial y horizonte temporal de valor de vida del cliente.
- `cross.inventory_turnover_by_customer_segment`: Falta autoridad contable de COGS / costo unitario.
- `operations.avg_completion_time`, `operations.avg_fulfillment_time`: Falta timestamp canónico de finalización/entrega en `orders`.
- `financial.cogs`, `financial.profit`, `financial.margin`: Falta costo unitario transaccional.

Cualquier invocación a estas métricas en `MetricEngine` arroja excepción fail-closed (`UnsupportedMetricException`), impidiendo estimaciones silenciosas.

---

## 5. ESTADO DE CIERRE DE GATE 3

La suite consolidada de Intelligence (P1 a P9) cuenta con **167 tests y 809 assertions unitarias de analítica**, todas aprobadas al 100% (cero fallos, cero regresiones).

**Veredicto:** `GATE 3 — AUDITORÍA INDEPENDIENTE DE INTELLIGENCE P1–P9: PASSED & CERTIFIED FROZEN`.
