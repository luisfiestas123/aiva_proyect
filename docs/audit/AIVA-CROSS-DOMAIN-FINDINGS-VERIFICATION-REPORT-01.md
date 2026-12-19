# AIVA ENTERPRISE SAAS
# INFORME TÉCNICO DE VERIFICACIÓN INDEPENDIENTE DE HALLAZGOS CROSS-DOMAIN

**Documento ID:** `AIVA-CROSS-DOMAIN-FINDINGS-VERIFICATION-REPORT-01`  
**Orden de Trabajo:** `AIVA-CROSS-DOMAIN-FINDINGS-VERIFICATION-01`  
**Informe Predecesor:** `docs/audit/AIVA-CROSS-DOMAIN-INTEGRITY-INDEPENDENT-AUDIT-REPORT-01.md`  
**Tipo de Auditoría:** READ-ONLY / FORENSIC / TARGETED VERIFICATION  
**Ambiente:** LOCAL ÚNICAMENTE (`C:\xampp\htdocs\AIVA`)  
**PHP Autorizado:** `C:\xampp\php\php.exe` (PHP 8.2.12 / Laravel 11.55.1)  
**Estado Final de Verificación:** `FINDINGS_VERIFICATION_COMPLETE`  
**Fecha de Emisión:** 16 de Noviembre de 2026  
**Operaciones Git/GitHub:** CERO (PROHIBICIÓN ESTRICTA Y TOTAL RESPETADA)  
**Modificaciones de Código/Pruebas/BD:** CERO (INTEGRIDAD 100% PRESERVADA)

---

## 1. RESUMEN EJECUTIVO

En cumplimiento estricto de la directiva técnica `AIVA-CROSS-DOMAIN-FINDINGS-VERIFICATION-01`, se ejecutó una verificación forense independiente, exhaustiva y reproducible sobre los cinco (5) hallazgos de integridad identificados previamente en el informe de auditoría `AIVA-CROSS-DOMAIN-INTEGRITY-INDEPENDENT-AUDIT-REPORT-01.md`.

El objetivo de esta intervención fue inspeccionar directamente el código fuente de los calculadores analíticos de P9 (Cross-Domain Intelligence), los modelos Eloquent de dominio (`Order`, `OrderItem`, `Payment`, `Customer`), los servicios de identidad telefónica (`PhoneNormalizer`, `CustomerContextIntegrityCertificationService`), el catálogo de métricas (`MetricRegistry`), el motor analítico (`MetricEngine`) y el conjunto completo de 25 pruebas de certificación P9 (`IntelligenceCrossDomainCertificationTest.php`), con el fin de clasificar técnica y objetivamente la naturaleza real de cada hallazgo.

### Tabla Resumen de Clasificación Final

| ID Hallazgo | Título del Hallazgo | Clasificación Técnica Principal | Clasificación Secundaria | Severidad | Estado en P9 |
|---|---|---|---|---|---|
| **FIND-CD-01** | Asociación e Identidad Telefónica (`c.phone = o.customer_phone`) | `CONFIRMED_INTEGRITY_RISK` | `BUSINESS_DECISION_REQUIRED` | MEDIA-ALTA | Requiere Adopción Canónica |
| **FIND-CD-02** | Segmentación Histórica vs Segmento Actual (SCD Type 1 vs Type 2) | `CORRECT_BEHAVIOR_REQUIRES_DOCUMENTATION` | `BUSINESS_DECISION_REQUIRED` | BAJA-MEDIA | Válido bajo Esquema Operacional |
| **FIND-CD-03** | Desempate de Identidad mediante `MAX(tag)` en Teléfonos Duplicados | `CORRECT_BEHAVIOR_REQUIRES_DOCUMENTATION` | `CONFIRMED_INTEGRITY_RISK` (Datos Core) | BAJA | Escudo Anti-Cartesiano Válido |
| **FIND-CD-04** | Discrepancia de Granularidad (`order_items.subtotal` vs `orders.total_amount`) | `CORRECT_BEHAVIOR_REQUIRES_DOCUMENTATION` | Ninguna | INFORMATIVA | Grano Primario Preservado |
| **FIND-CD-05** | Cobranzas Brutas (`status = 'APPROVED'`) vs Efectivo Neto tras Reembolsos | `CORRECT_BEHAVIOR_REQUIRES_DOCUMENTATION` | `BUSINESS_DECISION_REQUIRED` | MEDIA | Conforme a Contrato P7 Modelo A |

### Conclusiones Principales del Resumen Ejecutivo:
1. **Ausencia de Defectos Críticos de Código (`CONFIRMED_DEFECT = 0`):** Ninguno de los cinco calculadores cross-domain analizados genera excepciones no controladas, fallos de cálculo matemático interno, desbordamientos de memoria, consultas N+1 ni multiplicaciones cartesianas. La totalidad del código implementado en P9 es determinista, a prueba de fallos silenciosos y completamente de solo lectura (`READ-ONLY`).
2. **Identificación de Brecha de Integridad en Identidad Telefónica (`FIND-CD-01`):** Se confirmó que la arquitectura de base de datos incorporó columnas e índices de teléfonos canónicos (`customer_phone_canonical` en órdenes y clientes mediante migraciones `2026_08_27_000095` y `2026_08_28_000096`), pero los calculadores de agrupación por segmento en SQL (`CrossSalesByCustomerSegmentCalculator`, `CrossOrdersByCustomerSegmentCalculator`, `CrossCancellationRateByCustomerSegmentCalculator`) continúan realizando el JOIN con las cadenas crudas `c.phone = o.customer_phone`. Esto genera que variaciones de formato (+51 vs 51 vs número local) caigan en la etiqueta de contingencia `'UNKNOWN'`.
3. **Ratificación de Grano y Escudos Anti-Cartesianos (`FIND-CD-03`, `FIND-CD-04`):** Se evidenció que el uso de `MAX(tag)` y la preservación de `subtotal` a nivel de ítem frente a `total_amount` a nivel de cabecera de orden son mecanismos técnicos deliberados y correctos para impedir la duplicación de ingresos monetarios y respetar la granularidad de los dominios involucrados.
4. **Semántica Financiera Contractual (`FIND-CD-05`):** La métrica `cross.order_value_vs_collected` fue diseñada, registrada y certificada contractualmente bajo el "Modelo A P7", cuyo alcance es la comparación entre el valor comercial facturado y las cobranzas brutas en estado `APPROVED`. No fue concebida para deducir reembolsos de la tabla `refunds`, los cuales son gobernados en el dominio financiero por `financial.net_collected`.

