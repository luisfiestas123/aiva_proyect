# AIVA ENTERPRISE SAAS
# ESPECIFICACIÓN ARQUITECTÓNICA Y DECISIONES DE DOMINIO: IDENTIDAD CANÓNICA DE CLIENTES

**Documento ID:** `AIVA-CANONICAL-CUSTOMER-IDENTITY-DOMAIN-ARCHITECTURE-AND-DECISION-SPEC-01`  
**Directiva:** `AIVA-CANONICAL-CUSTOMER-IDENTITY-ARCHITECTURE-01`  
**Fase:** DISEÑO ARQUITECTÓNICO FORMAL (READ-ONLY / NO IMPLEMENTATION)  
**Ambiente:** LOCAL ÚNICAMENTE (`C:\xampp\htdocs\AIVA`)  
**PHP de Referencia:** `C:\xampp\php\php.exe` (PHP 8.2.12 / Laravel 11.55.1)  
**Dictamen:** `ARCHITECTURE SPEC COMPLETE — READY FOR BUSINESS RATIFICATION`  
**Fecha de Emisión:** 17 de Noviembre de 2026, 08:15:00 UTC-5  
**Estado:** PROPUESTA ARQUITECTÓNICA SUJETA A RATIFICACIÓN DE NEGOCIO  

---

## CONVENCIONES TAXONÓMICAS DEL DOCUMENTO

En estricto cumplimiento del mandato, cada afirmación, elemento o sección de este documento está tipificado según las siguientes etiquetas ontológicas:

- `[HECHO VERIFICADO]`: Comportamiento, código fuente, migración o estructura comprobada estáticamente en el repositorio local.
- `[ESTADO ACTUAL REPORTADO]`: Situación operativa documentada en las auditorías precedentes (`AIVA-CANONICAL-CUSTOMER-IDENTITY-AND-PHONE-INTEGRITY-AUDIT-REPORT-01` y `AIVA-CANONICAL-IDENTITY-CONTRADICTIONS-AND-EVIDENCE-VERIFICATION-REPORT-01`).
- `[PROPUESTA ARQUITECTÓNICA]`: Especificación formal de diseño, contrato, entidad o flujo propuesto para resolver las brechas identificadas. No existe en código actualmente.
- `[DECISIÓN DE NEGOCIO PENDIENTE]`: Definición de producto o política comercial que requiere aprobación expresa del liderazgo antes de cualquier implementación.
- `[INFERENCIA]`: Deducción técnica fundamentada en patrones observados en el código y esquemas.
- `[NO VERIFICADO]`: Comprobación dependiente de bases dinámicas o ambientes inaccesibles en este ciclo.

---

# 1. RESUMEN EJECUTIVO

### 1.1 Propósito y Alcance `[PROPUESTA ARQUITECTÓNICA]`
El presente documento constituye la especificación maestra de diseño para el dominio de **Identidad Canónica de Clientes** de AIVA Enterprise SaaS. Su objetivo es resolver la disociación estructural entre números de teléfono, canales de mensajería, identidades de contacto, personas físicas, perfiles comerciales de cliente, pedidos históricos y análisis de segmentación en Intelligence P9.

### 1.2 Principio Rector `[HECHO VERIFICADO]`
Toda la arquitectura aquí especificada se subordina al principio constitucional de AIVA:
$$\mathbf{LLM\ proposes/explains;\ Tools\ consult;\ Core\ decides;\ DB\ guarantees;\ Events\ notify;\ infrastructure\ sustains;\ telemetry\ supervises.}$$

En el dominio de identidad:
- El LLM **nunca** decide la unificación, fusión o separación de clientes.
- El canal de mensajería aporta el evento de contacto y el payload técnico.
- El módulo de Identidad/CRM gobierna la resolución y el ciclo de vida del perfil comercial.
- El módulo Orders preserva de manera **inmutable** el contacto y el snapshot comercial del momento de la compra.
- La base de datos garantiza la integridad referencial y las restricciones multi-tenant.
- Intelligence consume asociaciones certificadas como **consumidor analítico de solo lectura**.

### 1.3 Resumen de Decisiones Clave (ADR-01 a ADR-07) `[PROPUESTA ARQUITECTÓNICA]`
1. **ADR-01 (Autoridad de Identidad):** Se propone separar la Autoridad de Identidad de Contacto (Core Identity Domain) del Perfil Comercial del Cliente (CRM Domain). Core decide la resolución canónica; CRM administra el perfil y la segmentación.
2. **ADR-02 (Teléfonos Compartidos):** Se refuta formalmente la unicidad rígida `UNIQUE(tenant_id, phone)`. Se adopta un modelo de relación muchos-a-muchos (`N:M`) entre Perfiles de Cliente y Puntos de Contacto mediante la entidad de vínculo `CustomerContactAssociation`, soportando teléfonos familiares y corporativos sin colisiones.
3. **ADR-03 (Normalización Telefónica Única):** Se define un contrato canónico unificado en Core (`PhoneNormalizer`), deprecando `CustomerPhoneNormalizer`. Se prohíbe el uso de identidades artificiales como `'000000000'`.
4. **ADR-04 (Asociación Histórica de Pedidos):** La orden preserva el número de teléfono original y canónico como snapshot inmutable de auditoría, e incorpora la clave foránea `customer_id` resuelta en el momento de la confirmación comercial.
5. **ADR-05 (Identidad Temporal y SCD Tipo 2):** Los cambios de número o reasignaciones de línea se modelan con ventanas de vigencia temporal (`valid_from`, `valid_to`), evitando que la reasignación de una línea telefónica reescriba el historial de pedidos de años anteriores.
6. **ADR-06 (Aislamiento Multi-Tenant Absoluto):** La identidad de contacto es globalmente normalizable, pero la identidad comercial de cliente es **100% aislada por tenant**. Una coincidencia telefónica entre tenants jamás vincula perfiles comerciales.
7. **ADR-07 (Evolución de Intelligence P9):** Los JOINs analíticos de P9 permanecerán sobre las estructuras actuales hasta que se complete la fase de persistencia activa, backfill certificado y conciliación histórica.

---

# 2. ESTADO ARQUITECTÓNICO ACTUAL (INVENTARIO Y DIAGNÓSTICO)

### 2.1 Módulo CRM `[ESTADO ACTUAL REPORTADO]`
- **Esquema Relacional Inicial (Sprint 3 / Migración `2026_08_06_000031`):**  
  Tabla `customers` (`id`, `uuid`, `tenant_id`, `name`, `email`, `customer_stage`, `notes`, `timestamps`). No posee columna `phone`. La identidad técnica se diseñó en `customer_identities` (`tenant_id`, `customer_id`, `channel`, `identifier`) con restricción `UNIQUE(['tenant_id', 'channel', 'identifier'])`.  
  *Código asociado:* `CustomerRepository::findOrCreateByIdentity()` persiste en `customer_identities` pero deja `customers.phone` vacío.
- **Esquema Plano Denormalizado (Sprint M10 / Migración `2026_08_19_000090`):**  
  Intenta recrear `customers` con columnas denormalizadas (`phone`, `preferred_channel`, `total_orders_count`, `total_spent_amount`, `tag`, `notes`) bajo `if (!Schema::hasTable('customers'))`.  
  *Código asociado:* `Customer.php` tiene en `$fillable` las columnas de M10, pero `Customer360Service` y `TenantBrainController` escriben cadenas crudas en `customers.phone` sin normalización canónica ni poblamiento de `customer_phone_canonical`.
