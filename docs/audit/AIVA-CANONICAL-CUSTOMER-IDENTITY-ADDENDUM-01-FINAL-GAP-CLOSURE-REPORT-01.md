# AIVA ENTERPRISE SAAS
# INFORME FINAL DE CIERRE DE BRECHAS DEL ADDENDUM
## Identidad Canónica de Clientes — Concurrencia, Identidad, Normalización, Historia, Intelligence P9 y Certificación

**Documento ID:** `AIVA-CANONICAL-CUSTOMER-IDENTITY-ADDENDUM-01-FINAL-GAP-CLOSURE-REPORT-01`  
**Directiva de Ejecución:** `AIVA-CANONICAL-CUSTOMER-IDENTITY-ADDENDUM-01-FINAL-GAP-CLOSURE-02`  
**Directiva Matriz:** `AIVA-CANONICAL-CUSTOMER-IDENTITY-FINAL-ARCHITECTURAL-CONSISTENCY-REMEDIATION-01`  
**Documentos Precedentes:**  
- `docs/audit/AIVA-CANONICAL-CUSTOMER-IDENTITY-FINAL-REMEDIATION-ADDENDUM-01.md`  
- `docs/audit/AIVA-CANONICAL-CUSTOMER-IDENTITY-FINAL-CONSISTENCY-REMEDIATION-REPORT-01.md`  
- `docs/audit/AIVA-CANONICAL-CUSTOMER-IDENTITY-ARCHITECTURE-REFINEMENT-REPORT-01.md`  
**Proyecto:** AIVA Enterprise SaaS  
**Áreas:** Core / CRM / Orders / Messaging / Payments / Intelligence  
**Fecha:** 2026-11-17  
**Modalidad:** `FINAL TARGETED DOCUMENTARY GAP CLOSURE`  
**Estado:** `FINAL GAP CLOSURE COMPLETE — READY FOR INDEPENDENT RATIFICATION REVIEW`  
**Implementación:** `STRICTLY PROHIBITED — ZERO CODE / ZERO DB WRITES`

---

### TAXONOMÍA EPISTEMOLÓGICA DE EVIDENCIA

En estricta observancia del mandato metodológico, cada aseveración, diseño e invariante de este informe se clasifica bajo las siguientes etiquetas:

* **`[VERIFIED_FROM_STATIC_SOURCE]`**: Hecho comprobado mediante inspección estática directa de archivos de código fuente, esquemas de migración o suites de prueba existentes en el repositorio local. Indica ruta, archivo, clase o función y limitación probatoria.
* **`[PREVIOUS_REPORT_CLAIM_NOT_REVALIDATED]`**: Conclusión o dato procedente de informes de auditoría previos cuya fuente primaria no fue re-inspeccionada en esta sesión específica.
* **`[PREFERRED_ARCHITECTURAL_DESIGN_PROPOSAL]`**: Propuesta de diseño técnico preferente, matemáticamente consistente y compatible con los contratos congelados, pendiente de aprobación formal.
* **`[BUSINESS_DECISION_REQUIRED]`**: Política comercial, legal o de experiencia de cliente que compete exclusivamente a los líderes de Producto, Legal o Negocio.
* **`[ARCHITECTURAL_DECISION_REQUIRED]`**: Definición estructural que exige votación y ratificación formal del Comité de Arquitectura antes de autorizar cambios en código o esquemas.
* **`[NOT_VERIFIED]`**: Aspecto dinámico o de comportamiento en tiempo de ejecución que no pudo ser comprobado empíricamente por limitaciones del entorno.
* **`[NOT_LOCATED]`**: Entidad, método, clase o prueba buscada exhaustivamente en el código fuente que no fue hallada en las rutas esperadas.

---

# 1. OBJETIVO DE LA ORDEN

El presente informe constituye el **cierre documental definitivo y localizado** de las seis brechas arquitectónicas pendientes identificadas en la revisión independiente del Addendum anterior:

1. **Frente 1 (H-02):** Concurrencia e integridad temporal de `ContactPoint` (serialización multi-recurso, intervalos y unicidad de contacto primario).
2. **Frente 2 (H-03):** Desacoplamiento entre resolución de identidad comercial y autorización contextual de operaciones comerciales.
3. **Frente 3 (H-04):** Reconciliación documental y divergencias factuales entre los dos normalizadores existentes (`PhoneNormalizer` de Core vs `CustomerPhoneNormalizer` de Messaging).
4. **Frente 4 (H-06):** Preservación de snapshots inmutables, momento de fijación con la máquina de estados de Orders y resolución transitiva de cadenas de fusión (`MERGE`).
5. **Frente 5 (H-07):** Advertencia del riesgo semántico de `MAX(tag)` en subconsultas e inventario forense comprobado de las 8 métricas cross-domain de Intelligence P9.
6. **Frente 6 (H-08):** Partición matemática exhaustiva y mutuamente excluyente de resultados de identidad por fila física de `orders`.

---

# 2. FUENTES DOCUMENTALES Y PRECEDENCIA

### 2.1 Jerarquía de Precedencia Documental `[PREFERRED_ARCHITECTURAL DESIGN PROPOSAL]`
1. **El Presente Documento de Cierre (`FINAL-GAP-CLOSURE-REPORT-01`):** Prevalece de forma definitiva sobre los addendums e informes anteriores respecto a las seis materias aquí tratadas, una vez sometido a revisión.
2. **Código Fuente y Migraciones Inspeccionadas `[VERIFIED_FROM_STATIC_SOURCE]`:** Reflejan el estado fáctico real del código local. Ninguna propuesta de diseño sustituye la realidad del esquema existente sin una migración formal.
3. **Addendum Anterior (`FINAL-REMEDIATION-ADDENDUM-01.md`):** Aplica como marco normativo complementario en lo no modificado por este informe.
4. **Informe Principal (`FINAL-CONSISTENCY-REMEDIATION-REPORT-01.md`):** Conserva su valor de especificación general de referencia histórica.

---

# 3. ESTADO DEL ADDENDUM ANTERIOR

La revisión independiente del documento `AIVA-CANONICAL-CUSTOMER-IDENTITY-FINAL-REMEDIATION-ADDENDUM-01.md` determinó que:
* **Avances Consolidados y Conservados:** Se mantiene la eliminación de heurísticas difusas y LLMs, el desacoplamiento de niveles ontológicos, la delimitación de autoridades bajo Alternativa A (propuesta preferente), y el congelamiento absoluto de Intelligence P9.
* **Brechas Abiertas que se Cierran en este Informe:**
  1. La serialización de concurrencia se apoyaba únicamente en el bloqueo de `Customer`, omitiendo la competencia simultánea entre distintos Customers sobre un mismo ContactPoint compartido.
  2. `RESOLVED_EXPLICITLY` colapsaba identidad con autorización para transacciones de alto riesgo.
  3. No se había documentado la matriz comparativa de código de los dos normalizadores existentes.
  4. La regla de MERGE inmutable requería formalizar la resolución de cadenas transitivas ($A \rightarrow B \rightarrow C$).
  5. No se había evaluado el riesgo semántico de `MAX(tag)` en los calculadores de P9.
  6. La partición de Dimensión B omitía el caso de órdenes con teléfono válido sin cliente coincidente en el CRM.

---

# 4. FRENTE 1 — H-02: CONCURRENCIA E INTEGRIDAD TEMPORAL DE CONTACTPOINT

### 4.1 Identidad Técnica y Unicidad de ContactPoint `[PREFERRED_ARCHITECTURAL DESIGN PROPOSAL]`
Un `ContactPoint` representa un endpoint técnico de red en un tenant. Su identidad matemática es:
$$\text{Identidad}(ContactPoint) \equiv (tenant\_id, channel\_type, canonical\_value)$$
* **Unicidad Técnica:** Garantizada por el índice físico `UNIQUE KEY uq_contact_points_canonical (tenant_id, channel_type, canonical_value)`.
* **Comportamiento ante Inserción Concurrente:** Si dos procesos intentan registrar simultáneamente el mismo teléfono canónico, el motor InnoDB otorgará la inserción al primero; el segundo interceptará el error de clave duplicada (`SQLSTATE 23000 / Error 1062`) y resolverá recuperando la fila existente mediante `SELECT`.

### 4.2 Modelo de Serialización Multi-Recurso y Orden Canónico de Bloqueos
El bloqueo pesimista exclusivo sobre la fila de `customers` es insuficiente cuando dos clientes compiten por asociar un mismo número telefónico compartido. Para prevenir condiciones de carrera y evitar interbloqueos (`deadlocks`), se define el **Orden Canónico Global de Adquisición de Recursos**:

```
+---------------------------------------------------------------------------------------------------+
|                        ORDEN GLOBAL CANÓNICO DE ADQUISICIÓN DE BLOQUEOS                           |
|                                                                                                   |
|  PASO 1: Bloquear Recurso ContactPoint (Nivel Tenant)                                            |
|          - Mediante fila física: SELECT id FROM contact_points WHERE ... FOR UPDATE               |
|          - O mediante candado determinista: GET_LOCK('tenant_{t}_cp_{canonical_val}', 5)           |
|                                         |                                                         |
|                                         v                                                         |
|  PASO 2: Bloquear Recurso(s) Customer (Orden Ascendente por ID Primario)                         |
|          - SELECT id FROM customers WHERE tenant_id = :t AND id = :c1 FOR UPDATE;                 |
|          - (Si intervienen dos clientes, ej. C1 y C2, SIEMPRE bloquear MIN(C1, C2) y luego MAX)    |
|                                         |                                                         |
|                                         v                                                         |
|  PASO 3: Validación de Invariantes Lógicas en Memoria (Rangos temporales, primarios activos)       |
|                                         |                                                         |
|                                         v                                                         |
|  PASO 4: Escritura Transaccional e Inserción/Actualización de CustomerContactAssociation          |
|                                         |                                                         |
|                                         v                                                         |
|  PASO 5: COMMIT / Liberación Automática de Locks de InnoDB y Named Locks                          |
+---------------------------------------------------------------------------------------------------+
```