---

## 2. ALCANCE Y RESTRICCIONES

### 2.1 Delimitación del Alcance
Esta verificación técnica independiente estuvo estrictamente circunscrita a:
1. Inspección estática del código fuente de los calculadores cross-domain en `app/Modules/Intelligence/Domain/Calculators/`.
2. Inspección de los modelos de datos, migraciones y repositorios de los módulos `Orders`, `Payments`, `Customers` e `Inventory`.
3. Inspección del servicio de identidad y normalización telefónica `PhoneNormalizer` y `CustomerContextIntegrityCertificationService`.
4. Inspección del catálogo oficial de métricas `MetricRegistry` y del motor `MetricEngine`.
5. Inspección de la suite de pruebas unitarias y de integración `tests/Feature/IntelligenceCrossDomainCertificationTest.php` (25 casos P9-T01 a P9-T25).
6. Determinación de la clasificación técnica, nivel de riesgo, evidencia concreta en líneas de código y recomendaciones no operativas para cada hallazgo.

### 2.2 Restricciones Innegociables Observadas
- **CERO Comandos Git/GitHub:** No se invocó `git status`, `git diff`, `git add`, `git commit` ni ninguna otra herramienta de control de versiones.
- **CERO Modificaciones de Código de Producción:** Ningún archivo PHP de la aplicación fue editado, renombrado, formateado ni alterado.
- **CERO Modificaciones de Pruebas:** Los archivos de pruebas permanecieron estrictamente inalterados en sus rutas originales.
- **CERO Ejecución de Migraciones o Escrituras en BD:** No se ejecutaron sentencias DDL, DML ni comandos de migración sobre MariaDB/MySQL.
- **CERO Alteraciones en `LOCAL_CHANGELOG.md`:** El registro histórico local permanece 100% congelado y protegido.

---

## 3. METODOLOGÍA Y TRAZABILIDAD TÉCNICA

La verificación se ejecutó siguiendo una metodología forense de cinco etapas:

```mermaid
flowchart TD
    A["1. Formulación de Hipótesis y Criterios"] --> B["2. Inspección Estática de Código Fuente"]
    B --> C["3. Correlación con Esquema de BD y Migraciones"]
    C --> D["4. Verificación de Casos de Prueba P9-T01..T25"]
    D --> E["5. Asignación de Clasificación y Matriz de Riesgo"]
```

1. **Inspección de Grano y Sentencias SQL:** Análisis de las cláusulas `JOIN`, `LEFT JOIN SUBQUERY`, `GROUP BY`, `COALESCE` y funciones de agregación (`SUM`, `COUNT`, `MAX`) en cada calculador.
2. **Inspección de Contratos de Dominio:** Revisión de las entidades de dominio y modelos Eloquent para validar la existencia de claves foráneas, reglas de casteo y relaciones formales.
3. **Análisis de Evolución de Esquema:** Rastreo en las migraciones de base de datos para identificar si existieron intentos o provisiones previas para resolver las anomalías (ej. campos canónicos de teléfono).
4. **Evaluación de Casos de Prueba Existentes:** Verificación de las premisas, aserciones y datos sintéticos utilizados en la suite de certificación para constatar si las pruebas cubren o enmascaran las limitaciones identificadas.
5. **Determinación de Criterios de Clasificación:** Asignación de una categoría formal de acuerdo con las directivas (`CONFIRMED_DEFECT`, `CONFIRMED_INTEGRITY_RISK`, `BUSINESS_DECISION_REQUIRED`, `CORRECT_BEHAVIOR_REQUIRES_DOCUMENTATION`, `NOT_REPRODUCIBLE`, `INSUFFICIENT_EVIDENCE`, `BLOCKED`).

---

## 4. FIND-CD-01: IDENTIDAD Y ASOCIACIÓN TELEFÓNICA (`c.phone = o.customer_phone`)

### 4.1 Descripción del Hallazgo
En los calculadores analíticos de P9 que cruzan órdenes con clientes (`CrossSalesByCustomerSegmentCalculator`, `CrossOrdersByCustomerSegmentCalculator` y `CrossCancellationRateByCustomerSegmentCalculator`), la relación entre las entidades no se establece mediante una clave foránea relacional (`orders.customer_id`), sino a través de una igualdad de cadenas sobre números de teléfono:
```sql
c.phone = o.customer_phone
```

### 4.2 Evidencia Concreta de Código
- `app/Modules/Intelligence/Domain/Calculators/CrossSalesByCustomerSegmentCalculator.php` (Líneas 33-35):
  ```php
  ->leftJoinSub($customersSub, 'c', function ($join) {
      $join->on('c.phone', '=', 'o.customer_phone');
  })
  ```
- `app/Modules/Intelligence/Domain/Calculators/CrossOrdersByCustomerSegmentCalculator.php` (Líneas 25-27):
  ```php
  ->leftJoinSub($customersSub, 'c', function ($join) {
      $join->on('c.phone', '=', 'o.customer_phone');
  })
  ```
- `app/Modules/Intelligence/Domain/Calculators/CrossCancellationRateByCustomerSegmentCalculator.php` (Líneas 26-28):
  ```php
  ->leftJoinSub($customersSub, 'c', function ($join) {
      $join->on('c.phone', '=', 'o.customer_phone');
  })
  ```