- **Diagnóstico:** Coexisten dos concepciones de CRM que compiten en el código fuente, generando inconsistencias entre controladores.

### 2.2 Módulo Core `[ESTADO ACTUAL REPORTADO]`
- **Servicio `PhoneNormalizer` (`app/Modules/Core/Identity/PhoneNormalizer.php`):**  
  Implementa `toCanonical()`, `toNational()`, `toE164()` y `applyCanonicalQuery()`.  
  - Regla PE: 9 dígitos iniciando en '9' $\rightarrow$ antepone '51'.
  - Regla '0051': Remueve ceros iniciales.
  - Vacíos/nulos $\rightarrow$ devuelve `''`.
- **Migraciones `2026_08_27_000095` y `2026_08_28_000096`:**  
  Agregaron `customer_phone_canonical` a `orders` y `customers`, con índices compuestos `['tenant_id', 'customer_phone_canonical']`.
- **Diagnóstico:** Infraestructura canónica existente pero huérfana de persistencia activa en las operaciones de escritura.

### 2.3 Módulo Messaging `[ESTADO ACTUAL REPORTADO]`
- **Servicio `CustomerPhoneNormalizer` (`app/Modules/Messaging/Services/CustomerPhoneNormalizer.php`):**  
  Implementación divergente. Reemplaza nulos y vacíos con `'000000000'`. Remueve `00` de cualquier país.
- **`ReceiveWebhookAction.php`:**  
  Utiliza `'000000000'` para generar la clave del lock de concurrencia:  
  `whatsapp:inbound:{$tenantId}:{$canonicalPhone}`.
- **`TenantBrainController.php` (Línea 478):**  
  Ejecuta limpieza manual con `preg_replace('/[^0-9]/', '', $customerPhone)` sin utilizar normalizadores formales.
- **Diagnóstico:** Divergencia algorítmica y riesgo de supercolisión conversacional con el valor `'000000000'`.

### 2.4 Módulo Orders `[ESTADO ACTUAL REPORTADO]`
- **Modelo `Order` (`app/Modules/Orders/Models/Order.php`):**  
  Posee `customer_phone` (`VARCHAR(50) NOT NULL`), `customer_name` (`VARCHAR(150)`), y `customer_phone_canonical` (`VARCHAR(50) NULLABLE`). No posee `customer_id` como clave foránea en su `$fillable`.
- **Rutas de Creación:**  
  - `CreateOrderFromAIAction::execute()` $\rightarrow$ Inserta `customer_phone` crudo. `customer_phone_canonical = NULL`.
  - `AutomaticOrderParserService::syncCommercialOrder()` $\rightarrow$ Inserta `customer_phone` nacional (9 dígitos). `customer_phone_canonical = NULL`.
  - `AutomaticOrderParserService::syncOrderFromConversation()` $\rightarrow$ Inserta `customer_phone` nacional y `customer_phone_canonical` canónico.
- **Diagnóstico:** 66% de las rutas operacionales de órdenes dejan `customer_phone_canonical` como `NULL`.

### 2.5 Módulo Intelligence P9 `[ESTADO ACTUAL REPORTADO]`
- **Calculadores Afectados:**  
  `CrossSalesByCustomerSegmentCalculator`, `CrossOrdersByCustomerSegmentCalculator`, `CrossCancellationRateByCustomerSegmentCalculator`.
- **Mecanismo de JOIN Actual:**
  ```sql
  LEFT JOIN (
      SELECT phone, MAX(tag) as tag
      FROM customers
      WHERE tenant_id = :tenantId
      GROUP BY phone
  ) c ON c.phone = o.customer_phone
  ```
- **Diagnóstico:**  
  Ignora `customer_phone_canonical`. Un número con prefijo `+51` en la orden y sin prefijo en clientes no hace match y cae silenciosamente en `'UNKNOWN'`. El desempate `MAX(tag)` es una defensa anti-cartesiana determinista pero semánticamente arbitraria (`FIND-CD-03`).

---

# 3. MODELO CONCEPTUAL DE IDENTIDAD

Para superar la falsa equivalencia "Teléfono = Persona = Cliente", se especifica una arquitectura conceptual de cuatro capas desacopladas:

```mermaid
classDiagram
    class Person {
        <<Conceptual Entity>>
        +String legal_name
        +String document_number
        +String document_type
    }

    class Customer {
        <<Core Commercial Profile>>
        +UUID uuid
        +BigInt tenant_id
        +String customer_number
        +String display_name
        +String customer_stage
        +String tag
        +Decimal total_spent_amount
        +Int total_orders_count
        +Timestamp first_seen_at
        +Timestamp last_order_at
    }

    class ContactPoint {
        <<Core Identity Value Object>>
        +BigInt tenant_id
        +String contact_type
        +String raw_value
        +String canonical_value
        +String country_iso
        +Boolean is_verified
    }

    class ChannelIdentity {
        <<Technical Messaging Adapter>>
        +BigInt tenant_id
        +String provider
        +String channel_type
        +String external_id
        +Timestamp last_inbound_at
    }

    class CustomerContactAssociation {
        <<Domain Association>>
        +BigInt tenant_id
        +BigInt customer_id
        +BigInt contact_point_id
        +String association_type
        +String role
        +Timestamp valid_from
        +Timestamp valid_to
        +Boolean is_primary
    }

    class Order {
        <<Commercial Contract>>
        +BigInt tenant_id
        +BigInt customer_id
        +String customer_name_snapshot
        +String customer_phone_snapshot
        +String customer_phone_canonical
        +Decimal total_amount
    }

    Person "0..1" -- "0..*" Customer : personifies
    Customer "1" -- "1..*" CustomerContactAssociation : possesses
    ContactPoint "1" -- "1..*" CustomerContactAssociation : linked_via
    ContactPoint "1" -- "0..*" ChannelIdentity : mapped_from
    Customer "1" -- "0..*" Order : places
```

### 3.1 Entidad: Customer (Perfil Comercial de Tenant) `[PROPUESTA ARQUITECTÓNICA]`
- **Definición:** Representa la entidad comercial y analítica reconocida por un tenant específico. Es el sujeto contable y de relacionamiento que acumula métricas de LTV, órdenes, recurrencia, preferencias de producto y asignación de segmento (`VIP`, `FRECUENTE`, `NUEVO`).
- **Alcance de Unicidad:** `(tenant_id, customer_number)`.
- **Invariante:** Un `Customer` pertenece estrictamente a un único `tenant_id`. No existen perfiles comerciales cross-tenant.
- **Autoridad:** Módulo CRM (bajo las directivas del Core de Identidad).

### 3.2 Entidad: ContactPoint (Punto de Contacto Canónico) `[PROPUESTA ARQUITECTÓNICA]`
- **Definición:** Representa un canal o medio de comunicación auditable. Puede ser un número telefónico (móvil, fijo), una dirección de correo electrónico o un identificador unívoco futuro.
- **Estructura Conceptual:**
  - `contact_type`: Enum (`PHONE`, `EMAIL`).
  - `raw_value`: La cadena exacta recibida de la interfaz de usuario o webhook (ej. `"+51 987-654-321"`).
  - `canonical_value`: La representación determinista estandarizada por Core (ej. `"51987654321"`).
  - `country_iso`: Código de país inferido o explícito (ej. `"PE"`).
  - `is_verified`: Estado booleano de verificación (ej. validado por OTP o mensaje entrante autenticado de WhatsApp Cloud API).
- **Invariante:** El valor canónico es determinista y no depende del estado del CRM.