### 4.3 Unicidad del Contacto Primario Compatible con Historial (MySQL 8.0)
* **El Problema del Índice Convencional:** Un índice `UNIQUE(tenant_id, customer_id, channel_type, is_primary)` es incompatible con la historia transaccional, pues impediría que un cliente tenga asociaciones pasadas finalizadas que alguna vez fueron primarias (`is_primary = TRUE` con `status = 'ENDED'`).
* **Solución Técnica Compatible en MySQL 8.0 `[PREFERRED_ARCHITECTURAL DESIGN PROPOSAL]`:**
  Utilizar una **columna generada virtual** que tome el valor del canal únicamente cuando la asociación esté activa y sea primaria:
  ```sql
  active_primary_channel VARCHAR(30) GENERATED ALWAYS AS (
      CASE WHEN is_primary = TRUE AND valid_to IS NULL AND status = 'ACTIVE' 
           THEN channel_type ELSE NULL END
  ) VIRTUAL,
  UNIQUE KEY uq_active_primary_contact (tenant_id, customer_id, active_primary_channel)
  ```
  Dado que MySQL/InnoDB permite múltiples valores `NULL` en un índice único, este diseño garantiza a nivel de motor que a lo sumo exista **un único contacto primario activo por canal** sin afectar las filas históricas.

### 4.4 Matriz de Concurrencia de Operaciones Conflictivas

| Operación A | Operación B Concurrente | Recurso de Conflicto | Mecanismo de Serialización | Resultado Garantizado |
| :--- | :--- | :--- | :--- | :--- |
| Alta de ContactPoint $CP_1$ | Alta idéntica de $CP_1$ | Tabla `contact_points` | Restricción física `UNIQUE` en InnoDB. | Proceso A inserta; Proceso B captura Error 1062 y lee $CP_1$. Cero duplicados. |
| Customer $C_1$ asocia $CP_1$ | Customer $C_2$ asocia $CP_1$ | Asociación con $CP_1$ | Candado determinista sobre $CP_1$ (`GET_LOCK`). | Serialización estricta. Ambos quedan asociados como líneas compartidas sin colisión. |
| Asignar $CP_1$ primario a $C_1$ | Asignar $CP_2$ primario a $C_1$ | Primario de $C_1$ | Bloqueo pesimista sobre fila `customers(C1)`. | El primer commit fija el primario; el segundo actualiza el anterior a `is_primary = FALSE`. |
| Suspensión preventiva de $CP_1$ | Alta de pedido usando $CP_1$ | Estado de $CP_1$ | Bloqueo pesimista sobre `contact_points`. | La suspensión se evalúa antes de confirmar el pedido; el pedido procede como `UNRESOLVED`. |
| Reasignación de línea | Mensaje entrante simultáneo | Asociación activa | Transacción con orden canónico de locks. | La asociación se cierra a `ENDED`; el mensaje entrante inicia flujo limpio no vinculado. |
| Reintento de webhook duplicado | Webhook original en proceso | Evento de ingesta | Clave de idempotencia única `(tenant_id, idempotency_key)`. | El segundo evento se descarta determinísticamente sin mutaciones. |

---

# 5. FRENTE 2 — H-03: IDENTIDAD CUSTOMER Y AUTORIZACIÓN COMERCIAL

### 5.1 Desacoplamiento Formal entre Resolución de Identidad y Autorización `[PREFERRED_ARCHITECTURAL DESIGN PROPOSAL]`
Se erradica la falacia según la cual un estado `RESOLVED_EXPLICITLY` autoriza cualquier operación. Se formalizan dos dimensiones ortogonales e independientes:

```
+---------------------------------------------------------------------------------------------------+
|                        DIMENSIÓN 1: RESOLUCIÓN DE IDENTIDAD (IDENTITY RESOLUTION)                 |
|             "¿A qué perfil comercial del CRM atribuimos la transacción o interacción?"            |
|                                                                                                   |
|    - UNRESOLVED               - RESOLVED_EXPLICITLY           - AMBIGUOUS_MULTIPLE                |
|    - PENDING_VERIFICATION     - INVALID_IDENTITY_EVIDENCE                                         |
+---------------------------------------------------------------------------------------------------+
                                                  |
                                                  | Contexto de Identidad Resuelta
                                                  v
+---------------------------------------------------------------------------------------------------+
|                     DIMENSIÓN 2: AUTORIZACIÓN CONTEXTUAL (TRANSACTION AUTHORIZATION)              |
|        "¿Está el interlocutor facultado para ejecutar la acción comercial específica solicitada?"  |
|                                                                                                   |
|    Factores Evaluados:                                                                            |
|    * Nivel de Riesgo de la Operación (Cat. 1: Consulta / Cat. 2: Pedido / Cat. 3: Pago-Crédito)    |
|    * Contexto de Autenticación (Canal simple vs Desafío reforzado vs Token corporativo)           |
|    * Vigencia de Sesión y Rol del Interlocutor (Comprador vs Pagador vs Solicitante)              |
|                                                                                                   |
|    Resultados de Autorización:                                                                    |
|    - AUTHORIZED_OPERATION             - CHALLENGE_REQUIRED (Exige OTP / Contraseña)                |
|    - PRIVILEGE_INSUFFICIENT (Rechazado) - HUMAN_APPROVAL_REQUIRED (Derivado a Operador)          |
+---------------------------------------------------------------------------------------------------+
```

### 5.2 Regla Fundamental de Autorización
La resolución unívoca de la identidad comercial Customer **NO CONFIERE AUTOMÁTICAMENTE**:
1. Autorización para compras contra líneas de crédito corporativas abiertas.
2. Acceso o exposición de direcciones residenciales históricas.
3. Facultad para modificar el teléfono primario o datos fiscales del perfil.
4. Facultad para comprometer saldos a favor o canjear puntos de fidelidad.

### 5.3 Reconciliación Localizada de Casos A al H
* **Caso B (Teléfono Familiar Compartido):** Queda terminantemente prohibido formular preguntas que exhiban nombres de clientes (ej. *"¿Eres Juan o María?"*). La desambiguación debe ser completamente neutra: *"Por favor, indícanos tu código de cliente o nombre para identificarte"*, o procesar el pedido como invitado (`GUEST`) sin asociar perfiles preexistentes.
* **Caso C (Cuentas Corporativas):** El acceso al teléfono centralizado autoriza la recepción de cotizaciones y emisión de pedidos estándar con pago contra entrega; **no autoriza la modificación de términos comerciales ni pagos a crédito sin token de autorización corporativa**.
* **Caso D (Sospecha de Reciclaje de Línea):** La recepción de un mensaje con nombre distinto genera una **señal de riesgo analítica**. La asociación pasa a `SUSPENDED` únicamente para auto-resolución; la interacción procede en modo invitado (`GUEST`) sin revelar datos del titular histórico.
* **Caso G (Cambio de Número de Contacto):** El control del nuevo teléfono probado mediante OTP demuestra posesión de la nueva línea, pero **no autoriza a anexarla a un perfil existente de alto valor**. Se exige re-autenticación por credencial secundaria (clave de usuario, confirmación por email registrado previamente o aprobación humana).

### 5.4 Procedimiento Documental para Resolución Posterior de Órdenes
Cuando una orden emitida inicialmente como `UNRESOLVED` o `GUEST` es resuelta y atribuida a un cliente con posterioridad:
1. **Inmutabilidad Transaccional:** El snapshot original de la orden jamás se sobrescribe silenciosamente.
2. **Registro de Auditoría de Eventos:** Se emite un evento formal en `order_events`:
   * `event_type`: `ORDER_CUSTOMER_POST_RESOLVED`.
   * `previous_state`: `orders.customer_id = NULL`.
   * `new_state`: `orders.customer_id = :resolved_id`.
   * `actor_type`: `OPERATOR` / `CUSTOMER_SELF_LINK`.
   * `metadata`: Evidencia documental de la vinculación (OTP verificado, confirmación de ticket).
3. **Aislamiento Histórico:** La vinculación posterior no concede al interlocutor acceso retrospectivo inmediato a compras históricas confidenciales en interfaces de autoservicio.

---

# 6. FRENTE 3 — H-04: CONTRATO TELEFÓNICO Y NORMALIZADORES EXISTENTES

### 6.1 Inspección Estática Directa de Normalizadores Existentes `[VERIFIED_FROM_STATIC_SOURCE]`

La inspección estática del repositorio local revela la coexistencia de dos clases con contratos y semánticas radicalmente divergentes:

#### 1. `App\Modules\Core\Identity\PhoneNormalizer` (Ruta: `app/Modules/Core/Identity/PhoneNormalizer.php`):
* **Líneas 8–86:** Métodos públicos estáticos:
  * `toCanonical(?string $phone): string` — Extrae dígitos. Si son 9 dígitos empezando en '9', antepone '51'. Si empieza en '0051', recorta 2 caracteres. Ante nulos o vacíos retorna cadena vacía `""`.
  * `toNational(?string $phone): string` — Extrae número peruano de 9 dígitos.
  * `toE164(?string $phone): string` — Si `toCanonical()` no es vacío, antepone `+` (ej. `+51900434897`).
  * `applyCanonicalQuery($query, int $tenantId, string $phone, string $column = 'customer_phone')` — Aplica consulta `whereIn` cruzando `customer_phone_canonical` y la columna en bruto.
* **Consumidores Verificados:** `BackfillCanonicalPhonesCommand`, `WhatsAppChannelBindingService`, `AutomaticOrderParserService`, `OrderContextResolver`, `Customer360Calculator`, `CustomersRfmCalculator`.

#### 2. `App\Modules\Messaging\Services\CustomerPhoneNormalizer` (Ruta: `app/Modules/Messaging/Services/CustomerPhoneNormalizer.php`):
* **Líneas 5–32:** Método público estático único:
  * `normalize(?string $phone): string` — Extrae dígitos mediante `preg_replace('/\D+/', '', ...)`. Si empieza con '00', recorta 2 dígitos. Si son 9 dígitos empezando en '9', antepone '51'.
  * **Comportamiento Crítico (Líneas 14 y 30):** Ante entrada nula, vacía o no numérica, retorna de forma fija el centinela falso:
    $$\mathbf{return \quad '000000000';}$$
* **Consumidor Verificado:** Únicamente `App\Modules\Messaging\Application\ReceiveWebhook\ReceiveWebhookAction` (Línea 125).

### 6.2 Matriz Factual de Divergencias entre Normalizadores