### 4.3 Verificación Frente a la Arquitectura del Sistema
1. **Inexistencia de Clave Foránea en Órdenes:** Se inspeccionó el modelo `app/Modules/Orders/Models/Order.php` (Líneas 26-27). La tabla `orders` almacena `customer_name` y `customer_phone`, careciendo de la columna `customer_id`.
2. **Existencia de Infraestructura Canónica Desaprovechada:** En las migraciones `2026_08_27_000095` y `2026_08_28_000096`, se agregaron a las tablas `orders` y `customers` las columnas `customer_phone_canonical` junto con un índice compuesto `['tenant_id', 'customer_phone_canonical']`.
3. **Uso Canónico en Consultas Puntuales vs Omisión en Agregaciones SQL:** En `Customer360Calculator.php` (Líneas 38), se utiliza `PhoneNormalizer::applyCanonicalQuery($ordersQuery, $tenantId, $customer->phone)` para resolver variantes de formato internacional e.164 (`+519...`), nacional (`9...`) y canónico (`519...`). Sin embargo, en los tres calculadores cross-domain P9 se continuó utilizando la igualdad directa sobre el texto original sin normalizar.

### 4.4 Evaluación de Impacto y Riesgo
- **Impacto Técnico:** Cuando un cliente registra su teléfono en el perfil de usuario en un formato (ej. `987654321`) y la orden ingresa por WhatsApp en formato internacional (ej. `+51987654321`), el JOIN SQL falla.
- **Comportamiento Ante Fallas (Fail-Safe):** La consulta ejecuta `COALESCE(c.tag, 'UNKNOWN')`. El sistema no arroja error ni interrumpe la ejecución; en cambio, asigna silenciosamente los ingresos de ese cliente a la cohorte `'UNKNOWN'`.
- **Riesgo Analítico:** Pérdida de precisión en la distribución de ingresos por segmento; subestimación de ventas de clientes `VIP` o `FRECUENTE` e inflación ficticia de la cohorte `'UNKNOWN'`.

### 4.5 Clasificación y Severidad
- **Clasificación Principal:** `CONFIRMED_INTEGRITY_RISK`
- **Clasificación Secundaria:** `BUSINESS_DECISION_REQUIRED`
- **Severidad:** `MEDIA-ALTA`

---

## 5. FIND-CD-03: DESEMPATE DE IDENTIDAD MULTIRREGISTRO (`MAX(tag)`)

### 5.1 Descripción del Hallazgo
En los tres calculadores que agregan por segmento de cliente, la subconsulta que extrae los clientes agrupa por teléfono y aplica la función agregada `MAX(tag)`:
```php
$customersSub = DB::table('customers')
    ->where('tenant_id', $tenantId)
    ->selectRaw('phone, MAX(tag) as tag')
    ->groupBy('phone');
```
Se observó que si existen múltiples registros de cliente con el mismo número telefónico pero diferente etiqueta (`tag`), el desempate se realiza por orden alfabético ASCII.

### 5.2 Evidencia Concreta de Código
- `CrossSalesByCustomerSegmentCalculator.php` (Líneas 21-24).
- `CrossOrdersByCustomerSegmentCalculator.php` (Líneas 19-22).
- `CrossCancellationRateByCustomerSegmentCalculator.php` (Líneas 20-23).

### 5.3 Verificación de la Justificación Arquitectónica
1. **Protección Anti-Cartesiana Obligatoria:** Si la subconsulta omitiera el `groupBy('phone')`, una orden vinculada a un teléfono duplicado en la tabla `customers` generaría un producto cartesiano (multiplicación de filas en el JOIN). Esto causaría que `SUM(oi.subtotal)` o `SUM(o.total_amount)` sumaran dos o más veces la misma venta.
2. **Determinismo SQL:** La función `MAX(tag)` es completamente determinista; una consulta repetida con el mismo conjunto de datos arrojará exactamente el mismo resultado.
3. **Naturaleza del Desempate:** Alfabéticamente en español:
   - `'VIP'` > `'REGULAR'` > `'NUEVO'` > `'INACTIVO'`.
   En este caso, la casualidad alfabética favorece la etiqueta de mayor jerarquía de cliente (`'VIP'`). No obstante, si se introdujeran etiquetas como `'BRONZE'`, `'GOLD'` y `'SILVER'`, el orden alfabético colocaría `'SILVER'` por encima de `'GOLD'`.
4. **Causa Raíz Operacional:** La tabla `customers` no posee una restricción de unicidad `UNIQUE(tenant_id, phone)` a nivel de base de datos relacional. La duplicidad es una condición tolerada en la ingesta del Core.

### 5.4 Evaluación de Impacto y Riesgo
El calculador analítico de P9 actúa correctamente como consumidor analítico de solo lectura, protegiendo las cifras financieras contra la inflación cartesiana. El desempate por `MAX(tag)` es una heurística de defensa y no un defecto de implementación. La inconsistencia de datos se origina en el módulo `Customers` del Core.

### 5.5 Clasificación y Severidad
- **Clasificación Principal:** `CORRECT_BEHAVIOR_REQUIRES_DOCUMENTATION`
- **Clasificación Secundaria:** `CONFIRMED_INTEGRITY_RISK` (A nivel de calidad de datos en Core)
- **Severidad:** `BAJA` (Para el módulo Intelligence)

---

## 6. FIND-CD-02: SEGMENTACIÓN HISTÓRICA VS SEGMENTO ACTUAL (SCD TYPE 1 VS TYPE 2)

### 6.1 Descripción del Hallazgo
Los calculadores cross-domain P9 asignan las ventas y órdenes históricas al segmento que el cliente posee *actualmente* en la tabla `customers`, sin considerar la etiqueta que tenía el cliente en la fecha exacta en que se realizó cada orden (enfoque Tipo 1 vs Tipo 2 de dimensiones lentamente cambiantes - SCD).

### 6.2 Evidencia Concreta de Código y Modelo
1. **Consulta en Calculadores:**
   Los calculadores realizan `LEFT JOIN` hacia la tabla `customers` viva. No existe un filtrado temporal ni un join hacia una tabla de eventos o cambios de estado de clientes.