### 3.3 Entidad: ChannelIdentity (Identidad Técnica de Canal) `[PROPUESTA ARQUITECTÓNICA]`
- **Definición:** Identificador técnico proporcionado por proveedores de mensajería (Meta WhatsApp Cloud API, Instagram Graph API, Telegram).
- **Diferenciación:** Separa el identificador técnico de la red (ej. WhatsApp Phone Number ID o WhatsApp JID `51987654321@s.whatsapp.net`) de la persona que opera el dispositivo.
- **Autoridad:** Módulo Messaging. Messaging entrega la `ChannelIdentity` al Core para que éste resuelva o proponga el `ContactPoint`.

### 3.4 Relación: CustomerContactAssociation (Vínculo Temporal de Contacto) `[PROPUESTA ARQUITECTÓNICA]`
- **Definición:** Modela la relación muchos-a-muchos (`N:M`) entre perfiles comerciales (`Customer`) y puntos de contacto (`ContactPoint`).
- **Atributos de Relación:**
  - `association_type`: `PRIMARY`, `SECONDARY`, `BILLING`, `SHARED_FAMILY`, `CORPORATE`.
  - `valid_from`: Marca temporal UTC de inicio de vigencia de la asociación.
  - `valid_to`: Marca temporal UTC de fin de vigencia (o `NULL` si está activa actualmente).
  - `is_primary`: Booleano determinista que indica el punto de contacto principal para notificaciones salientes.
- **Propósito:** Resuelve formalmente el escenario de teléfonos compartidos y reasignación de números.

---

# 4. DIAGRAMA DE FLUJO DE RESOLUCIÓN DE IDENTIDAD

El siguiente diagrama detalla cómo un evento entrante se transforma en una identidad canónica sin intervención del LLM:

```mermaid
flowchart TD
    A["Inbound Event (WhatsApp / Web / POS)"] --> B["1. Messaging Intake:<br>Extraer raw_phone y ChannelIdentity"]
    B --> C["2. Core PhoneNormalizer:<br>toCanonical(raw_phone)"]
    C --> D{"3. Búsqueda en ContactPoint<br>(tenant_id, canonical_value)"}
    
    D -- "No Existe" --> E["4. Registrar ContactPoint<br>Estado: UNLINKED"]
    E --> F["5. Política de Intake:<br>¿Auto-crear Customer o Desconectar?"]
    F -- "Auto-crear" --> G["6. Crear Customer nuevo<br>Crear Association (PRIMARY, valid_from=now)"]
    F -- "Manual/POS" --> H["6b. Registrar Pedido con<br>customer_id = NULL (GUEST)"]
    
    D -- "Existe" --> I["7. Consultar Asociaciones Activas<br>(valid_to IS NULL)"]
    I --> J{"¿Cuántos Customers activos?"}
    
    J -- "Exactamente 1" --> K["8. Resolución Exitosa:<br>Asignar customer_id unívoco"]
    J -- "Mayor a 1 (Compartido)" --> L["9. Estado: AMBIGUOUS_SHARED<br>Evaluar contexto conversacional / nombre"]
    L -- "Nombre coincide con Perfil A" --> M["10. Seleccionar Perfil A para la Orden"]
    L -- "Sin desempate claro" --> N["10b. Mantener orden con ContactPoint<br>customer_id = NULL / PENDING_DISAMBIGUATION"]
    
    K --> O["11. Orders Domain:<br>Persistir Orden con customer_id +<br>Snapshots Históricos Inmutables"]
    G --> O
    H --> O
    M --> O
    N --> O
```

---

# 5. REGISTRO DE DECISIONES ARQUITECTÓNICAS (ADR-01 A ADR-07)

---

### ADR-01: Autoridad de Identidad y Separación de Responsabilidades
- **Estado:** `PROPOSED` `[PROPUESTA ARQUITECTÓNICA]`
- **Problema:** Actualmente, `CustomerRepository` (CRM), `Customer360Service` (CRM 360), `TenantBrainController` (Messaging) y `AutomaticOrderParserService` (Orders) crean registros de clientes de forma descoordinada y con esquemas divergentes.
- **Alternativas Consideradas:**
  1. *Autoridad Total en CRM:* Que CRM sea el único punto de entrada para crear y consultar clientes. (Desventaja: Acopla el flujo crítico transaccional de órdenes a la disponibilidad de la API de CRM).
  2. *Autoridad Compartida:* Continuar permitiendo que cada módulo cree clientes según su necesidad. (Desventaja: Causa raíz de la fragmentación actual).
  3. *Separación Core Identity / CRM Commercial (Recomendada):* Core provee el motor y las reglas canónicas de resolución de contacto (`IdentityResolutionEngine`), la base de datos garantiza la integridad de los vínculos, CRM administra los atributos comerciales del perfil (`CustomerProfile`, tags, LTV) y Orders consume la resolución.
- **Ventajas:** Cumple el principio rector. Desacopla la normalización de la lógica comercial de CRM.
- **Riesgos:** Requiere refactorizar llamadas dispersas en controladores.
- **Consecuencias:** Se establece una única API interna en Core para la resolución de identidades: `IdentityResolutionService`.

---

### ADR-02: Tratamiento de Teléfonos Compartidos y Rechazo de `UNIQUE` Ciego
- **Estado:** `REQUIRES BUSINESS DECISION` `[DECISIÓN DE NEGOCIO PENDIENTE]`
- **Problema:** El informe previo propuso una restricción `UNIQUE(tenant_id, customer_phone_canonical)`. Esto provocaría que familias o empresas que comparten una línea no puedan tener perfiles diferenciados, o que sus datos se fusionen destructivamente.
- **Alternativas Consideradas:**
  1. *Unicidad Rígida (1 Teléfono = 1 Cliente):* Se rechaza. Viola la realidad operativa de restaurantes y retail familiar en Perú y Latinoamérica.
  2. *Modelo N:M con Clasificación de Rol (Recomendada):* Permitir que un `ContactPoint` esté asociado a múltiples `Customer` mediante `CustomerContactAssociation`. Si un contacto tiene múltiples perfiles:
     - En flujos conversacionales, el bot pregunta: "¿Eres Juan o María?".
     - Si no hay respuesta de desempate, la orden se registra con el contacto pero se marca como `AMBIGUOUS_PROFILE`, sin inflar métricas individuales.
  3. *Cliente Maestro y Subperfiles:* Un cliente principal con perfiles secundarios (familiares). Requiere cambios mayores en el modelo de datos.
- **Recomendación:** Implementar la Alternativa 2 (`N:M`).
- **Consecuencias:** Se elimina definitivamente la propuesta de `UNIQUE(tenant_id, customer_phone_canonical)` en la tabla `customers`. La unicidad de contacto reside en `ContactPoint: UNIQUE(tenant_id, canonical_value)`, pero la asociación a perfiles de cliente es múltiple y temporal.

---

### ADR-03: Contrato Conceptual de Normalización Telefónica Canónica
- **Estado:** `PROPOSED` `[PROPUESTA ARQUITECTÓNICA]`
- **Problema:** Coexisten `PhoneNormalizer` (Core) y `CustomerPhoneNormalizer` (Messaging), con tratamientos incompatibles de nulos, vacíos y prefijos internacionales.
- **Alternativas Consideradas:**
  1. *Mantener Normalizadores Separados:* Inviable por inconsistencias demostradas (`FIND-CANON-02`).
  2. *Unificación en Core PhoneNormalizer con Value Object Auditable (Recomendada):* Un único normalizador en `App\Modules\Core\Identity\PhoneNormalizer` que retorne un objeto de valor inmutable `NormalizedPhone`:
     - `raw`: Cadena original sin alterar.
     - `digits`: Solo dígitos.
     - `national`: 9 dígitos nacionales para Perú (sin código de país).
     - `e164`: Formato internacional con `+` (ej. `+51987654321`).
     - `canonical`: Cadena determinista de comparación sin símbolos (código de país + número, ej. `51987654321`).
     - `isValid`: Booleano que valida si cumple las reglas mínimas del plan de numeración.