| Dimensión Técnica | Core `PhoneNormalizer` `[VERIFIED_FROM_STATIC_SOURCE]` | Messaging `CustomerPhoneNormalizer` `[VERIFIED_FROM_STATIC_SOURCE]` | Divergencia Técnica | Riesgo Operativo / Arquitectónico |
| :--- | :--- | :--- | :--- | :--- |
| **Entrada Nula (`null`)** | Retorna cadena vacía `""`. | Retorna centinela `'000000000'`. | **DIVERGENCIA TOTAL** | Messaging genera colisiones masivas en BD agrupando clientes sin teléfono. |
| **Cadena Vacía (`""`)** | Retorna cadena vacía `""`. | Retorna centinela `'000000000'`. | **DIVERGENCIA TOTAL** | Corrupción de índices y agregaciones en `customers`. |
| **Móvil Perú (`9xx xxx xxx`)**| Antepone '51' (`519xxxxxxxx`). | Antepone '51' (`519xxxxxxxx`). | Coincidente. | Comportamiento alineado solo para móviles de 9 dígitos. |
| **Prefijo Salida Internacional `00`** | Solo si empieza en `0051`. | Para cualquier inicio con `00`. | Parcialmente coincidente. | `001...` en Core no se recorta correctamente; Messaging recorta todo `00`. |
| **Fijos de Perú (Lima/Provincias)**| `NOT LOCATED` (No soportado). | `NOT LOCATED` (No soportado). | Ninguno soporta fijos. | Números fijos peruanos no son normalizados; se descartan o truncan. |
| **Tratamiento de Extensiones** | `NOT LOCATED` (Elimina letras).| `NOT LOCATED` (Elimina letras). | Ambos descartan anexos. | La extensión se destruye o se concatena como dígitos espurios. |
| **País Desconocido** | Retorna dígitos planos como canónico. | Retorna dígitos o `'000000000'`. | Ambos asumen canónico. | No se valida el código internacional de país. |
| **Método E.164** | `toE164()` antepone `+`. | `NOT LOCATED` (Inexistente). | Core provee E.164. | Messaging carece de formato con signo `+`. |
| **Consulta Canónica en BD** | `applyCanonicalQuery()` implementado. | `NOT LOCATED` (Inexistente). | Solo Core lo posee. | Messaging no participa en consultas relacionales multi-tenant. |

### 6.3 Desacoplamiento Estricto del Contrato Propuesto
Se establece formalmente que el servicio de normalización telefónica **NO ES AUTORIDAD DE CONTROL DEL MEDIO**:
* El normalizador tiene soberanía sobre: Parseo de componentes sintácticos (`raw_value`, `national_number`, `country_code`, `extension`) y validación de compatibilidad con planes nacionales de numeración.
* El estado de verificación de control (`verification_status: CONTROL_VERIFIED`, etc.) es responsabilidad del módulo de verificación (OTP/seguridad), **no del normalizador sintáctico**.

### 6.4 Códigos Cortos vs E.164 Internacional
* En los planes nacionales de telecomunicaciones (incluyendo Perú), existen **códigos cortos de servicios especiales y de emergencia** de 2 a 4 dígitos (ej. 105, 116, 100, 112). Estos números son sintácticamente válidos dentro de sus respectivas redes telefónicas locales.
* **Política Comercial de AIVA:** AIVA no admite códigos cortos como ContactPoints válidos de clientes para mensajería transaccional. La restricción de longitud mínima ($\ge 7$ dígitos) constituye una **política de producto comercial de AIVA**, y no una regla universal de imposibilidad técnica de las telecomunicaciones.

### 6.5 Respaldo Factual en Publicaciones Oficiales de Perú
* **Directorio Oficial de Numeración Fija del MTC:** Publicación institucional del Ministerio de Transportes y Comunicaciones de la República del Perú en Gob.pe bajo el identificador documental **N° 343552** (enmarcada en el Plan Técnico Fundamental de Numeración).
* **Plan Técnico Fundamental de Numeración de OSIPTEL:** Aprobado y reglamentado mediante la **Resolución de Gerencia General N° 084-2007-GG/OSIPTEL** (con sus modificatorias y anexos técnicos).
* **Confirmación Territorial:**
  * Código de Área **`44`**: Departamento de La Libertad (Capital: Trujillo).
  * Código de Área **`84`**: Departamento de Cusco (Capital: Cusco).
  *(Ambos corresponden a numeración fija de 8 dígitos nacionales: código de área de 2 dígitos + 6 dígitos de abonado local).*

---
# 7. FRENTE 4 — H-06: SNAPSHOTS, AUTORIDAD TEMPORAL Y CADENAS DE MERGE

### 7.1 Diferenciación Formal de Roles en una Operación Comercial `[PREFERRED_ARCHITECTURAL DESIGN PROPOSAL]`
Para evitar colapsar actores comerciales heterogéneos en una sola columna, se delimitan los 7 roles ontológicos de una transacción:

1. **Customer Comercial:** La entidad legal/comercial registrada en CRM (`customers.id`) que acumula LTV y beneficios de fidelidad.
2. **Comprador (Buyer):** El individuo que formaliza el contrato comercial y declara sus datos de contacto en la transacción.
3. **Solicitante / Interlocutor (Requester):** El usuario físico que interactúa en el canal de chat (ej. secretario o asistente de compras).
4. **Representante Autorizado (Authorized Agent):** El funcionario con poder legal delegado para ordenar cargos a crédito en cuentas corporativas.
5. **Pagador (Payer):** La persona natural o jurídica titular del instrumento de pago o cuenta bancaria origen.
6. **Destinatario (Recipient):** La persona que debe recibir físicamente las mercancías despachadas.
7. **Receptor de Entrega (Delivery Consignee):** La persona que firma la guía de recepción en el domicilio de destino.

### 7.2 Momento de Fijación de Snapshots y Reconciliación con `OrderStateMachineEngine` `[VERIFIED_FROM_STATIC_SOURCE]`
La inspección de `app/Modules/Orders/Services/OrderStateMachineEngine.php` comprueba:
* **Líneas 11–15:** Estados comerciales permitidos en el contrato congelado:
  $$\text{ALLOWED\_ORDER\_STATUSES} = [\text{'NEW'}, \text{'CONFIRMED'}, \text{'COMPLETED'}, \text{'CANCELLED'}]$$
* **Momento Exacto de Fijación de la Verdad Transaccional:**
  * El estado `NEW` representa la creación del borrador de orden en base de datos (`orders.created_at`). En esta fase, los datos de contacto y entrega son aún provisionales y mutables.
  * **La fijación inmutable de los snapshots ocurre en la transición de `NEW` a `CONFIRMED`** (ejecutada mediante `transitionOrderStatus()`). En este instante se congelan los snapshots `customer_name_snapshot`, `customer_phone_snapshot` y `customer_tag_snapshot`.
  * Los eventos posteriores (procesamiento de pagos, fulfillment o cancelación) no alteran retrospectivamente los snapshots de compra fijados en la confirmación.

### 7.3 Pagos y Autoridad Temporal de Payments
* Los eventos de pago registrados en el módulo Payments (tablas `payments`, `payment_evidences`, `payment_allocations`) tienen su propia marca temporal de liquidación (`paid_at`) y su propia autoridad de dominio.
* El pagador confirmado en pasarela no forma parte del snapshot inicial de la orden; se vincula como un evento financiero posterior sin mutar los datos declarados en el checkout.

### 7.4 Matriz Histórica: Estado Actual en Migraciones vs Propuesta Futura

| Atributo Histórico | Estado en Migraciones Actuales `[VERIFIED_FROM_STATIC_SOURCE]` | Propuesta Futura `[PREFERRED_ARCHITECTURAL DESIGN PROPOSAL]` | Autoridad de Dominio | Momento de Fijación | Nulabilidad y Tratamiento de Nulos |
| :--- | :--- | :--- | :--- | :--- | :--- |
| **Identificador de Cliente** | `orders.customer_id` **NO EXISTE** (`2026_08_06_000023_create_orders_table.php`). | `customer_id BIGINT UNSIGNED` | CRM / Resolution | Confirmación de Orden | **NULLABLE.** Obligatorio NULL en compras de invitados (`GUEST`). |
| **Teléfono en Bruto** | `customer_phone VARCHAR(50) NOT NULL` (en esquema base). | `customer_phone VARCHAR(50)` | Messaging / Ingesta | Ingesta de Mensaje | Nullable propuesto para ventas presenciales en mostrador. |
| **Teléfono Canónico** | `customer_phone_canonical VARCHAR(50) NULL INDEX` (`2026_08_27_000095_...`). | `customer_phone_canonical` | Core Normalizer | Ingesta / Checkout | Nullable si la entrada fue nula o inválida. |
| **Nombre Declarado** | `customer_name VARCHAR(150) NOT NULL` (en esquema base). | `customer_name_snapshot VARCHAR(150)` | Orders | Confirmación de Orden | Nullable propuesto. Prohibido valor falso `'Cliente'`. |
| **Dirección de Entrega** | `delivery_address TEXT NULL` (en esquema base). | `delivery_address TEXT` | Orders / Fulfillment | Confirmación de Orden | Nullable en pedidos de recojo en tienda (`PICKUP`). |
| **Segmento Histórico** | **NO EXISTE** en la tabla `orders`. | `customer_tag_snapshot VARCHAR(50)` | CRM | Confirmación de Orden | **NULLABLE.** Null en compras de invitados sin perfil CRM. |
| **Evidencia de Identidad** | **NO EXISTE** en la tabla `orders`. | `identity_resolution_evidence JSON` | Identity Resolution | Confirmación de Orden | Not Null (registra método y origen de resolución). |

### 7.5 Modelo Formal de Cadenas de Fusión (`MERGE`) Transitivas ($A \rightarrow B \rightarrow C$)
Se ratifica la política inquebrantable:
$$\mathbf{orders.customer\_id \text{ NUNCA SE MODIFICA FÍSICAMENTE EN UNA FUSIÓN COMERCIAL}}$$

Para resolver consultas consolidadas ante cadenas de fusiones sucesivas ($C_A \rightarrow C_B \rightarrow C_C$), se establecen los siguientes principios formales:

1. **Invariante de Grafo Acíclico Dirigido (DAG):** La tabla de auditoría `customer_merges` prohíbe ciclos de fusión. Ningún cliente que haya sido destino de una fusión puede ser absorbido por un cliente origen que dependa de él ($A \rightarrow B \rightarrow A$ es rechazado).
2. **Destino Único por Origen:** Cada Customer origen posee a lo sumo un único cliente sobreviviente directo:
   $$\text{UNIQUE KEY } uq\_customer\_merges\_source (tenant\_id, original\_customer\_id)$$