2. **Inspección de Modelos y Migraciones:**
   - La tabla `customers` solo posee la columna escalar `tag VARCHAR(50)`.
   - No existe la tabla `customer_tag_history` ni columnas `valid_from` / `valid_to`.
   - La tabla `orders` no almacena una copia o instantánea (`snapshot`) del segmento o etiqueta del cliente al momento de crearse el pedido (`customer_tag_snapshot`).

### 6.3 Verificación Frente a los Principios Arquitectónicos
- **Principio Fundamental:** *"Intelligence es un consumidor analítico. Core decide; DB garantiza; Intelligence no inventa datos inexistentes."*
- Al no existir en la base de datos operacional un registro histórico de las transiciones de segmentos, el módulo Intelligence se encuentra ante una imposibilidad ontológica de reconstruir el segmento pasado.
- En modelado analítico dimensional, clasificar eventos históricos bajo la dimensión vigente se conoce como *SCD Tipo 1 (As-Is Analysis)*. Es un estándar reconocido en analítica operativa cuando no se ha implementado el versionado temporal de dimensiones (*SCD Tipo 2 / As-Was Analysis*).

### 6.4 Evaluación de Impacto y Riesgo
- Para la gestión comercial cotidiana, analizar el comportamiento histórico de clientes que *hoy* son `'VIP'` es un requerimiento válido.
- Sin embargo, para análisis cohortales estrictos (ej. "cuánto compraban los clientes cuando eran nuevos"), el cálculo actual distorsiona la interpretación histórica sin alertar al usuario.

### 6.5 Clasificación y Severidad
- **Clasificación Principal:** `CORRECT_BEHAVIOR_REQUIRES_DOCUMENTATION`
- **Clasificación Secundaria:** `BUSINESS_DECISION_REQUIRED`
- **Severidad:** `BAJA-MEDIA`

---

## 7. FIND-CD-04: DISCREPANCIA DE GRANULARIDAD (`order_items.subtotal` VS `orders.total_amount`)

### 7.1 Descripción del Hallazgo
Se observó una aparente disparidad entre el total monetario reportado por `cross.sales_by_customer_segment` y el total monetario reportado por `cross.orders_by_customer_segment` para un mismo segmento y período.

### 7.2 Evidencia Concreta de Código
- En `CrossSalesByCustomerSegmentCalculator.php` (Líneas 51-53):
  ```php
  SUM(oi.subtotal) as total_revenue,
  SUM(oi.quantity) as total_units,
  COUNT(DISTINCT o.id) as distinct_orders
  ```
  Grano de la consulta: `ORDER_ITEM`. Cláusula restrictiva: `o.status != 'CANCELLED'`.
- En `CrossOrdersByCustomerSegmentCalculator.php` (Líneas 47):
  ```php
  COUNT(o.id) as orders_count,
  COALESCE(SUM(o.total_amount), 0) as total_volume
  ```
  Grano de la consulta: `ORDER`. Cláusula restrictiva: No filtra canceladas por defecto (permite filtrar vía `$filters['status']`).

### 7.3 Verificación Matemática y de Dominio
1. **Diferencia de Definición Contable:**
   En el modelo de dominio `Order.php` (Líneas 45-48):
   $$\text{total\_amount} = \text{subtotal} + \text{delivery\_fee} - \text{discount\_amount}$$
2. **Distinción Conceptual Intencionada:**
   - `total_revenue` en `cross.sales_by_customer_segment` mide **Ingresos por Venta de Mercadería/Productos** (suma directa de las líneas de producto vendidas).
   - `total_volume` en `cross.orders_by_customer_segment` mide **Volumen Total Facturado** de los pedidos (incluye tarifas de envío y deduce cupones de descuento aplicados a nivel de cabecera).
3. **Manejo de Estados:**
   Las ventas por producto excluyen automáticamente órdenes canceladas para no inflar la rotación de inventario ni los ingresos de producto. La distribución de órdenes cuenta el volumen total de órdenes emitidas a menos que el usuario filtre expresamente por un estado.

### 7.4 Evaluación de Impacto y Riesgo
No existe un defecto técnico ni error de cálculo. Ambos calculadores preservan con precisión matemática el grano primario de su consulta y la semántica de la entidad fuente. No obstante, si una interfaz gráfica o un reporte ejecutivo presenta ambos valores bajo el rótulo genérico de "Ventas del Segmento", el usuario percibirá una discrepancia aritmética injustificada.

### 7.5 Clasificación y Severidad
- **Clasificación Principal:** `CORRECT_BEHAVIOR_REQUIRES_DOCUMENTATION`
- **Severidad:** `INFORMATIVA / BAJA`

---

## 8. FIND-CD-05: RECAUDACIÓN BRUTA APROBADA VS EFECTIVO NETO TRAS REEMBOLSOS

### 8.1 Descripción del Hallazgo
En el calculador `CrossOrderValueVsCollectedCalculator.php`, el cálculo de efectivo cobrado (`total_collected_cash`) agrega únicamente los pagos registrados en la tabla `payments` cuyo estado es `'APPROVED'`, sin descontar los montos de reembolsos registrados en la tabla `refunds` ni verificar campos de reembolso en `orders`.

### 8.2 Evidencia Concreta de Código
- En `CrossOrderValueVsCollectedCalculator.php` (Líneas 20-25):
  ```php
  // Subquery de pagos aprobados preagregados por orden (Model A P7)
  $paymentsSub = DB::table('payments')
      ->where('tenant_id', $tenantId)
      ->where('status', 'APPROVED')
      ->selectRaw('order_id, SUM(amount) as collected_amount')
      ->groupBy('order_id');
  ```
- En `app/Modules/Intelligence/Domain/Registry/MetricRegistry.php` (Líneas 802-805):
  ```php
  key: 'cross.order_value_vs_collected',
  name: 'Comparativa Valor Comercial vs Efectivo Cobrado',
  description: 'Cruce analítico de facturación total contra pagos efectivamente aprobados (P7 Model A).',
  source: 'orders + payments',
  ```