- **Reglas Específicas:**
  - Valores nulos, vacíos o solo espacios $\rightarrow$ `isValid = false`, `canonical = null`. **Se prohíbe terminantemente el uso de `'000000000'`**.
  - Prefijo `'00'` $\rightarrow$ Remueve `'00'` para cualquier país si la longitud posterior es compatible con E.164 (10 a 15 dígitos).
  - Móvil Perú $\rightarrow$ 9 dígitos empezando en '9' antepone obligatoriamente `'51'`.
  - Teléfonos fijos de Perú $\rightarrow$ Se preservan con código de área (ej. `01` para Lima, total 8 o 9 dígitos) sin transformarlos en móviles.
- **Consecuencias:** Se depreca y elimina `CustomerPhoneNormalizer`. El lock de mensajería utiliza un hash SHA-256 de la identidad de canal en lugar de `'000000000'`.

---

### ADR-04: Asociación de Pedidos y Preservación de la Inmutabilidad Histórica
- **Estado:** `PROPOSED` `[PROPUESTA ARQUITECTÓNICA]`
- **Problema:** Las órdenes no tienen clave foránea `customer_id` y enlazan a clientes mediante cadenas telefónicas crudas, lo que rompe la relación si el cliente cambia de formato o si hay múltiples clientes con el mismo número.
- **Alternativas Consideradas:**
  1. *Enlace Exclusivo por Teléfono (Estado Actual):* Frágil ante variaciones de formato y cambios de número.
  2. *Enlace Exclusivo por `customer_id` Obligatorio:* Imposibilita registrar pedidos de invitados (walk-in/guest checkout) sin forzar la creación de un cliente ficticio.
  3. *Enlace Dual: `customer_id` Relacional + Snapshot Histórico de Contacto (Recomendada):*
     - La tabla `orders` incorpora `customer_id BIGINT UNSIGNED NULLABLE` con clave foránea a `customers(id) ON DELETE RESTRICT`.
     - La orden preserva de forma inmutable:
       - `customer_name_snapshot VARCHAR(150)`
       - `customer_phone_snapshot VARCHAR(50)`
       - `customer_phone_canonical VARCHAR(50) INDEXED`
       - `customer_tag_snapshot VARCHAR(50) NULLABLE` (captura el segmento del cliente al momento de comprar).
- **Ventajas:** Si un cliente se desvincula o actualiza su número años después, la orden histórica conserva el registro exacto de quién compró, a qué teléfono se notificó y qué segmento tenía en ese instante.
- **Consecuencias:** Se garantiza la inmutabilidad histórica requerida por la contabilidad y auditoría tributaria.

---

### ADR-05: Identidad Temporal y Manejo de Reasignación de Líneas Telefónicas
- **Estado:** `REQUIRES BUSINESS DECISION` `[DECISIÓN DE NEGOCIO PENDIENTE]`
- **Problema:** En el mercado móvil, las operadoras reciclan y reasignan números telefónicos inactivos a nuevos usuarios después de 6 a 12 meses. Si la asociación es atemporal, el nuevo propietario heredaría el historial de pedidos, direcciones y datos personales del propietario anterior.
- **Solución Propuesta (SCD Tipo 2 en Asociaciones):**
  - La tabla `customer_contact_associations` utiliza marcas de vigencia temporal: `valid_from TIMESTAMP` y `valid_to TIMESTAMP NULL`.
  - Cuando se detecta o confirma que un número pertenece a un nuevo usuario (ej. nombre completamente divergente verificado, solicitud expresa de nuevo perfil):
    1. Se actualiza la asociación anterior con `valid_to = now()`.
    2. Se crea una nueva asociación para el nuevo cliente con `valid_from = now()`, `valid_to = NULL`.
  - Las órdenes emitidas en el pasado conservan su `customer_id` original y quedan protegidas de cualquier reasignación.
- **Consecuencias:** Prevención de fugas de privacidad (RGPD / Ley de Protección de Datos Personales de Perú - Ley 29733) y fidelidad histórica absoluta.

---

### ADR-06: Aislamiento Multi-Tenant Estricto y Prohibición de Enlaces Cruzados
- **Estado:** `APPROVED` `[HECHO VERIFICADO / PRINCIPIO CONSTITUCIONAL]`
- **Problema:** El SaaS aloja múltiples comercios (restaurantes, tiendas) en un esquema de base de datos compartida (`Shared DB + Shared Schema`). Un mismo comensal compra en el Restaurante Alfa (Tenant 100) y en la Farmacia Beta (Tenant 200) utilizando el mismo teléfono `51987654321`.
- **Regla Inviolable:**
  $$\mathbf{ContactPoint(51987654321)_{Tenant\ 100}\ \cap\ Customer_{Tenant\ 200} = \emptyset}$$
- **Decisiones Técnicas:**
  1. No existe ninguna clave foránea ni consulta que vincule un `ContactPoint` de un tenant con un `Customer` de otro tenant.
  2. Todas las consultas, índices y restricciones compuestas incluyen obligatoriamente `tenant_id` como primer término.
  3. El `TenantContext` rige cada resolución. Ningún servicio puede realizar búsquedas globales de clientes sin especificar el `tenant_id`.
  4. Los datos de perfil (etiquetas, LTV, preferencias alimenticias) son privados y exclusivos de cada comercio; no se comparten entre comercios competidores bajo ninguna circunstancia.

---

### ADR-07: Evolución Analítica en Intelligence P9
- **Estado:** `PROPOSED` `[PROPUESTA ARQUITECTÓNICA]`
- **Problema:** Los calculadores `CrossSalesByCustomerSegmentCalculator`, `CrossOrdersByCustomerSegmentCalculator` y `CrossCancellationRateByCustomerSegmentCalculator` ejecutan actualmente `c.phone = o.customer_phone`. La auditoría anterior demostró que cambiar a `customer_phone_canonical` hoy causaría la pérdida del 100% de las órdenes recientes (`V-07`).
- **Decisión de Transición:**
  - **Fase Actual (Congelamiento):** Se mantienen las consultas actuales intactas con su fallback `COALESCE(c.tag, 'UNKNOWN')`. No se modifican las 8 métricas P9 certificadas.
  - **Fase Futura (Transición Analítica Certificada):**
    Una vez implementada la columna `orders.customer_id` y ejecutado el backfill integral, los calculadores migrarán a un `LEFT JOIN` relacional directo:
    ```sql
    LEFT JOIN customers c ON c.id = o.customer_id AND c.tenant_id = :tenantId
    ```
    Y para órdenes sin cliente identificado (`customer_id IS NULL`), se aplicará el valor canónico `'GUEST'` o `'UNKNOWN'`.
- **Ventajas:** Elimina completamente las subconsultas pesadas `GROUP BY phone`, elimina la necesidad de `MAX(tag)` y aprovecha el índice primario clustered de la tabla `customers`, acelerando las consultas en órdenes de magnitud.

---

# 6. CONTRATOS DE DOMINIO PROPUESTOS