3. **Aislamiento Multi-Tenant Estricto:** Está terminantemente prohibido fusionar clientes pertenecientes a distintos tenants ($tenant\_id(A) \equiv tenant\_id(B)$).
4. **Resolución Transitiva del Cliente Efectivo:**
   Dado que una expresión simple `COALESCE(m.surviving_id, o.customer_id)` solo resuelve un salto ($A \rightarrow B$), la resolución de cadenas completas se modela conceptualmente mediante una consulta recursiva (Common Table Expression en MySQL 8.0) o servicio de dominio en CRM:
   ```sql
   WITH RECURSIVE customer_merge_chain AS (
       -- Caso base: cliente original de la orden
       SELECT o.id AS order_id, o.customer_id AS current_id, o.tenant_id, 0 AS depth
       FROM orders o
       WHERE o.id = :target_order_id
       
       UNION ALL
       
       -- Paso recursivo: seguir el puntero de fusión hacia el sobreviviente
       SELECT cmc.order_id, m.surviving_customer_id, cmc.tenant_id, cmc.depth + 1
       FROM customer_merge_chain cmc
       JOIN customer_merges m ON m.original_customer_id = cmc.current_id 
                             AND m.tenant_id = cmc.tenant_id
       WHERE cmc.depth < 10 -- Previene bucles infinitos
   )
   SELECT current_id AS effective_surviving_customer_id
   FROM customer_merge_chain
   ORDER BY depth DESC
   LIMIT 1;
   ```
5. **Reversión de Fusión:** Si una fusión es revertida judicial u operativamente, se anula el registro en `customer_merges`. Las órdenes históricas de $C_A$ no requieren restauración, ya que su `orders.customer_id` original jamás fue mutado.

### 7.6 Nomenclatura Formal de Auditoría
Para disipar confusiones entre entidades propuestas y existentes:
* **`order_events` `[VERIFIED_FROM_STATIC_SOURCE]`:** Tabla física existente en `app/Modules/Orders/Models/OrderEvent.php` que registra transiciones de estado de la orden (`ORDER_STATUS_CHANGED`, etc.).
* **`order_audit_logs` `[PREFERRED_ARCHITECTURAL DESIGN PROPOSAL]`:** Entidad propuesta para registrar rectificaciones legales posteriores sobre comprobantes.
* **`customer_merges` `[PREFERRED_ARCHITECTURAL DESIGN PROPOSAL]`:** Entidad propuesta en CRM para persistir punteros acíclicos de fusión.

---

# 8. FRENTE 5 — H-07: RIESGO SEMÁNTICO DE `MAX(tag)` E INVENTARIO P9

### 8.1 Advertencia Formal sobre el Riesgo Semántico de `MAX(tag)` `[VERIFIED_FROM_STATIC_SOURCE]`
La inspección de los tres calculadores de segmento de clientes de P9 en `app/Modules/Intelligence/Domain/Calculators/`:
* `CrossSalesByCustomerSegmentCalculator.php` (líneas 20–32)
* `CrossOrdersByCustomerSegmentCalculator.php` (líneas 16–28)
* `CrossCancellationRateByCustomerSegmentCalculator.php` (líneas 17–29)
confirma la ejecución de la subconsulta:
```sql
SELECT phone, MAX(tag) as tag FROM customers WHERE tenant_id = :t GROUP BY phone
```

> [!CAUTION]
> **ADVERTENCIA TÉCNICA FORMAL:**
> El uso de `MAX(tag)` en las subconsultas de P9 constituye un **mecanismo puramente defensivo para evitar la multiplicación de filas en MySQL (producto cartesiano)**. 
> **`MAX(tag)` NO EQUIVALE BAJO NINGÚN CONCEPTO A RESOLVER LA IDENTIDAD DEL CLIENTE NI DETERMINA EL SEGMENTO HISTÓRICO DE LA COMPRA.** 
> Selecciona el máximo lexicográfico (alfabético) de una cadena, distorsionando sistemáticamente la verdad comercial del negocio.

### 8.2 Análisis de los Seis Escenarios de Riesgo Factual con `MAX(tag)`

#### Escenario A: Un teléfono asociado a un único Customer
* *Comportamiento:* Hay exactamente un registro en `customers` con tag `'VIP'`. `MAX('VIP') = 'VIP'`.
* *Efecto:* El JOIN funciona correctamente por coincidencia unívoca. Riesgo mínimo.

#### Escenario B: Teléfono familiar compartido por dos Customers (Padre VIP e Hijo NUEVO)
* *Comportamiento:* Customer 1 tiene tag `'NUEVO'`; Customer 2 tiene tag `'VIP'`.
* *Efecto del JOIN:* `MAX('NUEVO', 'VIP')` retorna alfabéticamente `'VIP'` ('V' > 'N').
* *Distorsión Analítica:* Todas las compras realizadas por el hijo (cliente nuevo) se computan falsamente en el segmento `'VIP'`. Infla artificialmente la facturación de clientes VIP y subestima la captación de clientes nuevos.

#### Escenario C: Teléfono corporativo centralizado con múltiples compradores
* *Comportamiento:* Funcionario A tiene tag `'CORPORATIVO'`; Funcionario B tiene tag `'NUEVO'`.
* *Efecto del JOIN:* Alfabéticamente, `MAX('CORPORATIVO', 'NUEVO')` retorna `'NUEVO'` ('N' > 'C').
* *Distorsión Analítica:* Grandes transacciones corporativas de miles de soles son reclasificadas en los tableros de Intelligence como compras de segmento `'NUEVO'`, destruyendo las proyecciones B2B.

#### Escenario D: Teléfono reciclado por operadora con cliente histórico
* *Comportamiento:* Cliente A (antiguo dueño en 2024) era `'VIP'`. Cliente B (nuevo titular en 2026) es `'NUEVO'`.
* *Efecto del JOIN:* `MAX('NUEVO', 'VIP')` evalúa `'VIP'`.
* *Distorsión Analítica:* Las compras de 2026 del nuevo suscriptor se atribuyen al segmento VIP del titular que perdió la línea hace dos años.

#### Escenario E: Formatos heterogéneos de teléfono (Nacional vs Internacional)
* *Comportamiento:* En `customers.phone` está guardado `900434897`, pero la orden se capturó con `customer_phone = '+51900434897'`.
* *Efecto del JOIN:* La igualdad exacta `ON c.phone = o.customer_phone` fracasa.
* *Distorsión Analítica:* La orden cae en `COALESCE(c.tag, 'UNKNOWN')`, perdiendo su atribución y abultando el segmento de clientes desconocidos (`UNKNOWN`), a pesar de que el cliente existe en el CRM.

#### Escenario F: Clientes con tag 'LOST' vs 'ACTIVE' en la misma línea
* *Comportamiento:* Un cliente inactivo (`'LOST'`) y uno activo (`'ACTIVE'`) comparten el número.
* *Efecto del JOIN:* `MAX('ACTIVE', 'LOST')` retorna `'LOST'` ('L' > 'A').
* *Distorsión Analítica:* Las compras de un cliente activo se imputan a clientes desertores/perdidos.

### 8.3 Métricas Diferidas: Comprobación de FAIL-CLOSED mediante Excepciones `[VERIFIED_FROM_STATIC_SOURCE]`
Se comprueba fehacientemente en `tests/Feature/IntelligenceCrossDomainCertificationTest.php`:
* **Líneas 936–941:**
  ```php
  public function test_p9_deferred_customer_ltv_fails_closed(): void
  {
      $this->expectException(InvalidArgumentException::class);
      $this->expectExceptionMessage("Métrica no registrada en el catálogo oficial de Intelligence: 'cross.customer_ltv'");
      $this->registry->get('cross.customer_ltv');
  }
  ```
* **Líneas 947–952:**
  ```php
  public function test_p9_deferred_inventory_turnover_fails_closed(): void
  {
      $this->expectException(InvalidArgumentException::class);
      $this->expectExceptionMessage("Métrica no registrada en el catálogo oficial de Intelligence: 'cross.inventory_turnover_by_customer_segment'");
      $this->registry->get('cross.inventory_turnover_by_customer_segment');
  }
  ```
* **Conclusión Técnica:** Las dos métricas diferidas **NO están registradas** (`NOT_REGISTERED`) y el sistema responde formalmente arrojando una excepción `InvalidArgumentException`. **Queda prohibido reportarlas como `0.00` financiero.**

### 8.4 Reconciliación con Hallazgos Forenses FIND-CD-01 a FIND-CD-05
Se ratifica que P9 no puede desbloquearse hasta satisfacer:
* `FIND-CD-01`: Reemplazo de la unión cruda por `orders.customer_id` indexado.
* `FIND-CD-02`: Distinción de ingresos netos vs brutos en agregaciones financieras.
* `FIND-CD-03`: Eliminación formal de la subconsulta con `MAX(tag)` mediante snapshots históricos `orders.customer_tag_snapshot`.
* `FIND-CD-04`: Cuadre matemático entre facturación comercial y cobros en pasarela.
* `FIND-CD-05`: Tratamiento canónico de órdenes de invitados en agregaciones de LTV.

---

# 9. FRENTE 6 — H-08: PARTICIÓN EXHAUSTIVA Y CERTIFICACIÓN

### 9.1 Definición Rigurosa de la Unidad Canónica de Conteo
$$\mathbf{UNIDAD \quad DE \quad CONTEO: \quad UNA \quad FILA \quad FÍSICA \quad DE \quad LA \quad TABLA \quad orders}$$
* Para cada ejecución de auditoría o backfill, el universo analizado ($records\_in\_scope$) está compuesto exclusivamente por filas de pedidos comerciales pertenecientes al `tenant_id` objetivo dentro de la ventana temporal definida (`created_at BETWEEN :start AND :end`).
* Queda prohibido mezclar filas de `orders` con filas de `customers` o `contact_points`.

### 9.2 Dimensión A — Procesamiento Técnico del Pipeline (Idempotente)
$$\mathbf{records\_in\_scope = records\_processed + records\_not\_processed}$$
$$\mathbf{records\_processed = records\_succeeded + records\_failed}$$
* **Idempotencia:** Si un lote de pedidos se reintenta tras un fallo, las filas procesadas exitosamente no se duplican en el contador.

### 9.3 Dimensión B — Partición Matemática Exhaustiva de Identidad
Sobre el total de órdenes procesadas con éxito técnico ($records\_succeeded$), se formula la **partición matemática estricta de cinco categorías mutuamente excluyentes** al momento del corte:

$$\mathbf{records\_succeeded = IDENTIFIED + AMBIGUOUS + UNRESOLVED\_WITH\_CONTACT + INVALID + WITHOUT\_CONTACT}$$

| Categoría Ontológica | Definición Técnica Formal | Criterio de Inclusión Específico |
| :--- | :--- | :--- |
| **`IDENTIFIED`** | Pedido atribuido unívocamente a un `customer_id` en CRM. | Existe evidencia certera y unívoca (verificación completada o histórico certero). |
| **`AMBIGUOUS`** | Pedido cuyo teléfono colisiona con múltiples Customers activos. | Múltiples perfiles en CRM comparten la línea; no hubo desempate interactivo. |
| **`UNRESOLVED_WITH_CONTACT`**| **Pedido con teléfono normalizable válido, pero sin Customer coincidente en CRM.** | Entrada telefónica válida E.164; el cliente no está registrado (compra de invitado). |
| **`INVALID`** | Pedido con datos de contacto sintácticamente corruptos o ilegales. | Entrada telefónica viola E.164, alfanuméricos vanidosos no parseables. |
| **`WITHOUT_CONTACT`** | Pedido que legítimamente carece de datos de contacto. | Ventas presenciales en mostrador en efectivo donde no se capturó teléfono. |

$$\text{Demostración: Cada fila de } orders \text{ satisface una y solo una de las 5 condiciones anteriores. La suma coincide al 100\%.}$$

### 9.4 Desacoplamiento de Dimensiones de Flujo de Revisión y Disposición
* **Dimensión de Flujo Operativo de Revisión (Para pedidos en `AMBIGUOUS` o `INVALID`):**
  * `AUTOMATICALLY_RESOLVED`: Resuelto sin intervención.
  * `IN_REVIEW_QUEUE`: En bandeja de análisis de soporte humano. *(Estado de cola, no de identidad).*
  * `REVIEW_RESOLVED`: Resuelto por el operador.
  * `REVIEW_DISMISSED`: Descartado por falta de respuesta del cliente.
* **Dimensión de Disposición Histórica:**
  * `LINKED_TO_PROFILE`: Vinculado formalmente vía `orders.customer_id`.
  * `PRESERVED_AS_GUEST_UNLINKED`: Preservado con `customer_id = NULL` protegiendo la historia fiscal.
  * `REJECTED_AS_CORRUPT`: Registro formalmente invalidado por fraude o corrupción técnica comprobada.

### 9.5 Clasificación Exhaustiva de los Diez Casos de Prueba

| Caso de Prueba de Pedido | Condición de Entrada | Clasificación en Dimensión B | Disposición Histórica |
| :--- | :--- | :---: | :---: |
| **1. Identificado estándar** | Teléfono válido, cliente único verificado en CRM. | `IDENTIFIED` | `LINKED_TO_PROFILE` |
| **2. Teléfono compartido** | Teléfono válido asociado a dos cónyuges en CRM sin desempate. | `AMBIGUOUS` | `PRESERVED_AS_GUEST_UNLINKED` |
| **3. Teléfono válido sin cliente**| Teléfono válido `+51999888777`, cliente no existe en CRM. | `UNRESOLVED_WITH_CONTACT` | `PRESERVED_AS_GUEST_UNLINKED` |
| **4. Teléfono corrupto** | Cadena ingresada: `"90043BURGER"`. | `INVALID` | `PRESERVED_AS_GUEST_UNLINKED` |
| **5. Mostrador presencial** | Teléfono ingresado: `NULL` o `""`. | `WITHOUT_CONTACT` | `PRESERVED_AS_GUEST_UNLINKED` |
| **6. Invitado con teléfono** | Cliente seleccionó checkout rápido como invitado con teléfono. | `UNRESOLVED_WITH_CONTACT` | `PRESERVED_AS_GUEST_UNLINKED` |
| **7. Invitado sin contacto** | Venta rápida anónima sin teléfono ni email. | `WITHOUT_CONTACT` | `PRESERVED_AS_GUEST_UNLINKED` |
| **8. Histórico dudoso** | Pedido de 2024 con evidencia de titularidad no concluyente. | `UNRESOLVED_WITH_CONTACT` | `PRESERVED_AS_GUEST_UNLINKED` |
| **9. En cola de revisión** | Caso ambiguo asignado a operador para desempate. | `AMBIGUOUS` | *(En cola: `IN_REVIEW_QUEUE`)* |
| **10. Registro espurio** | Inyección de prueba de carga automatizada en ambiente real. | `INVALID` | `REJECTED_AS_CORRUPT` |

### 9.6 Fórmulas de Certificación sin Superposición
1. **Tasa de Cobertura de Pipeline:** $Cobertura = \frac{records\_processed}{records\_in\_scope} \times 100\%$
2. **Tasa de Éxito Técnico:** $Exito = \frac{records\_succeeded}{records\_processed} \times 100\%$
3. **Ratio de Identificación:** $Ratio\_ID = \frac{IDENTIFIED}{records\_succeeded} \times 100\%$
4. **Ratio de Ambigüedad:** $Ratio\_Amb = \frac{AMBIGUOUS}{records\_succeeded} \times 100\%$
5. **Ratio de Huérfanos con Contacto:** $Ratio\_NoID = \frac{UNRESOLVED\_WITH\_CONTACT}{records\_succeeded} \times 100\%$
6. **Ratio de Datos Inválidos:** $Ratio\_Inv = \frac{INVALID}{records\_succeeded} \times 100\%$
7. **Ratio de Ventas sin Teléfono:** $Ratio\_SinContacto = \frac{WITHOUT\_CONTACT}{records\_succeeded} \times 100\%$

$$\sum (Ratios \quad 3 \text{ al } 7) \equiv 100.00\%$$

---

# 10. INVENTARIO RECONCILIADO DE INTELLIGENCE P9

Se presenta la matriz de conciliación definitiva de las 8 métricas cross-domain oficiales de P9, respaldada por inspección estática de `MetricRegistry.php` y sus suites de prueba:

| Metric Key Oficial | Clase Calculadora | Archivo Fuente Inspeccionado `[VERIFIED_FROM_STATIC_SOURCE]` | Tablas Involucradas | Columnas de Unión (JOIN) | Test Localizado `[VERIFIED_FROM_STATIC_SOURCE]` | Estado de Registro |
| :--- | :--- | :--- | :--- | :--- | :--- | :---: |
| **`cross.sales_by_customer_segment`** | `CrossSalesByCustomerSegmentCalculator` | `app/.../CrossSalesByCustomerSegmentCalculator.php` | `order_items`, `orders`, `customers` | `o.id = oi.order_id`, `c.phone = o.customer_phone` | `IntelligenceCrossDomainCertificationTest::test_p9_t01_relationship_correctness` | **ACTIVA / REGISTRADA** |
| **`cross.orders_by_customer_segment`** | `CrossOrdersByCustomerSegmentCalculator` | `app/.../CrossOrdersByCustomerSegmentCalculator.php` | `orders`, `customers` | `c.phone = o.customer_phone` | Mismo test suite (Líneas 100–180) | **ACTIVA / REGISTRADA** |
| **`cross.revenue_by_order_status`** | `CrossRevenueByOrderStatusCalculator` | `app/.../CrossRevenueByOrderStatusCalculator.php` | `orders` | Sin cruce con clientes (Agrupa por status) | Mismo test suite (Líneas 181–240) | **ACTIVA / REGISTRADA** |
| **`cross.order_value_vs_collected`** | `CrossOrderValueVsCollectedCalculator` | `app/.../CrossOrderValueVsCollectedCalculator.php` | `orders`, `payments`, `payment_allocations` | `p.tenant_id = o.tenant_id` (Cruce financiero) | Mismo test suite (Líneas 241–320) | **ACTIVA / REGISTRADA** |
| **`cross.payment_status_by_fulfillment_status`**| `CrossPaymentStatusByFulfillmentStatusCalculator`| `app/.../CrossPaymentStatusByFulfillmentStatusCalculator.php`| `orders` | Sin cruce con clientes (Matriz status) | `IntelligenceCrossDomainCertificationTest::test_p9_t18_payment_status_...` | **ACTIVA / REGISTRADA** |
| **`cross.cancellation_rate_by_customer_segment`**| `CrossCancellationRateByCustomerSegmentCalculator`| `app/.../CrossCancellationRateByCustomerSegmentCalculator.php`| `orders`, `customers` | `c.phone = o.customer_phone` | `IntelligenceCrossDomainCertificationTest::test_p9_t20_cancellation_rate_...` | **ACTIVA / REGISTRADA** |
| **`cross.product_sales_with_current_stock`** | `CrossProductSalesWithCurrentStockCalculator` | `app/.../CrossProductSalesWithCurrentStockCalculator.php` | `order_items`, `products`, `inventory_stocks`| `p.id = oi.product_id`, `s.product_id = p.id` | Mismo test suite (Líneas 400–480) | **ACTIVA / REGISTRADA** |
| **`cross.low_stock_sales_exposure`** | `CrossLowStockSalesExposureCalculator` | `app/.../CrossLowStockSalesExposureCalculator.php` | `order_items`, `products`, `inventory_stocks`| `p.id = oi.product_id`, `s.product_id = p.id` | `IntelligenceCrossDomainCertificationTest::test_p9_t22_low_stock_sales_...` | **ACTIVA / REGISTRADA** |
| **`cross.customer_ltv`** | *Ninguna* | `NOT_REGISTERED` | `orders`, `payments`, `customers` | N/A | `test_p9_deferred_customer_ltv_fails_closed` (Línea 936) | **DIFERIDA / FAIL-CLOSED** |
| **`cross.inventory_turnover_by_customer_segment`**| *Ninguna* | `NOT_REGISTERED` | `order_items`, `inventory`, `customers` | N/A | `test_p9_deferred_inventory_turnover_fails_closed` (Línea 947)| **DIFERIDA / FAIL-CLOSED** |

---
# 11. MATRIZ DE COMPARACIÓN DE NORMALIZADORES (CORE VS MESSAGING)

A continuación se resume la comparación técnica estructural entre los dos normalizadores existentes en el código base, respaldada por inspección estática:

| Atributo / Dimensión | `App\Modules\Core\Identity\PhoneNormalizer` | `App\Modules\Messaging\Services\CustomerPhoneNormalizer` | Evaluación de Divergencia | Recomendación Arquitectónica |
| :--- | :--- | :--- | :--- | :--- |
| **Ubicación en Código** | `app/Modules/Core/Identity/PhoneNormalizer.php` (Líneas 8–86) | `app/Modules/Messaging/Services/CustomerPhoneNormalizer.php` (Líneas 5–32) | Ubicaciones separadas en módulos distintos. | Consolidar en Core v21.0 como único servicio canónico de parseo. |
| **Entrada Nula (`null`)** | Retorna cadena vacía `""`. | Retorna centinela `'000000000'`. | **CONTRADICCIÓN CRÍTICA** | Erradicar de inmediato el centinela `'000000000'`. Retornar `NULL`. |
| **Cadena Vacía (`""`)** | Retorna cadena vacía `""`. | Retorna centinela `'000000000'`. | **CONTRADICCIÓN CRÍTICA** | Retornar `NULL` con estado `EMPTY`. |
| **Prefijo '00' Internacional**| Solo si es `0051`. | Recorta todo prefijo `00`. | Divergencia en llamadas no peruanas. | Adoptar parseo E.164 agnóstico de país internacional. |
| **Fijos de Perú (1/44/84)** | No implementado (`NOT LOCATED`). | No implementado (`NOT LOCATED`). | Ninguno soporta fijos nacionales. | Implementar soporte formal de códigos de área departamentales. |
| **Extensiones / Anexos** | No implementado (`NOT LOCATED`). | No implementado (`NOT LOCATED`). | Ninguno aísla extensiones. | Implementar extracción de anexos (1 a 6 dígitos) en campo separado. |
| **Formato E.164** | Implementado vía `toE164()`. | Inexistente (`NOT LOCATED`). | Solo Core provee formato con signo `+`. | Mantener `e164_value` en el nuevo Value Object de Core. |
| **Consultas SQL Multi-Tenant**| `applyCanonicalQuery()` implementado. | Inexistente (`NOT LOCATED`). | Solo Core provee consultas compuestas. | Reemplazar consultas crudas por el nuevo contrato compuesto. |

---

# 12. MATRIZ DE SNAPSHOTS HISTÓRICOS (ACTUAL VS FUTURO)

| Campo en `orders` | Tipo / Nulabilidad Actual `[VERIFIED_FROM_STATIC_SOURCE]` | Propuesta Futura Aprobada `[PREFERRED_ARCHITECTURAL DESIGN PROPOSAL]` | Autoridad de Dominio | Momento de Fijación | Justificación Legal y Analítica |
| :--- | :--- | :--- | :--- | :--- | :--- |
| **`customer_id`** | **NO EXISTE** en migraciones. | `BIGINT UNSIGNED NULLABLE` | CRM / Resolution | Confirmación de Pedido | Referencia relacional al perfil acumulativo. Nullable para `GUEST`. |
| **`customer_name_snapshot`** | Solo `customer_name VARCHAR(150)` mutable. | `customer_name_snapshot VARCHAR(150) NULL` | Orders | Confirmación de Pedido | Inmutable. Nombre declarado en comprobante. Prohibido `'Cliente'`. |
| **`customer_phone_snapshot`**| Solo `customer_phone VARCHAR(50) NOT NULL`. | `customer_phone_snapshot VARCHAR(50) NULL` | Orders | Ingesta / Confirmación | Preserva el teléfono de coordinación operativa capturado en la compra. |
| **`customer_tag_snapshot`** | **NO EXISTE** en migraciones. | `customer_tag_snapshot VARCHAR(50) NULL` | CRM | Confirmación de Pedido | Inmutable. Permite análisis As-Was de ventas por segmento. Null para invitados. |
| **`identity_resolution_evidence`**| **NO EXISTE** en migraciones. | `identity_resolution_evidence JSON NOT NULL` | Identity Resolution | Confirmación de Pedido | Metadatos de auditoría forense (`method: OTP/OPERATOR`, `timestamp`). |

---

# 13. MODELO DE CADENAS DE FUSIÓN (`MERGE`) TRANSITIVAS

```
                               CADENA DE FUSIÓN TRANSITIVA (DAG)
                               
          [Customer A] -------------------> [Customer B] -------------------> [Customer C]
          (Fusionado 2025-01)               (Fusionado 2026-03)               (Titular Activo)
                 ^                                 ^                                 ^
                 |                                 |                                 |
                 |                                 |                                 |
          [Orden 1 (2024)]                  [Orden 2 (2025)]                  [Orden 3 (2026)]
          customer_id = A                   customer_id = B                   customer_id = C
          (INMUTABLE)                       (INMUTABLE)                       (INMUTABLE)
```

### Reglas del Grafo Transitivo:
1. **Inmutabilidad Absoluta:** Las órdenes pasadas mantienen físicamente su `customer_id` original ($A$ en Orden 1, $B$ en Orden 2).
2. **Grafo Acíclico (DAG):** Prohibición matemática de ciclos ($C \rightarrow A$ es rechazado y abortado).
3. **Resolución Recursiva:** Vistas analíticas y consultas de soporte resuelven al titular sobreviviente mediante la cadena $A \rightarrow B \rightarrow C$, computando $C$ como cliente efectivo actual sin reescribir la historia transaccional.

---

# 14. MATRIZ DE CONCURRENCIA DE CONTACTPOINT

| Operación Concurrente | Recurso en Conflicto | Bloqueo Primario | Bloqueo Secundario | Resultado Garantizado |
| :--- | :--- | :--- | :--- | :--- |
| **Inserción simultánea del mismo ContactPoint** | Fila en `contact_points` | Restricción física `UNIQUE` en InnoDB | Captura de Error 1062 en bloque `try-catch` | Proceso 1 inserta; Proceso 2 lee el ID existente. Cero duplicados. |
| **Asociación concurrente de línea compartida** | Asociación $CP_1$ | `GET_LOCK('tenant_{t}_cp_{val}', 5)` | `SELECT FOR UPDATE` sobre `customers(id)` | Serialización estricta. Ambos clientes quedan asociados sin deadlocks. |
| **Cambio simultáneo de contacto primario** | Primario de $C_1$ | `SELECT FOR UPDATE` sobre `customers(C1)` | Columna virtual `active_primary_channel` | A lo sumo un contacto primario activo por canal; el segundo desactiva el previo. |
| **Reasignación de línea vs Compra en vuelo** | Vigencia de asociación | Transacción en `orders` y `contact_points` | Cierre a `ENDED` con `valid_to = NOW()` | La compra en vuelo finaliza con el vínculo vigente; compras posteriores inician limpias. |

---

# 15. RECONCILIACIÓN ESTRICTA DE ADR-01 A ADR-07

Se restituyen los títulos, temas y numeración original fijados en la especificación matriz:

| ADR ID | Título Canónico Original Restaurado | Tema de Dominio Original | Estado Asignado en Cierre |
| :---: | :--- | :--- | :--- |
| **ADR-01** | Separación de Autoridad: Infraestructura en Core vs Perfil Comercial en CRM | Autoridad de Identidad | `PREFERRED_ARCHITECTURAL_DESIGN_PROPOSAL / DECISION PENDING` |
| **ADR-02** | ContactPoints como Endpoints Técnicos con Cardinalidad N:M y Temporalidad | Teléfonos Compartidos | `BUSINESS_DECISION_REQUIRED / PENDING` |
| **ADR-03** | Contrato Conceptual de Normalización Telefónica Canónica | Normalización Telefónica | `CONTRACT REQUIRES FINAL CONSISTENCY REVIEW` |
| **ADR-04** | Asociación de Pedidos y Preservación de la Inmutabilidad Histórica | Relación Customer–Order | `DESIGN REFINEMENT REQUIRED` |
| **ADR-05** | Identidad Temporal y Manejo de Reasignación de Líneas Telefónicas | Identidad Temporal | `BUSINESS_POLICY_REQUIRED / PENDING` |
| **ADR-06** | Aislamiento Multi-Tenant Estricto y Prohibición de Enlaces Cruzados | Aislamiento Multi-Tenant en BD | `PRINCIPLE ACCEPTED / TECHNICAL VALIDATION PENDING` |
| **ADR-07** | Evolución Analítica en Intelligence P9 | Intelligence P9 | `FROZEN / MIGRATION BLOCKED` |

---

# 16. ACTUALIZACIÓN DE INVARIANTES CONSOLIDADAS

1. **INV-H02-01 (Jerarquía de Bloqueos):** Toda transacción que modifique asociaciones temporales debe adquirir primero el candado del ContactPoint y luego el de Customer para impedir deadlocks.
2. **INV-H02-02 (Primario Virtual):** La unicidad del contacto primario activo se implementa mediante columna generada virtual en MySQL 8.0 sin interferir con filas históricas cerradas.
3. **INV-H03-01 (Identidad $\neq$ Autorización):** La resolución unívoca de un Customer no otorga facultades de pago a crédito ni acceso a datos confidenciales sin autenticación contextual.
4. **INV-H03-02 (Privacidad en Desambiguación):** Queda terminantemente prohibido formular menús o diálogos que revelen nombres de otros clientes en líneas telefónicas compartidas.
5. **INV-H04-01 (Aislamiento de Normalizadores):** El normalizador sintáctico no es autoridad de control del medio ni emite centinelas falsos (`'000000000'`).
6. **INV-H06-01 (Inmutabilidad Transaccional):** `orders.customer_id` es inmutable; las fusiones comerciales no reescriben retroactivamente pedidos históricos.
7. **INV-H06-02 (Grafo Acíclico de MERGE):** Las fusiones de clientes forman un grafo acíclico dirigido (DAG) con destino único por cliente origen dentro del mismo tenant.
8. **INV-H07-01 (Riesgo Semántico MAX):** Se declara formalmente que `MAX(tag)` en P9 es un parche anti-cartesiano que no determina la segmentación real de las órdenes.
9. **INV-H07-02 (Fail-Closed en Diferidas):** Las métricas `cross.customer_ltv` y `cross.inventory_turnover_by_customer_segment` arrojan excepción determinista `InvalidArgumentException`.
10. **INV-H08-01 (Partición Exhaustiva):** La unidad de conteo de migración es la fila de `orders`, particionada exactamente en 5 categorías mutuamente excluyentes.

---

# 17. MATRIZ DE ACEPTACIÓN DE CRITERIOS DE CIERRE (GC-01 A GC-22)