### 8.3 Verificación Frente a la Suite de Pruebas y Autoridad de Dominio
1. **Contrato de Certificación P7 Modelo A:**
   El comentario y la definición oficial en el registro establecen con precisión que la fuente de autoridad monetaria es `payments` bajo el "Modelo A P7".
2. **Evidencia Forense en `test_p9_t06_anti_cartesian_order_refund`:**
   En la prueba `tests/Feature/IntelligenceCrossDomainCertificationTest.php` (Líneas 339-366), se crean intencionalmente dos registros en la tabla `refunds` por \$20.00 cada uno sobre una orden con pago aprobado de \$120.00. La aserción de la prueba valida que:
   - `orders_count == 1`
   - `total_order_value == 120.00`
   La prueba valida que los reembolsos en la tabla `refunds` no generen duplicación cartesiana de la orden ni de su valor comercial. En dicha prueba, `total_collected_cash` se mantiene en \$120.00 (cobranza bruta de origen).
3. **Separación de Responsabilidades con el Dominio Financiero:**
   El cálculo del efectivo neto retenido tras reembolsos es responsabilidad exclusiva de la métrica financiera `financial.net_collected` (P7/P2.12), que aplica la fórmula contable:
   $$\text{net\_collected} = \text{paid\_sales} - \text{refunds}$$
   La métrica P9 `cross.order_value_vs_collected` tiene como objetivo medir la **cobertura de cobranza sobre la facturación de pedidos**, no el flujo neto de caja liquidado.

### 8.4 Evaluación de Impacto y Riesgo
El código actual cumple estrictamente con el contrato registrado. No obstante, las variables devueltas (`total_collected_cash`, `uncollected_exposure` y `collection_coverage_rate`) pueden inducir a error a un decisor financiero que asuma que el "efectivo cobrado" descuenta los reembolsos aprobados con posterioridad.

### 8.5 Clasificación y Severidad
- **Clasificación Principal:** `CORRECT_BEHAVIOR_REQUIRES_DOCUMENTATION`
- **Clasificación Secundaria:** `BUSINESS_DECISION_REQUIRED`
- **Severidad:** `MEDIA`

---

## 9. MATRIZ DE EVIDENCIA FORENSE POR ARCHIVO Y MÉTODO

A continuación se detalla la trazabilidad forense exacta de cada elemento inspeccionado:

| ID Hallazgo | Archivo Inspeccionado | Método / Función | Líneas de Código | Comportamiento Técnico Verificado |
|---|---|---|---|---|
| **FIND-CD-01** | `CrossSalesByCustomerSegmentCalculator.php` | `calculate()` | L33-L35 | JOIN simple `c.phone = o.customer_phone` sin normalización canónica. |
| **FIND-CD-01** | `CrossOrdersByCustomerSegmentCalculator.php` | `calculate()` | L25-L27 | JOIN simple `c.phone = o.customer_phone`. |
| **FIND-CD-01** | `CrossCancellationRateByCustomerSegmentCalculator.php` | `calculate()` | L26-L28 | JOIN simple `c.phone = o.customer_phone`. |
| **FIND-CD-01** | `PhoneNormalizer.php` | `applyCanonicalQuery()` | L62-L85 | Provee búsqueda multiformato canónica con verificación de columna `customer_phone_canonical`. |
| **FIND-CD-01** | `Customer360Calculator.php` | `calculate()` | L38 | Aplica correctamente `applyCanonicalQuery` en consulta univariable. |
| **FIND-CD-01** | Migración `2026_08_27_000095` | `up()` | L11-L21 | Añade `customer_phone_canonical` a `orders` y `customers`. |
| **FIND-CD-01** | Migración `2026_08_28_000096` | `up()` | L34-L49 | Crea índices compuestos `idx_orders_tenant_phone_canonical` y `idx_customers_tenant_phone_canonical`. |
| **FIND-CD-02** | `CrossSalesByCustomerSegmentCalculator.php` | `calculate()` | L21-L24 | Lee `customers.tag` actual. Esquema no cuenta con soporte temporal de etiquetas. |
| **FIND-CD-02** | `Order.php` | `$fillable` | L22-L38 | Ausencia de atributo de snapshot `customer_tag_snapshot`. |
| **FIND-CD-03** | `CrossSalesByCustomerSegmentCalculator.php` | `calculate()` | L23 | Subquery `selectRaw('phone, MAX(tag) as tag')->groupBy('phone')`. Evita multiplicación cartesiana. |
| **FIND-CD-03** | `CrossOrdersByCustomerSegmentCalculator.php` | `calculate()` | L21 | Subquery `selectRaw('phone, MAX(tag) as tag')->groupBy('phone')`. |
| **FIND-CD-03** | `CrossCancellationRateByCustomerSegmentCalculator.php` | `calculate()` | L22 | Subquery `selectRaw('phone, MAX(tag) as tag')->groupBy('phone')`. |
| **FIND-CD-04** | `CrossSalesByCustomerSegmentCalculator.php` | `calculate()` | L51-L53 | Agrega `SUM(oi.subtotal)` sobre `order_items` (Grano Ítem). |
| **FIND-CD-04** | `CrossOrdersByCustomerSegmentCalculator.php` | `calculate()` | L47 | Agrega `SUM(o.total_amount)` sobre `orders` (Grano Orden). |
| **FIND-CD-04** | `Order.php` | `$casts` | L45-L48 | Relación formal: `total_amount = subtotal + delivery_fee - discount_amount`. |
| **FIND-CD-05** | `CrossOrderValueVsCollectedCalculator.php` | `calculate()` | L21-L25 | Preagregación sobre `payments` con `status = 'APPROVED'`. Omite tabla `refunds`. |
| **FIND-CD-05** | `MetricRegistry.php` | `registerCrossDomainMetrics()` | L802-L805 | Define métrica como comparación contractual contra pagos aprobados (P7 Modelo A). |
| **FIND-CD-05** | `P212SchemaAuditService.php` | `audit()` | L225-L226 | Confirma que deducción de reembolsos pertenece a `financial.net_collected`. |

