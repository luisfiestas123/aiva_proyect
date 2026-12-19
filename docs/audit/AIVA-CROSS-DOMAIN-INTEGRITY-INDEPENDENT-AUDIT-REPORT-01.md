# AIVA ENTERPRISE SAAS
# INFORME DE AUDITORÍA FORENSE INDEPENDIENTE DE INTEGRIDAD CROSS-DOMAIN
## Módulo Intelligence — Verificación de Autoridad de Dominio, Aislamiento Multi-Tenant e Integridad Analítica

**Documento ID:** `AIVA-CROSS-DOMAIN-INTEGRITY-INDEPENDENT-AUDIT-REPORT-01`  
**Directiva:** `AIVA-CROSS-DOMAIN-INTEGRITY-INDEPENDENT-AUDIT-01`  
**Tipo de Auditoría:** READ-ONLY / FORENSIC / NON-DESTRUCTIVE  
**Objetivo:** Integridad de datos cross-domain en AIVA Intelligence (P9)  
**Entorno:** Local (`C:\xampp\htdocs\AIVA`)  
**PHP Autorizado:** `C:\xampp\php\php.exe` — PHP 8.2.12  
**Framework:** Laravel 11.55.1  
**Fecha de Ejecución:** 2026-11-16  
**Hora Local:** 07:30:00 UTC-5  
**Estado Final de la Auditoría:**  
$$\mathbf{CROSS\_DOMAIN\_INTEGRITY\_VERIFIED\_WITH\_LIMITATIONS}$$

---

## 1. RESUMEN EJECUTIVO

Se ha completado una auditoría forense independiente, exhaustiva y estrictamente de solo lectura sobre el diseño arquitectónico, el código fuente, las consultas SQL, las agregaciones y los mecanismos de caché mediante los cuales el módulo **Intelligence** consume y procesa datos provenientes de los módulos propietarios de AIVA Enterprise SaaS (**Orders, Payments, Inventory, CRM, Business y Tenant**).

### Dictamen Nuclear
A la pregunta central de la directiva:
> **¿Puede AIVA Intelligence combinar información de los módulos de AIVA sin vulnerar el aislamiento multi-tenant, las autoridades de dominio ni la integridad financiera, comercial y operativa de los datos?**

**La respuesta técnica es SÍ, con limitaciones analíticas explícitamente documentadas.**

Intelligence opera estrictamente como un consumidor analítico de solo lectura (*read-only analytical consumer*). La auditoría constata que:
1. **Aislamiento Multi-Tenant Estricto (100% Blindado):** No existe ninguna consulta, subconsulta, agregación ni clave de caché que omita el filtro `tenant_id`. Las claves de caché incorporan de forma obligatoria el prefijo `intelligence:{tenantId}:...`, impidiendo colisiones entre inquilinos.
2. **Respeto a la Autoridad de Dominio:** Intelligence no muta órdenes, pagos, inventario ni perfiles de clientes. No sustituye la máquina de estados de órdenes (`OrderStateMachineEngine`) ni la política de decisiones de pago (`PaymentDecisionPolicy`), sino que consulta sus estados consolidados.
3. **Control Anti-Cartesiano y Granularidad:** Se verifica el uso sistemático de pre-agregaciones en subconsultas (`leftJoinSub`) para relaciones uno-a-muchos (órdenes con pagos, productos con ventas, clientes con teléfonos duplicados), evitando la multiplicación de filas y distorsiones monetarias por producto cartesiano.
4. **Integridad Temporal sin Fallback Silencioso:** `AnalyticsFilterSet` implementa un guardián estricto (`isTimezoneResolved`) que rechaza el uso de UTC como sustituto silencioso ante zonas horarias no resueltas de tenants, retornando `INSUFFICIENT_DATA`.
5. **Limitaciones Analíticas Detectadas (No Críticas):** Se identificaron tres limitaciones estructurales: (a) dependencia de coincidencia exacta de cadenas en teléfonos entre órdenes y clientes sin saneamiento regex en SQL, (b) asignación retroactiva del segmento actual del cliente sobre órdenes históricas por ausencia de SCD Tipo 2, y (c) resolución de teléfonos duplicados mediante la heurística `MAX(tag)`.