Se formulan seis contratos conceptuales (interfaces puras de diseño) que gobernarán las interacciones entre módulos:

### 6.1 `PhoneNormalizationContract`
- **Responsabilidad:** Transformar entradas de texto heterogéneas en representaciones numéricas normalizadas y verificadas.
- **Entrada:** `?string $rawInput`, `string $defaultCountryIso = 'PE'`.
- **Salida:** `NormalizedPhoneDTO` (`raw`, `canonical`, `national`, `e164`, `isValid`, `countryIso`).
- **Invariantes:**
  - Para cualquier entrada nula o vacía, `isValid = false` y `canonical = null`.
  - Determinismo absoluto: $f(x) = f(x)$ para toda invocación.
  - Cero efectos secundarios en base de datos.
- **Autoridad:** `App\Modules\Core\Identity`.

### 6.2 `ContactIdentityContract`
- **Responsabilidad:** Gestionar el ciclo de vida y la persistencia de los puntos de contacto dentro de un tenant.
- **Entrada:** `int $tenantId`, `NormalizedPhoneDTO $phone`, `string $sourceChannel`.
- **Salida:** `ContactPointDTO` (`id`, `uuid`, `tenant_id`, `canonical_value`, `is_verified`).
- **Invariantes:**
  - Unicidad estricta por tenant: `UNIQUE(tenant_id, canonical_value)`.
  - No puede existir un punto de contacto sin `tenant_id`.

### 6.3 `CustomerResolutionContract`
- **Responsabilidad:** Resolver a qué perfil comercial de cliente corresponde un evento de contacto entrante.
- **Entrada:** `int $tenantId`, `ContactPointDTO $contact`, `?string $contextualName = null`.
- **Salida:** `CustomerResolutionResultDTO`:
  - `status`: `RESOLVED_SINGLE`, `AMBIGUOUS_MULTIPLE`, `UNRESOLVED_NEW`, `CONFLICT`.
  - `customer`: `?CustomerDTO`.
  - `candidates`: `CustomerDTO[]`.
  - `confidence`: `EXACT_MATCH`, `HEURISTIC_MATCH`, `UNRESOLVED`.
- **Invariantes:**
  - Si existen múltiples perfiles vinculados y no hay desempate explícito, el estado **debe ser** `AMBIGUOUS_MULTIPLE`.
  - El sistema **nunca** fusiona clientes de forma silenciosa.

### 6.4 `OrderCustomerAssociationContract`
- **Responsabilidad:** Asociar formalmente una orden de compra con un cliente y congelar los snapshots históricos.
- **Entrada:** `int $tenantId`, `int $orderId`, `?int $customerId`, `NormalizedPhoneDTO $phone`, `string $customerName`.
- **Salida:** `OrderAssociationDTO` (`order_id`, `customer_id`, `is_associated`, `snapshot_stored`).
- **Invariantes:**
  - Si `$customerId` es nulo, la orden se persiste con `customer_id = NULL` y los snapshots del teléfono y nombre.
  - La asociación se realiza en la misma transacción atómica de creación de la orden.

### 6.5 `CustomerIdentityContract`
- **Responsabilidad:** Administrar los perfiles comerciales de cliente en CRM.
- **Operaciones:** `createProfile()`, `updateProfile()`, `linkContactPoint()`, `unlinkContactPoint()`, `mergeProfiles(int $sourceId, int $targetId, string $authorizedBy)`.
- **Invariantes:**
  - La fusión (`mergeProfiles`) requiere autorización humana explícita y registra una entrada inmutable en la bitácora de auditoría.

### 6.6 `IdentityAuditContract`
- **Responsabilidad:** Registrar cualquier cambio, reasignación, desvinculación o conflicto de identidad.
- **Payload:** `(tenant_id, event_type, contact_point_id, customer_id, previous_state, new_state, actor_type, correlation_id, timestamp)`.

---

# 7. MATRIZ DE RESOLUCIÓN DE IDENTIDAD

La siguiente matriz define el comportamiento determinista exigido ante cada escenario de interacción:

| Escenario de Entrada | Condición del Sistema | Acción del Motor de Resolución | Estado Resultante | Efecto en Orders / CRM |
|---|---|---|---|---|
| **E-01: Canal y Contacto Conocido Unívoco** | ContactPoint asociado a exactamente 1 Customer activo (`valid_to IS NULL`). | Asocia automáticamente al cliente existente. | `RESOLVED_SINGLE` | La orden se vincula con `customer_id`. Se actualizan métricas en CRM. |
| **E-02: Contacto Nuevo sin Perfil** | ContactPoint no existe en el tenant. | Registra ContactPoint. Si la política del tenant tiene auto-registro activo, crea Customer `NUEVO`. Si no, crea pedido como invitado. | `UNRESOLVED_NEW` | Se crea perfil `Customer` inicial o se persiste orden con `customer_id = NULL`. |
| **E-03: Teléfono Compartido (Múltiples Clientes)** | ContactPoint asociado a $\ge 2$ Customers activos. Nombre contextual no suministrado. | Detecta ambigüedad. No selecciona al azar ni por `MAX()`. Solicita aclaración conversacional al usuario. | `AMBIGUOUS_MULTIPLE` | Si la orden se confirma sin aclaración, se registra con `customer_id = NULL` y contacto capturado. No altera métricas de LTV. |
| **E-04: Teléfono Compartido con Coincidencia de Nombre** | ContactPoint asociado a 2 Customers (ej. "Juan" y "María"). Mensaje dice "Hola, soy María". | Evalúa coincidencia de nombre con candidatos. Si la confianza es $\ge 90\%$, selecciona a María para esa orden. | `RESOLVED_CONTEXTUAL` | La orden se asocia a María. No se desvincula a Juan del teléfono familiar. |
| **E-05: Cliente con Múltiples Teléfonos** | Un Customer conocido registra un segundo número (ej. llama desde otro teléfono y se autentica). | Se vincula el segundo ContactPoint con `association_type = 'SECONDARY'`. | `MULTI_CONTACT_LINKED` | Ambos teléfonos resuelven al mismo cliente en futuras compras. |
| **E-06: Línea Telefónica Reasignada** | Nuevo usuario manifiesta identidad totalmente divergente con verificación. | Cierra vigencia anterior (`valid_to = now()`). Crea nueva asociación con el nuevo cliente (`valid_from = now()`). | `CONTACT_REASSIGNED` | Órdenes pasadas quedan con el cliente anterior. Órdenes nuevas quedan con el nuevo cliente. |
| **E-07: Cliente sin Teléfono (Venta Mostrador/POS)** | Cliente registrado en local presencial solo con nombre o DNI. | Crea perfil Customer con `ContactPoint = NULL`. | `CUSTOMER_WITHOUT_PHONE` | Válido. La plataforma soporta clientes sin teléfono. |
| **E-08: Pedido sin Cliente Identificado** | Compra rápida web/anónima donde el usuario no deja datos de perfil. | Registra la orden con los datos de entrega. | `GUEST_ORDER` | `orders.customer_id = NULL`. Se preserva el registro comercial íntegro. |
| **E-09: Coincidencia de Teléfono Cross-Tenant** | El número existe en el Tenant 100 y entra un pedido al Tenant 200. | Trata al contacto como estrictamente nuevo dentro del Tenant 200. | `TENANT_ISOLATED_NEW` | Cero cruce de datos. No se heredan nombres ni historial entre comercios. |
| **E-10: Conflicto de Datos / Datos Contradictorios** | Mismo teléfono asociado a perfiles con discrepancias de seguridad o fraude. | Marca el contacto como `FLAGGED_CONFLICT`. Requiere revisión manual en panel de soporte. | `BLOCKED_CONFLICT` | Las órdenes se procesan bajo revisión humana obligatoria. |