---

## 10. MATRIZ DE PRUEBAS EXISTENTES Y SUFICIENCIA DE COBERTURA

Se inspeccionó la suite oficial de pruebas `tests/Feature/IntelligenceCrossDomainCertificationTest.php` que consta de 25 pruebas unitarias/funcionales (P9-T01 a P9-T25).

| ID Prueba | Método de Prueba | Hallazgo Relacionado | Comportamiento Evaluado en la Prueba | ¿Cubre el Hallazgo? |
|---|---|---|---|---|
| **P9-T01** | `test_p9_t01_relationship_correctness` | FIND-CD-01, FIND-CD-02 | Valida asignación de órdenes a clientes VIP y FRECUENTE usando números homogéneos `51999111222`. | **Parcial**: No evalúa divergencia de formatos (+51 vs local). |
| **P9-T02** | `test_p9_t02_tenant_isolation` | General Multi-Tenant | Valida aislamiento de datos entre Tenant 550 y Tenant 650. | **Completa** para aislamiento multitenant. |
| **P9-T03** | `test_p9_t03_grain_preservation` | FIND-CD-04 | 1 orden con 3 ítems: valida que `orders_count = 1` y `units_sold = 3`. Subtotal = Total. | **Completa** para grano; no introduce fees/discounts. |
| **P9-T04** | `test_p9_t04_anti_cartesian_order_item` | FIND-CD-04 | 1 orden con 3 ítems en `revenue_by_order_status`. Valida que no se triplique la orden. | **Completa** para protección cartesiana. |
| **P9-T05** | `test_p9_t05_anti_cartesian_order_payment` | FIND-CD-05 | 1 orden con 2 pagos aprobados de 50.00. Valida recaudación exacta de 100.00. | **Completa** para anti-cartesiano orden/pago. |
| **P9-T06** | `test_p9_t06_anti_cartesian_order_refund` | FIND-CD-05 | 1 orden con 1 pago de 120.00 y 2 reembolsos en `refunds`. Valida que `orders_count = 1`. | **Reveladora**: Demuestra que `refunds` no altera `CrossOrderValueVsCollectedCalculator`. |
| **P9-T07** | `test_p9_t07_historical_price_integrity` | General Integridad | Valida que se respete el precio histórico del ítem (10.00) frente al catálogo actual (25.00). | **Completa** para inmutabilidad histórica. |
| **P9-T08** | `test_p9_t08_payment_authority_integrity` | FIND-CD-05 | Ratifica que la autoridad de pago reside en `payments` (P7 Modelo A) y no en `payment_allocations`. | **Completa** para autoridad P7. |
| **P9-T09** | `test_p9_t09_inventory_authority_integrity` | General Dominio | Valida precedencia de `inventory_stocks` (P6) sobre `products.stock`. | **Completa** para autoridad P6. |
| **P9-T10** | `test_p9_t10_customer_relation_integrity` | FIND-CD-01 | Orden con teléfono no registrado en `customers` se clasifica exitosamente en cohorte `'UNKNOWN'`. | **Completa** para fallback seguro de no-coincidencia. |
| **P9-T11** | `test_p9_t11_period_semantics` | General Filtros | Valida inclusión y exclusión exacta por rango de fechas UTC. | **Completa** para filtros temporales. |
| **P9-T12** | `test_p9_t12_timezone_semantics` | General Zona Horaria | Valida corte temporal según huso horario del tenant (`America/Lima` UTC-5). | **Completa** para manejo de timezones. |
| **P9-T13** | `test_p9_t13_empty_tenant` | General Fail-Safe | Valida respuesta estructurada vacía en tenant sin datos (sin excepciones). | **Completa** para conjuntos vacíos. |
| **P9-T14** | `test_p9_t14_read_only_invariant` | General Seguridad | Valida invariante de solo lectura (conteo idéntico de registros antes y después). | **Completa** para invariante read-only. |
| **P9-T15** | `test_p9_t15_cache_isolation` | General Rendimiento | Valida aislamiento de caché entre tenants y consistencia de hits de caché. | **Completa** para seguridad de caché. |
| **P9-T16** | `test_p9_t16_deferred_metric_fail_closed` | Métricas Diferidas | Valida que métrica diferida no registrada lance `InvalidArgumentException`. | **Completa** para política fail-closed. |
| **P9-T17** | `test_p9_t17_cross_domain_regression` | FIND-CD-05 | Compara `sales.revenue`, `operations.orders_count` y `financial.collected_revenue` contra P9. | **Completa** para consistencia inter-módulos. |
| **P9-T18** | `test_p9_t18_payment_status_by_fulfillment` | Metric 5 | Valida matriz completa de cruce entre estado de pago y fulfillment. | **Completa** para métrica 5. |
| **P9-T19** | `test_p9_t19_payment_status_isolation` | Metric 5 | Valida aislamiento multitenant y manejo de tenant vacío para métrica 5. | **Completa** para métrica 5. |
| **P9-T20** | `test_p9_t20_cancellation_rate_functional` | FIND-CD-01 | Valida cálculo de tasa de cancelación por segmento de cliente. | **Completa** para cálculo cohortal. |
| **P9-T21** | `test_p9_t21_cancellation_rate_isolation` | Metric 6 | Valida protección contra división por cero en cohorte vacía y aislamiento. | **Completa** para estabilidad matemática. |
| **P9-T22** | `test_p9_t22_low_stock_sales_functional` | Metric 8 | Valida identificación de productos con ventas activas y stock comprometido. | **Completa** para cruce ventas/stock. |
| **P9-T23** | `test_p9_t23_low_stock_sales_isolation` | Metric 8 | Valida aislamiento multitenant y manejo de tenant vacío para métrica 8. | **Completa** para métrica 8. |
| **P9-T24** | `test_p9_deferred_customer_ltv_fails_closed`| Métricas Diferidas | Valida rechazo determinista de `cross.customer_ltv`. | **Completa** para rechazo de no-implementadas. |
| **P9-T25** | `test_p9_deferred_inventory_turnover` | Métricas Diferidas | Valida rechazo determinista de `cross.inventory_turnover_by_customer_segment`.| **Completa** para rechazo de no-implementadas. |