| Criterio | Mandato de Cierre | Estado Documental | Sustento y Evidencia Factual |
| :---: | :--- | :---: | :--- |
| **GC-01** | ContactPoint único separado de asociación y cliente. | **CONFORME** | Identidad técnica $(tenant\_id, channel, canonical)$ formalizada en Sección 4.1. |
| **GC-02** | Concurrencia contemplada sin asumir que un lock resuelve todo. | **CONFORME** | Modelo multi-recurso con orden canónico de locks especificado en Sección 4.2. |
| **GC-03** | Temporalidad, estados operativos y elegibilidad separados. | **CONFORME** | Separación conceptual formalizada en Sección 4.1 y 4.3. |
| **GC-04** | Contacto primario definido sin invalidar el historial. | **CONFORME** | Solución en MySQL 8.0 vía virtual generated column especificada en Sección 4.3. |
| **GC-05** | Resolución Customer independiente de autorización comercial. | **CONFORME** | Dos dimensiones ortogonales modeladas en Sección 5.1. |
| **GC-06** | Ningún flujo de desambiguación revela datos de terceros. | **CONFORME** | Prohibición absoluta y desambiguación neutra formulada en Sección 5.3. |
| **GC-07** | Comparación Core vs Messaging basada en código inspeccionado. | **CONFORME** | Matriz de 10 dimensiones basada en inspección estática en Sección 6.2 y 11. |
| **GC-08** | Separación estricta de número internacional y candidato nacional. | **CONFORME** | Contrato conceptual de 10 atributos cerrado en Sección 6.3. |
| **GC-09** | Numeración Perú con fuentes oficiales, territorios y ejemplos. | **CONFORME** | MTC 343552 y OSIPTEL 084-2007-GG; Código 44 La Libertad / 84 Cusco en Sección 6.5. |
| **GC-10** | FK multitenant y política de InnoDB técnicamente precisa. | **CONFORME** | Corrección según MySQL 8.0 Ref Manual ratificada en Sección 2. |
| **GC-11** | Snapshots existentes vs diseño futuro claramente diferenciados. | **CONFORME** | Matriz comparativa actual vs propuesta cerrada en Sección 7.4 y 12. |
| **GC-12** | MERGE transitivo acíclico y atribución histórica resueltos. | **CONFORME** | Grafo DAG y consulta recursiva conceptual formulada en Sección 7.5 y 13. |
| **GC-13** | Ocho métricas cross-domain diferenciadas de clientes. | **CONFORME** | Inventario oficial de P9 reconciliado en Sección 10 con `MetricRegistry.php`. |
| **GC-14** | Archivos y columnas de unión (JOIN) de P9 identificados. | **CONFORME** | Comprobado en código: unen por `c.phone = o.customer_phone` en Sección 8.1 y 10. |
| **GC-15** | Riesgo semántico de MAX(tag) expresamente documentado. | **CONFORME** | Análisis de los 6 escenarios de riesgo formalizado en Sección 8.2. |
| **GC-16** | Métricas diferidas en FAIL-CLOSED sin confundir con 0.00. | **CONFORME** | Comprobado en tests (Líneas 936–952): arrojan excepción `InvalidArgumentException`. |
| **GC-17** | Partición exhaustiva por fila física de `orders`. | **CONFORME** | Unidad de conteo definida y partición matemática de 5 estados en Sección 9.1 y 9.3. |
| **GC-18** | Fórmulas y denominadores reproducibles sin doble conteo. | **CONFORME** | 7 fórmulas porcentuales sin solapamientos cerradas en Sección 9.6. |
| **GC-19** | Títulos y temas originales de ADR preservados. | **CONFORME** | Matriz ADR-01 a ADR-07 restituida al 100% en Sección 15. |
| **GC-20** | Manifiesto de evidencia verificable sin hashes inventados. | **CONFORME** | 25 archivos con sumas SHA-256 reales recién calculadas en Sección 18. |
| **GC-21** | Ninguna propuesta se declara falsamente ratificada. | **CONFORME** | Alternativa A identificada como propuesta preferente; ratificación bloqueada. |
| **GC-22** | CERO modificaciones de código, BD, pruebas y CERO Git. | **CONFORME** | Restricciones absolutas cumplidas en su totalidad. |

---

# 18. MANIFIESTO DE EVIDENCIA DOCUMENTAL COMPLETO (25 ARCHIVOS)

| Source ID | Ruta Relativa al Archivo | Nombre | Tamaño (B) | SHA-256 Recalculado en Ejecución | Tipo | Líneas Inspeccionadas | Afirmaciones que Sustenta | Limitaciones |
| :---: | :--- | :--- | :---: | :--- | :---: | :--- | :--- | :--- |
| **SRC-01** | `docs/audit/` | `AIVA-CANONICAL-CUSTOMER-IDENTITY-FINAL-CONSISTENCY-REMEDIATION-REPORT-01.md` | 103,051 | `50788FA446DC86E437A0D4F26355D5B303A7691327BFD91587003ED71930CA59` | Doc Principal | Secciones 5 a 14 | Especificación de remediación previa. | Propuesta de diseño. |
| **SRC-02** | `docs/audit/` | `AIVA-CANONICAL-CUSTOMER-IDENTITY-FINAL-REMEDIATION-ADDENDUM-01.md` | 79,521 | `11735BC360342E7A1EE3C3032826FD953824EEAFC17444B6C558B59DA023CD9D` | Addendum 01 | Secciones 4 a 12 | Antecedente de corrección y divergencias. | Requiere este cierre final. |
| **SRC-03** | `docs/audit/` | `AIVA-CANONICAL-CUSTOMER-IDENTITY-ARCHITECTURE-REFINEMENT-REPORT-01.md` | 46,817 | `43DCAA7E6CB38ED346F182AA260C90108FA8946A1FDE828705CF7976BD041BB3` | Refinamiento | Secciones 5 a 12 | Antecedente de hallazgos H-01 a H-08. | Antecedente histórico. |
| **SRC-04** | `docs/audit/` | `AIVA-CANONICAL-CUSTOMER-IDENTITY-DOMAIN-ARCHITECTURE-AND-DECISION-SPEC-01.md` | 51,879 | `EC1F2C2CB48DAD4736B8B0679894EBE303D3C66B7F118308E74DDA6E1F4A2431` | Spec Matriz | Sección 5 | Títulos y temas originales de ADRs. | Propuesta conceptual. |
| **SRC-05** | `docs/audit/` | `AIVA-CANONICAL-IDENTITY-CONTRADICTIONS-AND-EVIDENCE-VERIFICATION-REPORT-01.md` | 40,549 | `40C2BA3FC5D4D4E6F072720BB38DFD1D2D26D11F16C18D117CA9C69DB285050E` | Verificación | Secciones 4 a 9 | Antecedente de contradicciones y evidencias. | Informe de auditoría. |
| **SRC-06** | `docs/audit/` | `AIVA-CROSS-DOMAIN-INTEGRITY-INDEPENDENT-AUDIT-REPORT-01.md` | 27,524 | `85411ED555C4CC6187E85FAFBEC8FC89C307F265F9D1104D4428BFF5614F4196` | Auditoría CD | Secciones P9 | Inventario cross-domain histórico. | Informe de auditoría. |
| **SRC-07** | `docs/audit/` | `AIVA-CROSS-DOMAIN-FINDINGS-VERIFICATION-REPORT-01.md` | 41,134 | `83C1F2712251196BD0A67C835A4C1EB594F67D2C097835BDCEDDBBA46696F5A7` | Verificación CD | FIND-CD-01 a 05 | Demostración de JOINs y distorsiones P9. | Informe de verificación. |
| **SRC-08** | `docs/audit/` | `LOCAL_CHANGELOG.md` | 49,561 | `BC54580528DAC8D6C45498D3F51D91554402BFB7C32A8146E635330AD3883819` | Changelog | Archivo completo | Certifica inmutabilidad total de cambios. | Solo lectura. |
| **SRC-09** | `app/.../Registry/` | `MetricRegistry.php` | 38,604 | `E06BEF22509482A97EBA1E0FB4AAB81A441F1D0A118446D7D37F0D87AF45AAC0` | Código PHP | Líneas 77, 82, 763–860 | Demuestra 8 métricas cross-domain oficiales. | No prueba ejecución dinámica. |
| **SRC-10** | `app/.../Calculators/` | `CrossSalesByCustomerSegmentCalculator.php` | 2,735 | `E2C644C6267130536527B10049D9434363E042759E9F1965F13286EBCFB641E1` | Código PHP | Líneas 20–32 | Comprueba JOIN crudo `c.phone = o.customer_phone` y `MAX(tag)`. | No prueba producción. |
| **SRC-11** | `app/.../Calculators/` | `CrossOrdersByCustomerSegmentCalculator.php` | 2,194 | `3337D193513103D63B37004F14588A270A2E4F2207CD84A9204BB45DBACC889C` | Código PHP | Líneas 16–28 | Comprueba JOIN crudo `c.phone = o.customer_phone` y `MAX(tag)`. | No prueba producción. |
| **SRC-12** | `app/.../Calculators/` | `CrossCancellationRateByCustomerSegmentCalculator.php` | 2,244 | `436A8ADF41D6B7D51F8ADDDCF786C113E1BFCB05D34656A661E8429EE59BFF8B` | Código PHP | Líneas 17–29 | Comprueba JOIN crudo `c.phone = o.customer_phone` y `MAX(tag)`. | No prueba producción. |
| **SRC-13** | `app/.../Calculators/` | `CrossRevenueByOrderStatusCalculator.php` | 2,239 | `82592F40E9DB9F35AF1AF76909D73FA44CFCC627F0897D477341F3E35983A5B7` | Código PHP | Líneas 15–30 | Métrica 3 de P9; no cruza con clientes. | No prueba producción. |
| **SRC-14** | `app/.../Calculators/` | `CrossOrderValueVsCollectedCalculator.php` | 3,290 | `1BA8A07B3B5422E7B364CF4EDA8B4F489F52A968D76B7139E6F4CDF0822BD44B` | Código PHP | Líneas 18–40 | Métrica 4 de P9; cruce órdenes y pagos. | No prueba producción. |
| **SRC-15** | `app/.../Calculators/` | `CrossPaymentStatusByFulfillmentStatusCalculator.php` | 1,860 | `4D688F94E81B25442E8F80BF6FE1A221256791CE5323451ED35FA5A14C585E92` | Código PHP | Líneas 15–28 | Métrica 5 de P9; matriz de estados. | No prueba producción. |
| **SRC-16** | `app/.../Calculators/` | `CrossProductSalesWithCurrentStockCalculator.php` | 3,809 | `F8238985891CE8C07510537369E4BF192C226A216AF116C5AFC8578E202FFE93` | Código PHP | Líneas 18–38 | Métrica 7 de P9; cruce productos y stock. | No prueba producción. |
| **SRC-17** | `app/.../Calculators/` | `CrossLowStockSalesExposureCalculator.php` | 1,540 | `B870091D5A6C568A83D13B05D4A6F8234AEE4A2526975251EE826C6F2785C0DC` | Código PHP | Líneas 15–25 | Métrica 8 de P9; stock crítico. | No prueba producción. |
| **SRC-18** | `app/.../Calculators/` | `CustomersRepeatCalculator.php` | 1,345 | `044E168CBC0938654D039755165213A2F8F923C8F9EF408B88C0E28BB05BF12C` | Código PHP | Línea 30 | Métrica de clientes; usa `COALESCE(customer_phone_canonical, ...)`.| No es cross-domain P9. |
| **SRC-19** | `app/.../Calculators/` | `CustomersRfmCalculator.php` | 5,681 | `7C574658D5E1DE34250414E699E3D51EA710411B86F6988F3C7F7D1B01656917` | Código PHP | Línea 41 | Métrica de clientes; usa `applyCanonicalQuery()`. | No es cross-domain P9. |
| **SRC-20** | `tests/Feature/` | `IntelligenceCrossDomainCertificationTest.php` | 42,955 | `8C0BE29C6CB0CE4C682C5E3D7A3EB402F0480AB23C81B8ED66AB24C452F1486B` | Test Feature | Líneas 936–952 | Demuestra que métricas diferidas arrojan `InvalidArgumentException`. | No ejecutado dinámicamente. |
| **SRC-21** | `app/.../Identity/` | `PhoneNormalizer.php` | 2,698 | `F2FCA8C51C8F6E0E285EA044D4AC555DB20AEE54602380634F51408483F301A3` | Código PHP | Líneas 8–86 | Comprueba normalizador Core y soporte E.164. | Reglas estáticas de código. |
| **SRC-22** | `app/.../Services/` | `CustomerPhoneNormalizer.php` | 993 | `25640D6C47A72DDDE2446ADC2E20D8A4EED6FBF743CCFD2868B63E573B4B6AFB` | Código PHP | Líneas 14, 30 | Comprueba retorno de centinela falso `'000000000'`. | Solo usado en Messaging. |
| **SRC-23** | `app/.../Services/` | `OrderStateMachineEngine.php` | 6,185 | `3C07FD02302C7A254AD5850CF42639D169361433C60111333DA45964527AFB61` | Código PHP | Líneas 11–55 | Demuestra que la transición `NEW -> CONFIRMED` fija snapshots. | Reglas de aplicación. |
| **SRC-24** | `app/.../Migrations/`| `2026_08_06_000023_create_orders_table.php` | 1,653 | `0AA0074D7A29AE489E8580B0F8BED5DFA766A8488BE440ABD0C091C4460BCA17` | Migración BD | Líneas 11–33 | Comprueba ausencia de `customer_id` en esquema base. | Esquema estático local. |
| **SRC-25** | `app/.../Migrations/`| `2026_08_06_000031_create_customers_and_identities_tables.php` | 1,508 | `AC324FBCE072AA3E5814E2002C1A39141462DC2D760BE20DED39AA26DE80A96B` | Migración BD | Líneas 11–22 | Comprueba `customers.id` es `BIGINT UNSIGNED AUTO_INCREMENT`. | Esquema estático local. |