---

# 8. ESPECIFICACIÓN DE NORMALIZACIÓN TELEFÓNICA

### 8.1 Algoritmo Canónico de Comparación `[PROPUESTA ARQUITECTÓNICA]`
Para garantizar que dos números ingresados con cualquier variación de formato coincidan de forma determinista, se establece el siguiente pipeline de normalización:

1. **Sanitización Inicial:**
   $$\text{Cleaned} = \text{RegExReplace}(\text{Input}, \text{"/[^0-9]/"}, \text{""})$$
   Si $\text{Cleaned} = \emptyset \implies \text{Return } \text{NULL}$ (No procesable).
2. **Remoción de Prefijo Internacional de Salida (`00`):**
   Si $\text{Cleaned}$ inicia con `'00'` y $\text{Length}(\text{Cleaned}) \ge 11 \implies \text{Cleaned} = \text{Substring}(\text{Cleaned}, 2)$.
3. **Resolución de Numeración Peruana (PE - ISO 604):**
   - Si $\text{Length}(\text{Cleaned}) = 9$ y $\text{Cleaned}[0] = \text{'9'}$ (Móvil nacional) $\implies \text{Canonical} = \text{"51"} \mathbin{\Vert} \text{Cleaned}$.
   - Si $\text{Length}(\text{Cleaned}) = 11$ y $\text{Cleaned}[0..2] = \text{"519"}$ (Móvil con código país) $\implies \text{Canonical} = \text{Cleaned}$.
   - Si $\text{Length}(\text{Cleaned}) = 8$ o $9$ y $\text{Cleaned}[0] = \text{'0'}$ (Fijo nacional con prefijo regional, ej. Lima `01...`) $\implies \text{Canonical} = \text{"51"} \mathbin{\Vert} \text{Substring}(\text{Cleaned}, 1)$.
4. **Numeración Internacional (No PE):**
   - Si el número comienza con un código de país ITU válido y su longitud está entre 10 y 15 dígitos $\implies \text{Canonical} = \text{Cleaned}$.
5. **Formato E.164 Oficial:**
   $$\text{E164} = \text{"+" } \mathbin{\Vert} \text{Canonical}$$

---

# 9. INVARIANTES MULTI-TENANT NO NEGOCIABLES

Toda implementación que se derive de este diseño deberá cumplir los siguientes axiomas de seguridad:

1. **Invariante MT-01 (Partición Estricta de Identidad):**  
   Ninguna entidad de contacto, asociación, perfil o snapshot puede persistirse sin la presencia explícita de `tenant_id`. La columna `tenant_id` debe ser `BIGINT UNSIGNED NOT NULL`.
2. **Invariante MT-02 (Prohibición de Unicidad Global de Contacto):**  
   La restricción de unicidad para puntos de contacto debe ser compuesta:  
   `UNIQUE KEY idx_contact_tenant_canonical (tenant_id, canonical_value)`.  
   Bajo ninguna circunstancia se creará un índice único global sin `tenant_id`.
3. **Invariante MT-03 (Consultas Filtradas en la Raíz):**  
   Toda consulta SQL que involucre resolución de clientes debe aplicar `WHERE tenant_id = :tenantId` en la tabla raíz y en cada subconsulta o JOIN intermedio. Se prohíbe confiar exclusivamente en traits o scopes globales de Eloquent para consultas analíticas directas.
4. **Invariante MT-04 (Aislamiento de Caché y Sesiones):**  
   Las claves de Redis o caché en memoria deben incorporar obligatoriamente el tenant como namespace primario:  
   `identity:tenant_{$tenantId}:contact:{$canonical}`.

---

# 10. RELACIÓN CUSTOMER-ORDER E INMUTABILIDAD HISTÓRICA

```mermaid
erDiagram
    CUSTOMERS ||--o{ ORDERS : "places (customer_id)"
    ORDERS {
        bigint id PK
        bigint tenant_id
        bigint customer_id FK "Nullable"
        varchar customer_name_snapshot
        varchar customer_phone_snapshot
        varchar customer_phone_canonical
        varchar customer_tag_snapshot
        decimal total_amount
        timestamp created_at
    }
    CUSTOMERS {
        bigint id PK
        bigint tenant_id
        string customer_number
        string display_name
        string tag
    }
```

### 10.1 Principios de Integridad Comercial `[PROPUESTA ARQUITECTÓNICA]`
1. **La Orden es un Contrato Legal Inmutable:**  
   Una vez creada una orden, los datos comerciales registrados al momento de la venta representan la verdad fáctica de la transacción.
2. **Snapshot Obligatorio:**  
   La tabla `orders` retiene de forma permanente las columnas `customer_name_snapshot`, `customer_phone_snapshot`, `customer_phone_canonical` y `customer_tag_snapshot`.
3. **Comportamiento ante Eliminación o Modificación del Cliente:**  
   La clave foránea `orders.customer_id` debe configurarse con:  
   `ON DELETE RESTRICT`  
   No se permite eliminar perfiles de clientes que posean historial de pedidos. En su lugar, el cliente se marca como `status = 'INACTIVE'`.
4. **Protección contra Modificaciones Retroactivas:**  
   Si un cliente cambia de nombre, teléfono o segmento en el CRM, las órdenes emitidas en el pasado **no se modifican**.

---

# 11. IMPACTO Y CONDICIONES DE MIGRACIÓN PARA INTELLIGENCE P9

### 11.1 Análisis de Impacto en los Tres Calculadores P9 `[ESTADO ACTUAL REPORTADO]`
Actualmente, los calculadores:
- `CrossSalesByCustomerSegmentCalculator`
- `CrossOrdersByCustomerSegmentCalculator`
- `CrossCancellationRateByCustomerSegmentCalculator`
agrupan por el tag obtenido de:
```sql
$customersSub = DB::table('customers')
    ->where('tenant_id', $tenantId)
    ->selectRaw('phone, MAX(tag) as tag')
    ->groupBy('phone');
```

### 11.2 Requisitos Obligatorios Previos a la Migración `[PROPUESTA ARQUITECTÓNICA]`
No se autorizará la modificación de los calculadores P9 hasta que se cumplan acumulativamente las siguientes cinco (5) condiciones de certificación:

1. **Condición C-01:** La columna `orders.customer_id` esté implementada y poblada en el 100% de las órdenes históricas que cuenten con cliente identificable.
2. **Condición C-02:** El 100% de las rutas operacionales de creación de pedidos asignen activamente `customer_id` y `customer_phone_canonical`.
3. **Condición C-03:** Se haya ejecutado un backfill auditado y reproducible con 0 inconsistencias de clave foránea.
4. **Condición C-04:** Las 25 pruebas de certificación P9 hayan sido actualizadas con datos de prueba que validen explícitamente el nuevo JOIN por `customer_id`.
5. **Condición C-05:** Se verifique que el rendimiento de las consultas analíticas no degrade el tiempo de respuesta p95 en la base de datos de producción.

---

# 12. ESTRATEGIA DE EVOLUCIÓN POR FASES (ROADMAP ORIENTATIVO)

```mermaid
flowchart LR
    A["Fase A:<br>Ratificación de Negocio"] --> B["Fase B:<br>Persistencia y Migraciones"]
    B --> C["Fase C:<br>Servicios de Identidad"]
    C --> D["Fase D:<br>Integración de Escrituras"]
    D --> E["Fase E:<br>Conciliación Histórica"]
    E --> F["Fase F:<br>Migración Intelligence"]
    F --> G["Fase G:<br>Certificación Global"]
```