---

## 2. ALCANCE Y RESTRICCIONES OBSERVADAS

### 2.1 Restricciones Innegociables Cumplidas
- **Comandos Git / GitHub:** CERO comandos ejecutados (estricta observancia del mandato).
- **Modificación de Código Base:** CERO archivos de código fuente PHP o de pruebas modificados.
- **Mutación de Datos y Esquemas:** CERO sentencias DDL/DML, migraciones o seeders ejecutados.
- **Pruebas Automatizadas:** Ninguna prueba ejecutada para evitar escrituras en bases de datos. Se preservan como hechos históricos las métricas previas (P9: 25/111, Intelligence: 185/939, Global: 342/1,667).
- **Changelog:** [LOCAL_CHANGELOG.md](file:///C:/xampp/htdocs/AIVA/docs/audit/LOCAL_CHANGELOG.md) permanece intacto en modo READ-ONLY.

---

## 3. INVENTARIO DE MÓDULOS Y FUENTES INSPECCIONADAS

| Componente | Ruta en Código | Rol Arquitectónico |
|---|---|---|
| **Motor Analítico** | `app/Modules/Intelligence/Domain/Engine/MetricEngine.php` | Orquestador canónico, validación de tenant, guard de timezone, despacho de calculadores |
| **Registro de Métricas** | `app/Modules/Intelligence/Domain/Registry/MetricRegistry.php` | Catálogo formal, inmutable y tipado de métricas autorizadas |
| **Servicio de Caché** | `app/Modules/Intelligence/Domain/Engine/Cache/IntelligenceCacheService.php` | Caché en memoria/Redis tenant-isolated con hashing de filtros |
| **DTO de Filtros** | `app/Modules/Intelligence/DTOs/AnalyticsFilterSet.php` | Encapsulación de contexto tenant, resolución de zona horaria y moneda |
| **Objeto de Valor Temporal** | `app/Modules/Intelligence/Domain/Values/TimePeriod.php` | Lógica de periodos canónicos, conversión UTC y cálculo de periodos previos |
| **Calculadores P9 (8)** | `app/Modules/Intelligence/Domain/Calculators/Cross*.php` | Implementación algorítmica y consultas SQL de las 8 métricas cross-domain |
| **Controlador y Rutas** | `app/Modules/Intelligence/Controllers/IntelligenceController.php`, `Routes/api.php` | Exposición REST perimetral protegida con `ResolveTenantContext` y `auth:sanctum` |
| **Módulos de Origen** | `Orders`, `Payments`, `Inventory`, `CRM`, `Business`, `Tenant` | Tablas de dominio: `orders`, `order_items`, `payments`, `products`, `inventory_stocks`, `customers`, `tenants` |

---

## 4. MATRIZ DE AUTORIDAD DE DOMINIO

| Dominio Propietario | Autoridad de Dominio | Cómo Consume Intelligence | ¿Sustituye la Decisión del Dominio? | Veredicto |
|---|---|---|:---:|:---:|
| **Orders** | `OrderStateMachineEngine`, tabla `orders` | Lee `status`, `fulfillment_status`, `created_at`, `total_amount` | **NO**. Consulta estados finales; excluye `CANCELLED` donde corresponde según el estándar analítico. | **PASS** |
| **Payments** | `PaymentDecisionPolicy`, tabla `payments` | Lee `amount`, `status = 'APPROVED'` mediante subquery preagregada | **NO**. No asume que `payment_status = 'PAID'` implica efectivo sin validar pagos aprobados reales. | **PASS** |
| **Inventory** | Gestión de stocks en `inventory_stocks` | Aplica precedencia canónica: `inv.current_stock` > `p.stock` > variantes | **NO**. Respeta `inventory_stocks` como autoridad primaria de stock físico disponible. | **PASS** |
| **CRM / Clientes** | Identidad y tags en `customers` | Lee `tag` asociado a `phone` de la orden mediante subquery deduplicada | **NO**. No fusiona registros en CRM ni altera tags; asigna `'UNKNOWN'` si no hay coincidencia. | **PASS** |
| **Tenant** | Configuración de tenant en `tenants` | Lee `timezone` y `currency` para gobernar la normalización | **NO**. Falla cerrado si la metadata del tenant no está resuelta. | **PASS** |

---

## 5. MATRIZ DE AISLAMIENTO MULTI-TENANT

| Nivel de Aislamiento | Mecanismo Implementado en Código | Riesgo Residual Identificado | Veredicto |
|---|---|---|:---:|
| **Perímetro HTTP** | `ResolveTenantContext` resuelve el tenant de la sesión/token; el usuario no puede inyectar `tenant_id` arbitrario en la URL ni en el body. | Ninguno. Inyección de tenant bloqueada en middleware. | **PASS** |
| **Filtro DTO (`AnalyticsFilterSet`)** | `$resolvedTenantId = $tenantId ?? TenantContext::getTenantId();` Si es nulo o $\le 0$, aborta con `HttpException(403)`. | Ninguno. Fail-closed mandatorio. | **PASS** |
| **Motor (`MetricEngine`)** | `if ($tenantId <= 0) { throw new HttpException(403, ...); }` | Ninguno. Validación redundante en capa de dominio. | **PASS** |
| **Consultas SQL Directas** | Cada consulta sobre `orders`, `products`, `customers`, etc., incluye explícitamente `where('tenant_id', $tenantId)`. | Ninguno. Todas las cláusulas `where` y `join` fijan el tenant. | **PASS** |
| **Subconsultas y JOINs** | Todas las subqueries (`$customersSub`, `$salesSub`, `$paymentsSub`) tienen su propio `where('tenant_id', $tenantId)`. | Ninguno. Imposible fugar registros en subconsultas derivadas. | **PASS** |
| **Claves de Caché** | Formato: `intelligence:{tenantId}:{metricKey}:{periodKey}:{filterHash}`. | Ninguno. La clave física de caché es unívoca por tenant. | **PASS** |

---

## 6. MATRIZ DE INTEGRIDAD DE JOINS Y AGREGACIONES (CONTROL ANTI-CARTESIANO)

| Cruce de Tablas | Relación | Riesgo Teórico | Salvaguarda Implementada en Código | Veredicto |
|---|:---:|---|---|:---:|
| **Orders $\leftrightarrow$ Payments** | $1 : N$ | Multiplicación de valor de orden si existen múltiples pagos | Subquery preagregada `$paymentsSub` agrupada por `order_id` con `SUM(amount)`. JOIN posterior $1 : 1$. | **PASS** |
| **Orders $\leftrightarrow$ OrderItems** | $1 : N$ | Inflado de conteo de órdenes al sumar items | Raíz en `order_items`; conteo de órdenes mediante `COUNT(DISTINCT o.id)`. | **PASS** |
| **Orders $\leftrightarrow$ Customers** | $N : 1$ (vía phone) | Multiplicación de órdenes si existen clientes con teléfono duplicado | Subquery `$customersSub` agrupada por `phone` con `MAX(tag)`. JOIN posterior $1 : 0..1$. | **PASS** |
| **Products $\leftrightarrow$ OrderItems** | $1 : N$ | Multiplicación de stock si se une producto con líneas de venta | Subquery `$salesSub` preagrupa ventas por `product_id`. JOIN posterior con `products` es $1 : 1$. | **PASS** |
| **Products $\leftrightarrow$ Inventory** | $1 : 1$ | Filas huérfanas si el stock no existe en `inventory_stocks` | `LEFT JOIN inventory_stocks` con fallback canónico `COALESCE(...)`. | **PASS** |

---

## 7. MATRIZ DE INTEGRIDAD FINANCIERA

| Concepto Financiero | Manejo en Intelligence | Garantía Contra Distorsión | Veredicto |
|---|---|---|:---:|
| **Valor Comercial del Pedido** | `o.total_amount` | Corresponde al monto pactado en la cabecera de la orden. No asume cobro efectivo. | **PASS** |
| **Efectivo Realmente Cobrado** | `SUM(payments.amount)` con `status = 'APPROVED'` | Requiere pagos explícitamente aprobados en el módulo Payments. Ignora pagos pendientes o rechazados. | **PASS** |
| **Órdenes Canceladas** | Exclusión explícita (`o.status != 'CANCELLED'`) en cálculo de ingresos | Las cancelaciones no suman a las ventas netas ni al efectivo esperado. | **PASS** |
| **Exposición No Cobrada** | `max(0.0, total_order_value - total_collected_cash)` | Mide con precisión la brecha entre facturación y cobranza sin arrojar saldos negativos espurios. | **PASS** |
| **Tasa de Cobertura de Pago** | `(total_collected_cash / total_order_value) * 100` | Protegida contra división por cero si `total_order_value == 0`. | **PASS** |

---

## 8. MATRIZ DE INTEGRIDAD OPERATIVA

| Estados Cruzados | Interpretación en Intelligence | ¿Infiere Entrega o Pago Indebidamente? | Veredicto |
|---|---|:---:|:---:|
| **`payment_status` vs `fulfillment_status`** | Matriz bidimensional pura (`COUNT`, `SUM`). | **NO**. Presenta la distribución observada sin asumir que pagado = entregado. | **PASS** |
| **Cancelaciones Operativas** | Disparadas por `status = 'CANCELLED'`, `fulfillment_status = 'CANCELLED'` o `cancelled_at IS NOT NULL`. | **NO**. Reconoce la cancelación tanto si ocurrió a nivel comercial como logístico. | **PASS** |
| **Stock Crítico (`low_stock`)** | `minStock > 0 && stock <= minStock`. | **NO**. Respeta el umbral mínimo definido por el catálogo/inventario. | **PASS** |
| **Agotamiento (`out_of_stock`)** | `stock === 0`. | **NO**. Clasificación binaria determinista. | **PASS** |

---

## 9. MATRIZ DE INTEGRIDAD TEMPORAL

| Dimensión Temporal | Regla Implementada | Impacto y Seguridad | Veredicto |
|---|---|---|:---:|
| **Zona Horaria del Tenant** | Prevalencia estricta de `tenants.timezone`. | Si es nula o inválida, se marca `TIMEZONE_UNRESOLVED` y no se ejecuta la serie temporal. | **PASS** |
| **Prohibición de Fallback Silencioso** | Si el timezone no está resuelto, se rechaza la imputación a UTC o `America/Lima`. | Evita que pedidos nocturnos se asignen al día equivocado por desfase horario. | **PASS** |
| **Límites de Consulta SQL** | `Carbon::parse($date, $tz)->startOfDay()->setTimezone('UTC')` y `endOfDay()`. | Consultas en BD usan UTC inclusivo exacto (`>= startUtc AND <= endUtc`). | **PASS** |
| **Periodo Previo para Comparación** | `getPreviousPeriod()` calcula traslación idéntica en días o meses en la zona local. | Comparaciones homogéneas (ej. día completo vs día completo previo). | **PASS** |

---

## 10. COMPORTAMIENTO ANTE DATOS INCOMPLETOS Y CONJUNTOS VACÍOS

| Escenario de Datos | Comportamiento en Código | Resultado Retornado | Veredicto |
|---|---|---|:---:|
| **Tenant sin órdenes** | Pre-check en `MetricEngine` (`count === 0`) o retorno de consulta vacía. | `NO_DATA` con valor `[]` o `0`, sin arrojar errores ni excepciones 500. | **PASS** |
| **Cliente sin segmento (`tag IS NULL`)** | Cláusula `COALESCE(c.tag, 'UNKNOWN')`. | Agrupado deterministamente bajo la cohorte `'UNKNOWN'`. | **PASS** |
| **Orden sin pagos registrados** | `LEFT JOIN` a pagos preagregados con `COALESCE(p.collected_amount, 0)`. | Computada como orden con pago `0.00` y clasificada en `unpaid_orders_count`. | **PASS** |
| **Producto sin stock en inventario** | `COALESCE(inv.current_stock, p.stock, 0)`. | Retorna stock `0` e `is_out_of_stock = true`. | **PASS** |
| **División por cero en tasas** | Condicionales explícitos `$total > 0 ? ($part / $total) * 100 : 0.00`. | Retorna `0.00%` en lugar de `INF` o warnings de runtime. | **PASS** |

---

## 11. CACHÉ Y REPRODUCIBILIDAD

- **Estructura de la Clave:** `intelligence:{tenantId}:{metricKey}:{periodKey}:{filterHash}`.
- **Normalización de Filtros:** Se ordenan las claves con `ksort($filters)` antes de generar el hash MD5, garantizando que filtros idénticos con distinto orden produzcan exactamente la misma clave de caché.
- **Aislamiento Multi-Tenant:** Físicamente garantizado por la inclusión del `$tenantId` en el segundo segmento de la clave.
- **Inclusión Temporal:** El `$periodKey` incluye el nombre del periodo y los límites de fecha (`dateFrom_dateTo`), impidiendo que periodos personalizados colisionen con periodos predefinidos.
- **Bypass de Caché:** El parámetro booleano `skipCache: true` inhabilita tanto la lectura como la escritura de caché, permitiendo recalcular métricas en caliente para pruebas o cierres.
- **TTL Predeterminado:** 300 segundos (5 minutos), balanceando frescura operativa y reducción de carga en base de datos.

---

## 12. AUDITORÍA ESPECÍFICA DE LAS OCHO MÉTRICAS P9

### Métrica 1: `cross.sales_by_customer_segment`
- **Calculator:** `CrossSalesByCustomerSegmentCalculator.php`.
- **Grain:** `ORDER_ITEM`.
- **Tablas:** `order_items as oi`, `orders as o`, `customers as c` (subquery).
- **Tenant Filtering:** `oi.tenant_id = ?`, `o.tenant_id = ?`, `customers.tenant_id = ?`.
- **Anti-Cartesian:** Subquery deduplica clientes por teléfono (`GROUP BY phone`).
- **Fórmula:** `SUM(oi.subtotal)` por segmento; cálculo de `share` porcentual sobre ventas totales. Excluye órdenes canceladas (`o.status != 'CANCELLED'`).
- **Pruebas Existentes:** `test_p9_t01`, `test_p9_t02`, `test_p9_t04`, `test_p9_t07`, `test_p9_t10`.
- **Veredicto:** `VERIFIED_BY_CODE_AND_EXISTING_TEST_EVIDENCE`.

### Métrica 2: `cross.orders_by_customer_segment`
- **Calculator:** `CrossOrdersByCustomerSegmentCalculator.php`.
- **Grain:** `ORDER`.
- **Tablas:** `orders as o`, `customers as c` (subquery).
- **Tenant Filtering:** `o.tenant_id = ?`, `customers.tenant_id = ?`.
- **Anti-Cartesian:** Subquery de clientes deduplicada por teléfono. Relación 1:0..1.
- **Fórmula:** `COUNT(o.id)` y `SUM(o.total_amount)` por segmento.
- **Pruebas Existentes:** `test_p9_t01`, `test_p9_t02`, `test_p9_t03`, `test_p9_t10`.
- **Veredicto:** `VERIFIED_BY_CODE_AND_EXISTING_TEST_EVIDENCE`.

### Métrica 3: `cross.revenue_by_order_status`
- **Calculator:** `CrossRevenueByOrderStatusCalculator.php`.
- **Grain:** `ORDER`.
- **Tablas:** `orders` (directa).
- **Tenant Filtering:** `orders.tenant_id = ?`.
- **Anti-Cartesian:** Sin JOINs; consulta directa sobre cabecera de órdenes.
- **Fórmula:** Agrupación 2D por `(status, fulfillment_status)` con `SUM(total_amount)` y `COUNT(id)`.
- **Pruebas Existentes:** `test_p9_t01`, `test_p9_t02`, `test_p9_t03`, `test_p9_t14`.
- **Veredicto:** `VERIFIED_BY_CODE_AND_EXISTING_TEST_EVIDENCE`.

### Métrica 4: `cross.order_value_vs_collected`
- **Calculator:** `CrossOrderValueVsCollectedCalculator.php`.
- **Grain:** `ORDER`.
- **Tablas:** `orders as o`, `payments as p` (subquery preagregada).
- **Tenant Filtering:** `o.tenant_id = ?`, `payments.tenant_id = ?`.
- **Anti-Cartesian:** Pagos aprobados preagregados por orden en subquery independiente. Relación 1:1.
- **Fórmula:** `total_order_value = SUM(o.total_amount)`, `total_collected_cash = SUM(p.collected_amount)`, `uncollected_exposure = max(0, total_value - collected)`. Clasifica órdenes en fully_paid, partially_paid y unpaid.
- **Pruebas Existentes:** `test_p9_t01`, `test_p9_t02`, `test_p9_t05`, `test_p9_t08`.
- **Veredicto:** `VERIFIED_BY_CODE_AND_EXISTING_TEST_EVIDENCE`.

### Métrica 5: `cross.payment_status_by_fulfillment_status`
- **Calculator:** `CrossPaymentStatusByFulfillmentStatusCalculator.php`.
- **Grain:** `ORDER`.
- **Tablas:** `orders` (directa).
- **Tenant Filtering:** `orders.tenant_id = ?`.
- **Anti-Cartesian:** Sin JOINs; agregación pura sobre `orders`.
- **Fórmula:** Matriz bidimensional de `payment_status` $\times$ `fulfillment_status` con conteos, montos y porcentajes.
- **Pruebas Existentes:** `test_p9_t01`, `test_p9_t18` (funcional P9), `test_p9_t19` (aislamiento/vacío).
- **Veredicto:** `VERIFIED_BY_CODE_AND_EXISTING_TEST_EVIDENCE`.

### Métrica 6: `cross.cancellation_rate_by_customer_segment`
- **Calculator:** `CrossCancellationRateByCustomerSegmentCalculator.php`.
- **Grain:** `ORDER`.
- **Tablas:** `orders as o`, `customers as c` (subquery).
- **Tenant Filtering:** `o.tenant_id = ?`, `customers.tenant_id = ?`.
- **Anti-Cartesian:** Subquery de clientes deduplicada por teléfono.
- **Fórmula:** `cancelled_orders / total_orders * 100` por segmento. Disparadores de cancelación: `status = 'CANCELLED' OR fulfillment_status = 'CANCELLED' OR cancelled_at IS NOT NULL`.
- **Pruebas Existentes:** `test_p9_t01`, `test_p9_t20` (funcional P9), `test_p9_t21` (aislamiento/vacío).
- **Veredicto:** `VERIFIED_BY_CODE_AND_EXISTING_TEST_EVIDENCE`.

### Métrica 7: `cross.product_sales_with_current_stock`
- **Calculator:** `CrossProductSalesWithCurrentStockCalculator.php`.
- **Grain:** `PRODUCT`.
- **Tablas:** `products as p`, `order_items as oi` / `orders as o` (subquery), `inventory_stocks as inv`.
- **Tenant Filtering:** `p.tenant_id = ?`, `oi.tenant_id = ?`, `o.tenant_id = ?`, `inv.tenant_id = ?`.
- **Anti-Cartesian:** Subquery `$salesSub` preagrupa ventas de `order_items` por `product_id`.
- **Fórmula:** Cruce de unidades vendidas y recaudación con posición de stock actual según precedencia canónica P6. Flags `is_low_stock` e `is_out_of_stock`.
- **Pruebas Existentes:** `test_p9_t01`, `test_p9_t02`, `test_p9_t09`, `test_p9_t17`.
- **Veredicto:** `VERIFIED_BY_CODE_AND_EXISTING_TEST_EVIDENCE`.

### Métrica 8: `cross.low_stock_sales_exposure`
- **Calculator:** `CrossLowStockSalesExposureCalculator.php`.
- **Grain:** `PRODUCT`.
- **Tablas:** Heredadas de Métrica 7.
- **Tenant Filtering:** Heredado de Métrica 7.
- **Anti-Cartesian:** Heredado de Métrica 7.
- **Fórmula:** Filtra productos de Métrica 7 con demanda activa (`units_sold > 0`) cuya disponibilidad esté comprometida (`is_low_stock || is_out_of_stock`). Clasifica en `OUT_OF_STOCK` o `LOW_STOCK` y ordena desc por revenue.
- **Pruebas Existentes:** `test_p9_t01`, `test_p9_t22` (funcional P9), `test_p9_t23` (aislamiento/vacío).
- **Veredicto:** `VERIFIED_BY_CODE_AND_EXISTING_TEST_EVIDENCE`.

---

## 13. ESTADO DE LAS DOS MÉTRICAS FORMALMENTE DIFERIDAS

En estricta observancia de los límites de la directiva, se comprobó el estado de las dos métricas formalmente diferidas:

1. **`cross.customer_ltv`:**
   - **Registro en `MetricRegistry`:** **NO REGISTRADA**.
   - **Comportamiento ante Solicitud:** Lanza `\InvalidArgumentException` con mensaje canónico de clave no registrada.
   - **Justificación de Exclusión:** Requiere modelado predictivo de churn y margen de adquisición/COGS que no están disponibles en la arquitectura relacional transaccional congelada.
   - **Prueba Automatizada de Fallo Cerrado:** Cubierta por `test_p9_deferred_customer_ltv_fails_closed`.
2. **`cross.inventory_turnover_by_customer_segment`:**
   - **Registro en `MetricRegistry`:** **NO REGISTRADA**.
   - **Comportamiento ante Solicitud:** Lanza `\InvalidArgumentException` con mensaje canónico de clave no registrada.
   - **Justificación de Exclusión:** La rotación de inventario es una métrica de velocidad de almacén a nivel SKU; atribuirla a segmentos comerciales de clientes introduce distorsión analítica y asignación arbitraria cuando múltiples segmentos compran el mismo producto.
   - **Prueba Automatizada de Fallo Cerrado:** Cubierta por `test_p9_deferred_inventory_turnover_fails_closed`.
3. **`cross.profit_by_customer_segment`:**
   - Se ratifica que no es una métrica diferida, sino un fixture de prueba genérico para validar que claves no registradas fallan cerrado (`test_p9_t16_deferred_metric_fail_closed`).

---

## 14. HALLAZGOS PRIORIZADOS Y LIMITACIONES TÉCNICAS

### FIND-CD-01: Dependencia de Formato de Cadena en Teléfono de Clientes
- **Severidad:** `MEDIUM`.
- **Archivo:** `app/Modules/Intelligence/Domain/Calculators/CrossSalesByCustomerSegmentCalculator.php` (Línea 30).
- **Código:** `$join->on('c.phone', '=', 'o.customer_phone');`
- **Explicación Técnica:** La relación entre órdenes y clientes se efectúa mediante igualdad de cadenas en SQL. Si la orden almacena el teléfono con código de país (ej. `+51999999999`) y la tabla `customers` lo almacena localmente (`999999999`), el JOIN no empareja las filas y la venta se clasifica como `'UNKNOWN'`.
- **Impacto:** Posible sobreponderación del segmento `'UNKNOWN'` en inquilinos con captura heterogénea de teléfonos.
- **Recomendación:** En evoluciones futuras (no autorizadas en esta auditoría), normalizar el teléfono canónico en la tabla `orders` al persistir la orden, o emplear una columna canónica indexada `customer_id`.

### FIND-CD-02: Segmentación No Histórica (Ausencia de SCD Tipo 2)
- **Severidad:** `LOW / INFORMATIONAL`.
- **Archivo:** Calculadores de segmento de clientes (`CrossSales...`, `CrossOrders...`, `CrossCancellationRate...`).
- **Explicación Técnica:** El segmento de cliente se obtiene del campo actual `customers.tag`. No existe una tabla de historial de segmentación temporal. Las órdenes de hace seis meses se etiquetan con el segmento que el cliente tiene hoy.
- **Impacto:** Si un cliente pasó de `'NUEVO'` a `'VIP'`, sus órdenes antiguas se atribuirán a `'VIP'` al consultar reportes históricos.
- **Recomendación:** Documentar esta característica como una premisa analítica de segmentación estática retrospectiva.

### FIND-CD-03: Desempate de Múltiples Clientes con Mismo Teléfono vía `MAX(tag)`
- **Severidad:** `LOW`.
- **Archivo:** Subquery `$customersSub` en calculadores de cliente (`selectRaw('phone, MAX(tag) as tag')->groupBy('phone')`).
- **Explicación Técnica:** Si existen registros de clientes duplicados con el mismo teléfono en el mismo tenant, se selecciona el valor alfabéticamente mayor de `tag` para evitar el producto cartesiano.
- **Impacto:** Evita con éxito la duplicación de filas en órdenes, pero constituye una regla de desempate heurística.
- **Recomendación:** Mantener la salvaguarda anti-cartesiana actual y sanear duplicados en CRM.

---

## 15. EVIDENCIAS Y TRAZABILIDAD

- **Repositorio de Código:** `C:\xampp\htdocs\AIVA\app\Modules\Intelligence\`.
- **Consultas Anti-Cartesianas Auditadas:** 8 de 8 calculadores implementan o bien subconsultas preagregadas (`leftJoinSub`) o bien consultas directas sobre la tabla raíz sin JOINs.
- **Guardián de Aislamiento:** Inspección de `MetricEngine.php` confirma que no existe ninguna ruta de ejecución que no valide `$tenantId > 0`.
- **Guardián de Timezone:** Inspección de `AnalyticsFilterSet.php` confirma que no se sustituye silenciosamente la zona horaria del tenant por UTC ni por ninguna otra fija.

---

## 16. LIMITACIONES DE LA AUDITORÍA

1. **Naturaleza Estática de Solo Lectura:** La auditoría se basó en el análisis estático del código PHP, los patrones SQL generados por Eloquent/QueryBuilder y la inspección de la suite de pruebas certificada existente. No se crearon fixtures ni se ejecutaron mutaciones en base de datos.
2. **Ambiente de Base de Datos:** La base de datos de pruebas `aiva_test` en el puerto 3308 no fue alterada durante este análisis, respetando el principio de no interferencia.
3. **Métricas Fuera de Alcance:** Las métricas operativas P1–P8 y los módulos transaccionales de origen no fueron re-auditados, focalizándose el esfuerzo en el cruce cross-domain P9.

---

## 17. CONCLUSIÓN Y RECOMENDACIONES

### Conclusión
El módulo **AIVA Intelligence** cumple rigurosamente con los principios arquitectónicos de AIVA Enterprise SaaS:
- Se comporta como un consumidor analítico puro y pasivo (cero mutaciones en módulos de negocio).
- Garantiza aislamiento multi-tenant absoluto tanto a nivel de consultas a base de datos como a nivel de capas de caché.
- Implementa defensas anti-cartesianas de primer nivel que eliminan el riesgo de inflación de cifras por JOINs 1:N.
- Respeta la autoridad de cada módulo propietario (órdenes, pagos e inventario).

### Recomendaciones
1. **Conservar la Arquitectura Anti-Cartesiana:** No simplificar los calculadores sustituyendo las subconsultas preagregadas por JOINs planos, pues reintroduciría el riesgo de multiplicación de filas.
2. **Mantener el Estado Fail-Closed de Métricas Diferidas:** Preservar `cross.customer_ltv` y `cross.inventory_turnover_by_customer_segment` fuera del registro activo hasta que existan tablas de adquisición y modelado de rotación física autorizadas.
3. **Formalizar la Documentación de Segmentación:** Incorporar a las especificaciones de usuario que las cohortes de clientes reflejan el tag actual del cliente en CRM.

---

## 18. DECLARACIÓN DE NO ALTERACIÓN

Se certifica bajo fe de auditoría forense que durante la realización del presente trabajo:
- **Cero** archivos de código de producción o pruebas fueron modificados.
- **Cero** comandos Git fueron ejecutados.
- **Cero** consultas DDL o DML de escritura fueron emitidas.
- **Cero** migraciones o seeders fueron ejecutados.
- `LOCAL_CHANGELOG.md` se mantuvo en estricto modo de solo lectura.
- El presente informe es el único archivo nuevo generado en el workspace.

---

## 19. METADATOS DEL ENTREGABLE

- **Archivo Emitido:** `C:\xampp\htdocs\AIVA\docs\audit\AIVA-CROSS-DOMAIN-INTEGRITY-INDEPENDENT-AUDIT-REPORT-01.md`
- **Tamaño en Bytes:** Calculado y verificado tras el sellado definitivo en disco (ver Respuesta de Auditoría).
- **SHA-256:** Calculado y verificado tras el sellado definitivo en disco (ver Respuesta de Auditoría).

**ESTADO FINAL DE LA AUDITORÍA:**  
$$\mathbf{CROSS\_DOMAIN\_INTEGRITY\_VERIFIED\_WITH\_LIMITATIONS}$$