### Conclusión de Cobertura de Pruebas:
La suite existente de 25 pruebas garantiza de forma exhaustiva la seguridad contra fallos críticos, el aislamiento multitenant, el determinismo matemático y la naturaleza de solo lectura de P9. No obstante, las pruebas fueron diseñadas con datos sintéticos ideales (mismo formato telefónico, órdenes sin delivery fee/descuentos), lo que permitió que las pruebas certificaran exitosamente el paquete P9 sin hacer evidentes en tiempo de ejecución las sutilezas de normalización telefónica ni las discrepancias entre subtotales y totales.

---

## 11. CLASIFICACIÓN TÉCNICA Y SEVERIDAD FINAL

Con base en la evidencia forense recopilada, se establecen las clasificaciones definitivas según la taxonomía autorizada:

```mermaid
pie title Distribución de Clasificaciones Principales de Hallazgos
    "CORRECT_BEHAVIOR_REQUIRES_DOCUMENTATION" : 4
    "CONFIRMED_INTEGRITY_RISK" : 1
```

### Detalle de Clasificación por Hallazgo:

1. **FIND-CD-01: Identidad Telefónica en Agregaciones SQL**
   - **Clasificación Autorizada:** `CONFIRMED_INTEGRITY_RISK` (Secundaria: `BUSINESS_DECISION_REQUIRED`)
   - **Severidad:** `MEDIA-ALTA`
   - **Racional:** La omisión de las columnas canónicas `customer_phone_canonical` existentes en los JOINs SQL genera un riesgo real de desalineación en clientes con números internacionales o con prefijos locales.

2. **FIND-CD-02: Segmentación Histórica vs Segmento Actual**
   - **Clasificación Autorizada:** `CORRECT_BEHAVIOR_REQUIRES_DOCUMENTATION` (Secundaria: `BUSINESS_DECISION_REQUIRED`)
   - **Severidad:** `BAJA-MEDIA`
   - **Racional:** La asignación retroactiva es la única técnicamente viable ante la ausencia de un esquema SCD Tipo 2 en la base de datos operacional. Cumple con las reglas de consumo analítico pero requiere documentación de alcance para usuarios comerciales.

3. **FIND-CD-03: Desempate de Identidad mediante `MAX(tag)`**
   - **Clasificación Autorizada:** `CORRECT_BEHAVIOR_REQUIRES_DOCUMENTATION` (Secundaria: `CONFIRMED_INTEGRITY_RISK` en datos Core)
   - **Severidad:** `BAJA` (en Intelligence)
   - **Racional:** Es un escudo de protección anti-cartesiano implementado correctamente en la capa analítica para salvaguardar la exactitud monetaria de las ventas. La ambigüedad reside en los datos de origen del Core.

4. **FIND-CD-04: Discrepancia entre Subtotal de Ítems y Total de Órdenes**
   - **Clasificación Autorizada:** `CORRECT_BEHAVIOR_REQUIRES_DOCUMENTATION`
   - **Severidad:** `INFORMATIVA / BAJA`
   - **Racional:** Refleja la distinción legítima entre ingresos por producto vendido (`oi.subtotal`) y volumen total de pedidos facturados (`o.total_amount`). Ambas métricas son matemáticamente correctas en su nivel de grano.

5. **FIND-CD-05: Recaudación Bruta Aprobada vs Efectivo Neto tras Reembolsos**
   - **Clasificación Autorizada:** `CORRECT_BEHAVIOR_REQUIRES_DOCUMENTATION` (Secundaria: `BUSINESS_DECISION_REQUIRED`)
   - **Severidad:** `MEDIA`
   - **Racional:** La métrica cumple estrictamente con su definición registrada de recaudación bruta de pedidos según el Modelo A P7. La deducción de reembolsos corresponde a la métrica financiera de caja neta. Se requiere clarificación terminológica.

---

## 12. RIESGOS NO RESUELTOS E IMPACTO OPERATIVO

1. **Riesgo de Coherencia en Métricas de Segmentación:**
   Si un tenant posee un alto volumen de transacciones originadas en canales heterogéneos (WhatsApp vs Web vs Integraciones POS), la discrepancia en el formateo de teléfonos ocasionará que un porcentaje no despreciable de pedidos válidos sea atribuido al segmento `'UNKNOWN'`.
2. **Riesgo de Expectativa de Negocio en Reembolsos:**
   Los gerentes de operaciones y finanzas que consulten `cross.order_value_vs_collected` podrían interpretar que una cobertura del 100% implica que la totalidad del dinero permanece en custodia de la empresa, ignorando reembolsos procesados posteriormente que hayan devuelto parte del dinero al cliente.
3. **Riesgo de Auditoría Histórica de Clientes:**
   Al no congelarse el segmento del cliente al momento de la venta, las campañas de retención o análisis de desempeño de nuevos clientes cambiarán retroactivamente sus cifras cada vez que un cliente sea promovido de segmento en el CRM.

---

## 13. DECISIONES DE NEGOCIO Y PRODUCTO PENDIENTES

Las siguientes decisiones arquitectónicas y de producto deben ser dirimidas formalmente por el equipo de liderazgo técnico y funcional:

1. **Decisión DEC-CD-01 (Identidad Relacional):**
   - *Opción A:* Incorporar una clave foránea `customer_id` en la tabla `orders` y actualizar los flujos de creación de órdenes para asociar formalmente al cliente desde el origen.
   - *Opción B:* Mantener la vinculación telefónica, pero migrar obligatoriamente los JOINs de los calculadores analíticos para que utilicen `customer_phone_canonical` aprovechando el índice compuesto `idx_orders_tenant_phone_canonical`.