### Fase A — Definición y Ratificación de Negocio `[DECISIÓN DE NEGOCIO PENDIENTE]`
- **Entregables:** Aprobación formal de ADR-01 a ADR-07 por el comité de arquitectura y producto.
- **Criterio de Salida:** Acta de ratificación firmada.

### Fase B — Modelo de Persistencia (Esquemas DDL) `[PROPUESTA ARQUITECTÓNICA]`
- **Entregables:** Migraciones seguras para `contact_points`, `customer_contact_associations` y adición de `customer_id` en `orders`.
- **Criterio de Entrada:** Fase A aprobada.
- **Criterio de Salida:** Migraciones ejecutables en ambiente de staging aislado sin bloqueos de tabla.

### Fase C — Servicios de Dominio de Identidad `[PROPUESTA ARQUITECTÓNICA]`
- **Entregables:** Clases de dominio que implementen los 6 contratos en Core y CRM. Deprecación de `CustomerPhoneNormalizer`.
- **Criterio de Salida:** 100% de pruebas unitarias de normalización y resolución aprobadas.

### Fase D — Integración de Rutas de Escritura `[PROPUESTA ARQUITECTÓNICA]`
- **Entregables:** Actualización de `CreateOrderFromAIAction`, `Customer360Service`, `AutomaticOrderParserService` y webhooks para persistir activamente los campos canónicos.
- **Criterio de Salida:** Cero órdenes y clientes nuevos con `customer_phone_canonical = NULL`.

### Fase E — Conciliación y Backfill Histórico `[PROPUESTA ARQUITECTÓNICA]`
- **Entregables:** Script Artisan de migración de datos con chunking, idempotencia, logging y resolución de colisiones históricas.
- **Criterio de Salida:** Reporte de conciliación con 100% de registros procesados y métricas de discrepancia documentadas.

### Fase F — Transición Analítica de Intelligence P9 `[PROPUESTA ARQUITECTÓNICA]`
- **Entregables:** Actualización controlada de los 3 calculadores P9 para unir por `customer_id`.
- **Criterio de Salida:** Certificación de equivalencia matemática entre las métricas previas y las nuevas.

### Fase G — Certificación de Regresión Global `[PROPUESTA ARQUITECTÓNICA]`
- **Entregables:** Ejecución completa de la suite de pruebas regresivas (25 P9 + Core + Orders + CRM).
- **Criterio de Salida:** Cero regresiones en la matriz de certificación.

---

# 13. MATRIZ DE PRUEBAS FUTURAS DE ACEPTACIÓN

Para la fase de implementación futura, se especifica el conjunto mínimo de pruebas obligatorias:

| Categoría de Prueba | Escenario Específico | Entrada de Prueba | Comportamiento Esperado | Criterio Fail-Closed |
|---|---|---|---|---|
| **Normalización PE** | Móvil estándar sin prefijo | `"987654321"` | Retorna canonical `"51987654321"`, valid=true | Si entrada tiene 8 o 10 dígitos empezando en 9, rechaza como móvil válido. |
| **Normalización PE** | Móvil internacional con espacios | `"+51 987 654 321"` | Retorna canonical `"51987654321"`, valid=true | Si contiene caracteres inválidos adicionales, los limpia deterministamente. |
| **Normalización Nulos** | Entrada vacía o nula | `null`, `""`, `"   "` | Retorna valid=false, canonical=null | **Prohibido** retornar `'000000000'` o cadenas artificiales. |
| **Normalización Fijos** | Teléfono fijo Lima | `"014234567"` | Retorna canonical `"5114234567"`, type=LANDLINE | No debe anteponer prefijo móvil. |
| **Teléfonos Compartidos** | 2 clientes con el mismo número | Número `"51999888777"` asociado a Cliente A y Cliente B | La búsqueda retorna `AMBIGUOUS_MULTIPLE` con 2 candidatos | No debe auto-seleccionar por `MAX(tag)` ni por ID. |
| **Tenant Isolation** | Mismo número en Tenant 100 y 200 | Consulta en Tenant 100 con número del Tenant 200 | Retorna 0 coincidencias en Tenant 100 | Jamás debe revelar la existencia del cliente en el Tenant 200. |
| **Persistencia de Orden** | Creación de orden vía IA | Payload con teléfono `"+51987654321"` | Orden se crea con `customer_phone_canonical = '51987654321'` | Si falla la normalización, la orden se guarda con advertencia, sin abortar venta. |
| **Inmutabilidad Histórica** | Cliente cambia de teléfono | Cliente actualiza teléfono a `"51911111111"` | Órdenes pasadas conservan `customer_phone_canonical` previo | Las órdenes históricas no cambian de número de contacto. |
| **Intelligence P9** | Reporte de ventas por segmento | Órdenes con y sin cliente vinculado | Segmenta por `c.tag` si existe, o `'UNKNOWN'` si no | La suma de ingresos de todos los segmentos coincide exactamente con `orders.total_amount`. |

---

# 14. RIESGOS TÉCNICOS Y DECISIONES DE NEGOCIO PENDIENTES

### 14.1 Matriz de Riesgos

| Riesgo Técnico / Operativo | Impacto | Probabilidad | Estrategia de Mitigación Especificada |
|---|---|---|---|
| **R-01: Bloqueo de Tablas en Backfill** | ALTO | MEDIA | Ejecución por lotes (`chunkById(100)`), sin locks de tabla completos, programada en ventana de bajo tráfico. |
| **R-02: Colisión de Clientes Duplicados Preexistentes** | ALTO | ALTA | Proceso de deduplicación semi-automático en panel de control; no fusionar sin confirmación del operador. |
| **R-03: Degradación de Rendimiento en Webhooks de Alta Concurrencia** | MEDIO | BAJA | Índices compuestos en `contact_points(tenant_id, canonical_value)` optimizados para lecturas en sub-milisegundos. |
| **R-04: Discrepancia en Reportes Históricos tras Transición P9** | ALTO | MEDIA | Período de ejecución en paralelo (shadow-mode) comparando métricas legacy vs métricas canónicas durante 30 días. |

### 14.2 Decisiones de Negocio Pendientes de Aprobación
1. **D-NEG-01:** Ratificación de la política comercial sobre teléfonos compartidos (Modelo de desempate conversacional vs subperfiles de cliente).
2. **D-NEG-02:** Definición del plazo de caducidad para reasignación de números telefónicos inactivos (propuesta: 12 meses de inactividad total).
3. **D-NEG-03:** Autorización para la creación de la columna `orders.customer_id` y su índice correspondiente en base de datos de producción.

---

# 15. MATRIZ DE TRAZABILIDAD DE HALLAZGOS ORIGINALES

El presente diseño proporciona solución conceptual directa a la totalidad de hallazgos documentados en las auditorías precedentes:

| Hallazgo / Verificación Previa | Problema Diagnosticado | Solución Especificada en esta Arquitectura |
|---|---|---|
| **`FIND-CD-01`** | Calculadores P9 unen por cadenas telefónicas crudas no normalizadas. | Especificación del contrato relacional directo `orders.customer_id` y preparación de índices canónicos (ADR-04, ADR-07). |
| **`FIND-CD-03`** | Desempate arbitrario mediante `MAX(tag)` en subconsultas de Intelligence. | Eliminación de la necesidad de agrupamiento por teléfono en P9 al basarse en claves foráneas unívocas (ADR-07). |
| **`FIND-CANON-01`** | Rutas operacionales omiten persistencia de `customer_phone_canonical`. | Especificación obligatoria de poblamiento en la capa de persistencia de Core/Orders (Sección 5, 6.4, 8). |
| **`FIND-CANON-02`** | Dualidad y divergencia algorítmica entre dos normalizadores. | Deprecación de `CustomerPhoneNormalizer` y consolidación en el `PhoneNormalizationContract` de Core (ADR-03, Sección 8). |
| **`FIND-CANON-03`** | Desconexión entre CRM multicanal y tabla plana de clientes. | Modelo conceptual unificado desacoplando `Customer` de `ContactPoint` y `ChannelIdentity` (Sección 3). |
| **`FIND-CANON-04`** | Falta de unicidad canónica e identidades fracturadas. | Unicidad compuesta estricta `(tenant_id, canonical_value)` en la entidad `ContactPoint` (ADR-02, Invariante MT-02). |
| **`FIND-CANON-05`** | Subutilización de índices canónicos existentes en P9. | Hoja de ruta para migrar a `customer_id` y uso pleno de índices primarios (ADR-07, Sección 11). |
| **`FIND-CANON-06`** | Brecha de cobertura de pruebas para formatos heterogéneos. | Matriz de pruebas de aceptación exhaustivas con prefijos y valores dispares (Sección 13). |
| **`V-01`** | Contradicción de esquema en creación de clientes sin teléfono. | Modelo que soporta formalmente perfiles sin teléfono (`E-07`) y clarificación de esquemas CRM (Sección 3.1). |
| **`V-02`** | Error en recomendación previa sobre atributo `$model->phone`. | Corrección y diferenciación explícita: `Customer.phone` vs `Order.customer_phone` (ADR-04). |
| **`V-06`** | Falacia de equivalencia "Un Teléfono = Un Cliente". | Adopción del modelo desacoplado `N:M` que soporta teléfonos familiares y corporativos (ADR-02, Sección 3.4). |
| **`V-07`** | Inviabilidad de cambio inmediato de JOINs en P9. | Establecimiento de 5 condiciones previas de certificación obligatorias antes de tocar P9 (Sección 11.2). |

---

# 16. CONCLUSIÓN Y RECOMENDACIÓN

El análisis forense y el diseño conceptual presentados en esta especificación demuestran que los problemas de identidad de clientes en AIVA no se originaban en limitaciones de los modelos de lenguaje (LLM) ni en errores de cálculo matemático de Intelligence P9, sino en una **brecha de modelo de datos**: la falta de una entidad intermedia que represente los puntos de contacto de forma desacoplada de los perfiles comerciales.

La arquitectura aquí propuesta resuelve esta brecha de manera integral, respetando los contratos congelados de Core v21.0 y Commerce v21.1, garantizando el aislamiento multi-tenant y protegiendo la inmutabilidad histórica de las órdenes de compra.

### Recomendación para la Dirección:
1. **Emitir la ratificación formal de las decisiones de negocio pendientes (ADR-02, ADR-05).**
2. **Autorizar la emisión de una Orden de Implementación Fase B y C** una vez ratificado este diseño.
3. **Mantener estrictamente congelados los calculadores analíticos de Intelligence P9** hasta la culminación exitosa de la Fase E de conciliación histórica.

---

# 17. INVENTARIO DE FUENTES Y DOCUMENTOS CONSULTADOS

Todos los documentos y archivos inspeccionados para la elaboración de esta especificación se conservan íntegros en el repositorio local:

| Archivo / Documento Fuente | Hash SHA-256 Verificado | Rol en la Especificación |
|---|---|---|
| `docs/audit/AIVA-CANONICAL-CUSTOMER-IDENTITY-AND-PHONE-INTEGRITY-AUDIT-REPORT-01.md` | `686417B6FB15593061F5CC571C5BBF154A3590A371189C7CCE37A0FCA32C17FE` | Informe de auditoría precedente de identidad canónica. |
| `docs/audit/AIVA-CANONICAL-IDENTITY-CONTRADICTIONS-AND-EVIDENCE-VERIFICATION-REPORT-01.md` | `40C2BA3FC5D4D4E6F072720BB38DFD1D2D26D11F16C18D117CA9C69DB285050E` | Verificación forense de contradicciones y rutas de persistencia. |
| `docs/audit/AIVA-CROSS-DOMAIN-INTEGRITY-INDEPENDENT-AUDIT-REPORT-01.md` | `85411ED555C4CC6187E85FAFBEC8FC89C307F265F9D1104D4428BFF5614F4196` | Auditoría de integridad cross-domain origen de FIND-CD-01 a 05. |
| `docs/audit/AIVA-CROSS-DOMAIN-FINDINGS-VERIFICATION-REPORT-01.md` | `83C1F2712251196BD0A67C835A4C1EB594F67D2C097835BDCEDDBBA46696F5A7` | Verificación técnica de hallazgos cross-domain P9. |
| `docs/audit/LOCAL_CHANGELOG.md` | `BC54580528DAC8D6C45498D3F51D91554402BFB7C32A8146E635330AD3883819` | Registro histórico congelado e inalterado. |
| `app/Modules/Core/Identity/PhoneNormalizer.php` | `F2FCA8C51C8F6E0E285EA044D4AC555DB20AEE54602380634F51408483F301A3` | Clase base de normalización canónica en Core. |
| `app/Modules/Messaging/Services/CustomerPhoneNormalizer.php` | `25640D6C47A72DDDE2446ADC2E20D8A4EED6FBF743CCFD2868B63E573B4B6AFB` | Normalizador divergente de mensajería (propuesto a deprecación). |
| `app/Modules/CRM/Models/Customer.php` | `453A7A214F4D797FC4F9950A099BA94EAC70D84D150027BFC444CD52E5643CC6` | Modelo de cliente en CRM. |
| `app/Modules/CRM/Models/CustomerIdentity.php` | `ADC72D9BC4F43AEB6EF24EAD7FCE6AE5A9C35CB1675B629DCED7AF03D6889897` | Modelo multicanal de CRM. |
| `app/Modules/Orders/Models/Order.php` | `D9908747257A7CB295E23E338829A50F3A845D5C691BC8BC732A3F54785002C2` | Modelo de orden comercial. |
| `app/Modules/Orders/Application/CreateOrderFromAI/CreateOrderFromAIAction.php` | `4DF1035E63BC9F4804A97D92E6D762C4DFA859D701591E817C6837DD7F4185A4` | Acción de creación de órdenes vía IA. |
| `app/Modules/Orders/Services/AutomaticOrderParserService.php` | `114105944CB53724419F5D46182290D4BF4BB4779AFA70426BC9433984CB453C` | Servicio de sincronización y parsing de órdenes. |
| `app/Modules/Intelligence/Domain/Calculators/CrossSalesByCustomerSegmentCalculator.php` | `E2C644C6267130536527B10049D9434363E042759E9F1965F13286EBCFB641E1` | Calculador analítico P9 de ventas por segmento. |
| `tests/Feature/IntelligenceCrossDomainCertificationTest.php` | `8C0BE29C6CB0CE4C682C5E3D7A3EB402F0480AB23C81B8ED66AB24C452F1486B` | Suite de 25 pruebas de certificación P9. |

---
*Especificación arquitectónica emitida por el Agente de Arquitectura de Sistemas para AIVA Enterprise SaaS.*  
*Fin del Documento.*