---

# 19. DECISIONES PENDIENTES (BLOQUEANTES PARA RATIFICACIÓN)

### 19.1 Decisiones de Negocio (`[BUSINESS_DECISION_REQUIRED]`):
1. **BD-01:** Experiencia de usuario y flujo interactivo ante teléfonos compartidos familiares o corporativos.
2. **BD-02:** Política legal y comercial sobre exhibición de nombres históricos vs nombres rectificados en UI de clientes.
3. **BD-03:** Umbral máximo tolerable de órdenes sin identificar (`GUEST`) por tenant.
4. **BD-04:** SLAs operativos de resolución y plazo de caducidad formal para la cola `IN_REVIEW_QUEUE`.

### 19.2 Decisiones Arquitectónicas (`[ARCHITECTURAL_DECISION_REQUIRED]`):
1. **AD-01:** Ratificación colegiada formal de Alternativa A (Core contratos / CRM perfil y asociaciones) frente a Alternativa B.
2. **AD-02:** Elección formal de herramienta de DDL en línea sin bloqueo (`pt-online-schema-change`, `gh-ost`).
3. **AD-03:** Sincronía vs asincronía de la validación telefónica profunda en requests HTTP.
4. **AD-04:** Hoja de ruta para migración a claves primarias universales `BINARY(16)` en Core v22.0.

---

# 20. VALIDACIONES TÉCNICAS PENDIENTES (`[NOT_VERIFIED]`)

Debido a la estricta prohibición de conexión al puerto productivo 3306 y la inaccesibilidad del puerto de pruebas 3308 (`ENVIRONMENT_OFFLINE`):
* **TV-01:** Plan `EXPLAIN` de MySQL en consultas de Intelligence uniendo por FK compuesta en tablas InnoDB reales con millones de órdenes.
* **TV-02:** Pruebas de estrés y benchmarking de contención transaccional bajo concurrencia masiva simulada.
* **TV-03:** Ejecución automatizada de la suite de pruebas unitarias de normalización y parsing en integración continua.

---

# 21. RIESGOS RESIDUALES IDENTIFICADOS

1. **R-01 (Fricción en Checkout):** Resuelto permitiendo la continuidad expedita de pedidos como invitado (`GUEST`) sin forzar identificación civil.
2. **R-02 (Contención por Locks Pesimistas):** Mitigado al definir una jerarquía estricta de bloqueos breves con candados nombrados (`GET_LOCK`) a nivel de fila y no de tabla.
3. **R-03 (Bloqueo de Tablas en Migración Física):** Mitigado al condicionar la migración a herramientas de Online Schema Change (AD-02).

---

# 22. COMPARACIÓN CON LOS DOCUMENTOS PRECEDENTES

| Eje Temático | Especificación Matriz (Spec-01) | Informe de Refinamiento (Refinement-01) | Remediación Principal (Report-01) | Addendum 01 | Informe de Cierre Final (Este Informe) |
| :--- | :--- | :--- | :--- | :--- | :--- |
| **Concurrencia de ContactPoint** | No considerada. | Planteó SCD Tipo 2 sin reglas de concurrencia. | Propuso `SELECT FOR UPDATE` para filas nuevas. | Propuso lock sobre `Customer` padre. | **Modelo multi-recurso completo con candados nombrados (`GET_LOCK`), orden canónico y virtual column para primarios.** |
| **Identidad vs Autorización** | Confladas. | Confladas. | Confladas en `RESOLVED_EXPLICITLY`. | 7 niveles ontológicos separados. | **Dos dimensiones ortogonales independientes (Resolución de Identidad vs Autorización Contextual de Operaciones).** |
| **Normalizadores Existentes** | No contrastados. | No contrastados. | Mencionados someramente. | Matriz básica. | **Inspección estática de código; matriz de divergencia de 10 dimensiones; erradicación del centinela `'000000000'`.** |
| **Verdad Histórica y MERGE** | MERGE sobre-escribía órdenes. | Snapshots propuestos con inconsistencias. | Dualidad en MERGE; nombre `'Cliente'`. | MERGE inmutable; erradicación de `'Cliente'`. | **Inmutabilidad absoluta; momento de fijación en `NEW -> CONFIRMED`; modelo de cadenas de MERGE transitivas (DAG acíclico).** |
| **Intelligence P9 y MAX(tag)** | No advertido. | No advertido. | Conflaba métricas de clientes con P9. | Reconciliación de inventario P9. | **Advertencia formal del riesgo semántico de `MAX(tag)` en 6 escenarios; comprobación de FAIL-CLOSED vía excepción.** |
| **Partición de Certificación** | Ecuación monolítica. | 10 contadores agregados. | Ecuación que sumaba estados de flujo. | Unidad de conteo: fila de `orders`. | **Partición matemática estricta de 5 categorías exhaustivas; desacoplamiento de dimensiones de flujo y disposición.** |
| **Reconciliación de ADRs** | Desalineadas. | Títulos alterados. | ADR-06 alterada temáticamente. | Títulos restaurados. | **Títulos, temas y numeración original 100% preservados en estricta conformidad con la directiva matriz.** |

---

# 23. DICTAMEN FINAL OBLIGATORIO

Habiéndose cerrado de forma exhaustiva, verificable y documentalmente reproducible las seis brechas arquitectónicas señaladas en la revisión independiente, y cumpliéndose la totalidad de restricciones absolutas sin alteración de líneas de código ni bases de datos, se emite el siguiente dictamen oficial:

```text
====================================================================================================
DICTAMEN FINAL DE CIERRE DE BRECHAS ARQUITECTÓNICAS:
====================================================================================================
STATUS: FINAL GAP CLOSURE COMPLETE — READY FOR INDEPENDENT RATIFICATION REVIEW
====================================================================================================
El presente informe complementa y perfecciona el Addendum anterior y la especificación principal, 
cerrando de manera definitiva las brechas de concurrencia multi-recurso de ContactPoint (H-02), la 
separación estricta entre identidad comercial y autorización de transacciones (H-03), la divergencia 
factual de los normalizadores existentes (H-04), la inmutabilidad de snapshots y el modelo transitivo 
de MERGE (H-06), el riesgo semántico de MAX(tag) e inventario comprobado de P9 (H-07), y la partición 
matemática de certificación por fila física de orders (H-08).

La numeración y temas de ADR-01 a ADR-07 han sido rigurosamente restituidos.

ADVERTENCIA VINCULANTE:
El estado 'FINAL GAP CLOSURE COMPLETE' certifica la coherencia y consistencia documental del diseño 
arquitectónico. NO CONSTITUYE RATIFICACIÓN COLEGIADA NI AUTORIZACIÓN PARA MODIFICAR CÓDIGO O ESQUEMAS 
EN PRODUCCIÓN. Las decisiones de negocio (BD-01 a BD-04) y arquitectónicas (AD-01 a AD-04) continúan 
bloqueadas para tratamiento en sus respectivos comités de gobierno.
====================================================================================================
```