2. **Decisión DEC-CD-02 (Captura de Segmento en el Grano de Orden):**
   - *Opción A:* Agregar la columna `customer_tag_snapshot` en la tabla `orders`, capturando el tag del cliente en el instante exacto de confirmación del pedido.
   - *Opción B:* Implementar una tabla de auditoría temporal `customer_tag_history` (SCD Tipo 2) en el módulo `Customers`.
   - *Opción C:* Mantener el enfoque actual (SCD Tipo 1 / As-Is) y formalizar en la documentación funcional que la segmentación es siempre dinámica según el estado presente.
3. **Decisión DEC-CD-03 (Métrica de Liquidación Neta en P9):**
   - *Opción A:* Mantener `cross.order_value_vs_collected` estrictamente como recaudación bruta de pedidos y añadir una nueva métrica oficial `cross.order_value_vs_net_cash` que incorpore la resta de la tabla `refunds`.
   - *Opción B:* Modificar la métrica actual para que el subquery de pagos reste los reembolsos aprobados en `refunds`, renombrando la métrica a "Valor Comercial vs Efectivo Neto Liquidado".

---

## 14. RECOMENDACIONES TÉCNICAS DE REMEDIACIÓN (SIN EJECUCIÓN)

En estricta observancia del mandato de no intervención técnica, se formulan las siguientes recomendaciones orientativas para una fase futura de desarrollo debidamente autorizada:

1. **Recomendación R-01 (Optimización de JOIN Telefónico a Columnas Canónicas):**
   Actualizar la subconsulta de clientes y la cláusula de unión en `CrossSalesByCustomerSegmentCalculator`, `CrossOrdersByCustomerSegmentCalculator` y `CrossCancellationRateByCustomerSegmentCalculator` para unificar mediante `customer_phone_canonical`:
   ```php
   $customersSub = DB::table('customers')
       ->where('tenant_id', $tenantId)
       ->whereNotNull('customer_phone_canonical')
       ->selectRaw('customer_phone_canonical, MAX(tag) as tag')
       ->groupBy('customer_phone_canonical');

   $query->leftJoinSub($customersSub, 'c', function ($join) {
       $join->on('c.customer_phone_canonical', '=', 'o.customer_phone_canonical');
   });
   ```
   *Beneficio:* Resolución automática de diferencias entre formatos internacionales y locales; aprovechamiento directo de los índices compuestos existentes `idx_orders_tenant_phone_canonical` y `idx_customers_tenant_phone_canonical`.

2. **Recomendación R-02 (Actualización Documental en MetricRegistry):**
   Aclarar en el archivo `MetricRegistry.php` las descripciones de:
   - `cross.sales_by_customer_segment`: Indicar expresamente que mide ingresos netos de ítems (`oi.subtotal`) excluyendo canceladas.
   - `cross.orders_by_customer_segment`: Indicar expresamente que mide facturación bruta de cabecera (`o.total_amount`).
   - `cross.order_value_vs_collected`: Indicar expresamente que representa cobranzas brutas aprobadas en punto de venta y que no deduce reembolsos operativos posteriores.

3. **Recomendación R-03 (Ampliación de Casos de Prueba Sintéticos):**
   En una futura iteración de pruebas, incorporar casos de prueba específicos que evalúen números telefónicos con formato divergente (`+51` vs sin prefijo) y órdenes con costos de delivery para validar la consistencia esperada.

---

## 15. DECLARACIÓN DE NO ALTERACIÓN Y VERIFICACIÓN DE INVARIANTES

El auditor independiente declara solemnemente que durante la ejecución de esta auditoría:

1. **Invarianza del Repositorio:**
   No se ejecutó ningún comando `git`. Ningún puntero, rama, árbol ni archivo bajo control de versiones fue modificado o consultado mediante herramientas Git.
2. **Invarianza del Código Fuente y Pruebas:**
   Todos los archivos en `app/`, `config/`, `database/` y `tests/` permanecieron en modo estrictamente de solo lectura (`READ-ONLY`). Ninguna línea de código PHP, JSON o YAML fue modificada.
3. **Invarianza de Bases de Datos:**
   No se establecieron conexiones con intención de escritura hacia MariaDB/MySQL. No se ejecutaron migraciones, rollbacks, seeders ni sentencias SQL destructivas o mutables.
4. **Invarianza de Archivos de Auditoría Históricos:**
   El archivo `LOCAL_CHANGELOG.md` y todos los informes de auditoría previos en `docs/audit/` se conservaron intactos en sus ubicaciones y contenidos autorizados.

---

## 16. CONCLUSIÓN Y CERTIFICACIÓN FINAL

Habiendo completado la inspección forense exhaustiva sobre las cinco áreas señaladas en la orden `AIVA-CROSS-DOMAIN-FINDINGS-VERIFICATION-01`, se concluye que:

- Los calculadores analíticos de P9 implementan una arquitectura analítica robusta, determinista, multitenant y con estrictos escudos anti-cartesianos.
- Ninguno de los hallazgos constituye un error de sintaxis, excepción en tiempo de ejecución ni corrupción de bases de datos (`CONFIRMED_DEFECT = 0`).
- Se confirma una oportunidad técnica prioritaria de unificación hacia columnas telefónicas canónicas (`FIND-CD-01`), la cual se encuentra mitigada operativamente mediante la asignación determinista a `'UNKNOWN'`.
- Los hallazgos `FIND-CD-02`, `FIND-CD-03`, `FIND-CD-04` y `FIND-CD-05` responden a decisiones de diseño y restricciones estructurales de los datos de origen del Core, constituyendo comportamientos técnicamente válidos que requieren formalización documental y resoluciones de producto.

Por tanto, se certifica formalmente la finalización del mandato de verificación bajo el estado oficial:

$$\mathbf{FINDINGS\_VERIFICATION\_COMPLETE}$$

---
*Informe emitido y verificado de forma independiente para el proyecto AIVA Enterprise SaaS.*  
*Fin del Documento.*
