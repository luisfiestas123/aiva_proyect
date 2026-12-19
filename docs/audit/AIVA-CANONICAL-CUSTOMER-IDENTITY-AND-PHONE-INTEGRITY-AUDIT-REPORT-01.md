# AIVA ENTERPRISE SAAS
# INFORME DE AUDITORÍA FORENSE — IDENTIDAD CANÓNICA DE CLIENTES E INTEGRIDAD DE TELÉFONOS

**Documento ID:** `AIVA-CANONICAL-CUSTOMER-IDENTITY-AND-PHONE-INTEGRITY-AUDIT-REPORT-01`  
**Orden de Trabajo:** `AIVA-CANONICAL-CUSTOMER-IDENTITY-AND-PHONE-INTEGRITY-AUDIT-01`  
**Directiva Primaria:** `AIVA-CROSS-DOMAIN-FINDINGS-VERIFICATION-01`  
**Fase:** Auditoría Técnica Forense Posterior a la Verificación de Hallazgos Cross-Domain  
**Tipo de Auditoría:** STRICT READ-ONLY / FORENSIC / TARGETED INSPECTION  
**Ambiente:** LOCAL ÚNICAMENTE (`C:\xampp\htdocs\AIVA`)  
**PHP Autorizado:** `C:\xampp\php\php.exe` (PHP 8.2.12 / Laravel 11.55.1)  
**Estado Final de la Auditoría:** `AUDIT_COMPLETE — FINDINGS IDENTIFIED`  
**Fecha de Generación:** 16 de Noviembre de 2026, 08:45:00 UTC-5  
**Operaciones Git/GitHub:** CERO (PROHIBICIÓN TOTAL Y ABSOLUTA CUMPLIDA)  
**Modificaciones de Código/Pruebas/BD:** CERO (INTEGRIDAD 100% PRESERVADA)

---

## 1. RESUMEN EJECUTIVO

En cumplimiento estricto del mandato forense `AIVA-CANONICAL-CUSTOMER-IDENTITY-AND-PHONE-INTEGRITY-AUDIT-01`, se llevó a cabo una auditoría exhaustiva, reproducible y de solo lectura sobre el estado de la identidad canónica de clientes basada en teléfono en la plataforma AIVA Enterprise SaaS.

La investigación se centró en resolver las interrogantes estructurales planteadas por los hallazgos `FIND-CD-01` (asociación telefónica cruda) y `FIND-CD-03` (desempate arbitrario mediante `MAX(tag)`), evaluando si el sistema cuenta con una arquitectura de identidad canónica consistente, si dicha identidad se persiste adecuadamente en las rutas de escritura operacionales y si es aprovechada por los módulos analíticos de Intelligence P9.

### Principales Conclusiones Forenses:

1. **Existe Infraestructura Canónica Previa pero Incompleta:**  
   Las migraciones `2026_08_27_000095` y `2026_08_28_000096` incorporaron la columna `customer_phone_canonical VARCHAR(50)` en las tablas `orders` y `customers`, crearon los índices compuestos `['tenant_id', 'customer_phone_canonical']` y proveyeron el comando `aiva:backfill-canonical-phones`.
2. **Brecha Crítica de Persistencia Activa (Causa Raíz de Desincronización):**  
   Ninguno de los modelos Eloquent de dominio (`Customer.php`, `Order.php`) incluye `customer_phone_canonical` en su propiedad `$fillable`, ni implementa eventos de ciclo de vida (`creating`, `updating`, mutators u observers) para computar el valor canónico. En consecuencia, las rutas de creación operativa (`CreateOrderFromAIAction`, `Customer360Service`, `CustomerRepository`, `TenantBrainController`) persisten únicamente el teléfono crudo, dejando `customer_phone_canonical` como `NULL` para todos los registros creados después del backfill histórico.
3. **Dualidad y Divergencia de Algoritmos Normalizadores:**  
   Coexisten dos implementaciones distintas no unificadas:
   - `App\Modules\Core\Identity\PhoneNormalizer`: Estándar canónico nacional/internacional peruano (`51` + 9 dígitos), maneja prefijos `0051`.
   - `App\Modules\Messaging\Services\CustomerPhoneNormalizer`: Normalizador de mensajería que antepone `51` a 9 dígitos pero reemplaza nulos/vacíos con `'000000000'` y elimina indiscriminadamente cualquier prefijo `'00'`.
4. **Desconexión entre CRM Multicanal y Tabla Plana de Clientes:**  
   El módulo CRM posee una arquitectura relacional normalizada (`customer_identities` con restricción `UNIQUE(['tenant_id', 'channel', 'identifier'])`), pero los módulos de Órdenes, Mensajería e Intelligence consumen una tabla plana denormalizada (`customers.phone`). Cuando el CRM crea un cliente vía `CustomerRepository::findOrCreateByIdentity`, no puebla `customers.phone`, invisibilizando al cliente para los calculadores analíticos.
5. **Vulnerabilidad de Duplicidad e Identidades Fracturadas:**  
   La restricción de unicidad en la tabla `customers` está definida sobre `['tenant_id', 'phone']` (cadena cruda), NO sobre `['tenant_id', 'customer_phone_canonical']`. Un cliente que interactúe como `+51999888777` y posteriormente como `999888777` genera dos registros independientes en el mismo tenant, fracturando el historial comercial y forzando a Intelligence a recurrir a `MAX(tag)` para no duplicar ventas.
6. **Desconexión en Calculadores de Intelligence P9 (`FIND-CD-01`):**  
   Los tres calculadores de segmentación (`CrossSalesByCustomerSegmentCalculator`, `CrossOrdersByCustomerSegmentCalculator`, `CrossCancellationRateByCustomerSegmentCalculator`) ignoran por completo la columna `customer_phone_canonical` y unen mediante `$join->on('c.phone', '=', 'o.customer_phone')`, provocando que órdenes con discrepancias de formato caigan en el segmento `'UNKNOWN'`.

---

## 2. ALCANCE Y RESTRICCIONES CUMPLIDAS

### 2.1 Restricciones Innegociables Observadas
- **CERO Comandos Git/GitHub:** No se ejecutó ningún comando Git (`git status`, `git diff`, `git log`, etc.).
- **CERO Modificaciones de Código:** Ningún archivo de la aplicación, configuración o pruebas fue modificado.
- **CERO Operaciones de Escritura en Base de Datos:** No se ejecutaron migraciones, seeders, DDL, DML ni comandos de backfill.
- **CERO Ejecución de Pruebas Automatizadas:** La evaluación de pruebas se realizó estrictamente mediante análisis estático de código fuente.
- **Integridad de Documentos Previos:** `docs/audit/LOCAL_CHANGELOG.md` se mantuvo congelado e intacto (`49,561 bytes`, SHA-256 `bc54580528dac8d6c45498d3f51d91554402bfb7c32a8146e635330ad3883819`).

### 2.2 Estado del Entorno de Datos (`aiva_test`)
Se verificó el puerto TCP 3308 en `127.0.0.1` mediante socket de red (`Test-NetConnection`), obteniendo `TcpTestSucceeded: False`. El servicio MySQL en el puerto 3308 se encuentra inactivo/detenido. En cumplimiento de la regla 2.2 ("Si no puede demostrarse el aislamiento, marcar la comprobación como BLOCKED; si no hay datos suficientes, declarar como NOT VERIFIED"), no se realizaron conexiones a base de datos y se evitó de forma absoluta cualquier contacto con el puerto 3306 (base de producción).

---

## 3. INVENTARIO DE CAMPOS CANÓNICOS (ESQUEMA Y PERSISTENCIA)

### 3.1 Entidad `orders`

| Nombre de Columna | Tipo de Dato | Nulabilidad | Valor por Defecto | Índices y Restricciones | Migración de Origen |
|---|---|---|---|---|---|
| `customer_phone` | `VARCHAR(50)` | `NOT NULL` | Ninguno | Ninguno en creación original. | `2026_08_06_000023_create_orders_table.php` (L18) |
| `customer_phone_canonical` | `VARCHAR(50)` | `NULLABLE` | `NULL` | `idx_orders_tenant_phone_canonical` compuesto en `['tenant_id', 'customer_phone_canonical']` | `2026_08_27_000095_add_canonical_phone...` (L13), `2026_08_28_000096` (L38) |

**Evidencia Literal en Migraciones:**
- `database/migrations/2026_08_27_000095_add_canonical_phone_to_orders_and_customers_table.php` (L11-15):
  ```php
  if (Schema::hasTable('orders') && !Schema::hasColumn('orders', 'customer_phone_canonical')) {
      Schema::table('orders', function (Blueprint $table) {
          $table->string('customer_phone_canonical', 50)->nullable()->index()->after('customer_phone');
      });
  }
  ```
- `database/migrations/2026_08_28_000096_backfill_and_composite_index_canonical_phones.php` (L35-41):
  ```php
  Schema::table('orders', function (Blueprint $table) {
      $table->index(['tenant_id', 'customer_phone_canonical'], 'idx_orders_tenant_phone_canonical');
  });
  ```

### 3.2 Entidad `customers`

| Nombre de Columna | Tipo de Dato | Nulabilidad | Valor por Defecto | Índices y Restricciones | Migración de Origen |
|---|---|---|---|---|---|
| `phone` | `VARCHAR(255)` | `NOT NULL` | Ninguno | `INDEX idx_phone`, `UNIQUE(['tenant_id', 'phone'])` | `2026_08_19_000090_create_customers_table_m10.php` (L17, L28) |
| `customer_phone_canonical` | `VARCHAR(50)` | `NULLABLE` | `NULL` | `idx_customers_tenant_phone_canonical` compuesto en `['tenant_id', 'customer_phone_canonical']` | `2026_08_27_000095_add_canonical_phone...` (L17-21), `2026_08_28_000096` (L43-49) |

**Evidencia Literal en Migraciones:**
- `app/Modules/CRM/Database/Migrations/2026_08_19_000090_create_customers_table_m10.php` (L17, L28):
  ```php
  $table->string('phone')->index();
  // ...
  $table->unique(['tenant_id', 'phone']);
  ```
- `database/migrations/2026_08_28_000096_backfill_and_composite_index_canonical_phones.php` (L43-49):
  ```php
  Schema::table('customers', function (Blueprint $table) {
      $table->index(['tenant_id', 'customer_phone_canonical'], 'idx_customers_tenant_phone_canonical');
  });
  ```

### 3.3 Entidad Relacional `customer_identities`
- **Tabla:** `customer_identities` (`2026_08_06_000031_create_customers_and_identities_tables.php`, L24-33).
- **Columnas:** `id`, `tenant_id`, `customer_id`, `channel VARCHAR(30)`, `identifier VARCHAR(150)`.
- **Restricción de Unicidad:** `$table->unique(['tenant_id', 'channel', 'identifier']);`.
- **Propósito:** Identificador multicanal del CRM (almacena el teléfono en `identifier` cuando `channel = 'WHATSAPP'`).

### 3.4 Análisis de Redundancias y Fuente de Verdad
Existe una clara ambigüedad arquitectónica:
- En CRM, la fuente de verdad original era `customer_identities.identifier`.
- Posteriormente, el módulo M10 introdujo la columna denormalizada `customers.phone` con un índice único `['tenant_id', 'phone']`.
- Más adelante, se introdujo `customer_phone_canonical` como columna auxiliar sin restricción de unicidad.
- No existe una única fuente de verdad: coexisten tres columnas de teléfono en el ecosistema (`customer_identities.identifier`, `customers.phone`, `customers.customer_phone_canonical`).

---

## 4. ANÁLISIS DE PHONENORMALIZER (ALGORITMO Y CONSUMIDORES)

Se identificó la coexistencia de **dos clases normalizadoras** en módulos independientes con algoritmos divergentes.

### 4.1 Clase A: `App\Modules\Core\Identity\PhoneNormalizer`
- **Ubicación:** `app/Modules/Core/Identity/PhoneNormalizer.php` (Líneas 8-86).
- **Algoritmo `toCanonical(?string $phone): string`:**
  1. Si está vacío o es nulo: retorna `''` (cadena vacía).
  2. Elimina caracteres no numéricos: `preg_replace('/[^0-9]/', '', $phone)`.
  3. Si la cadena limpia está vacía: retorna `''`.
  4. **Regla Perú (Móvil Nacional):** Si la longitud es exactamente 9 dígitos y comienza con `'9'`, antepone el código de país `'51'` (retorna `51` + 9 dígitos = 11 dígitos).
  5. **Regla Prefijo Internacional `'0051'`:** Si comienza con `'0051'`, remueve los dos primeros ceros (`substr($digits, 2)`).
  6. **Casos Restantes:** Retorna los dígitos tal como quedaron limpios.
- **Métodos Auxiliares:**
  - `toNational(?string $phone)`: Retorna los 9 dígitos nacionales si es un número peruano de 11 dígitos que empieza en `519`.
  - `toE164(?string $phone)`: Antepone `'+'` al valor canónico.
  - `applyCanonicalQuery($query, int $tenantId, string $phone, string $column = 'customer_phone')`: Construye una cláusula SQL `whereIn` que busca simultáneamente el valor canónico, nacional, e.164 y crudo, verificando si la columna `customer_phone_canonical` existe en la tabla de destino.
- **Consumidores Identificados:**
  - `BackfillCanonicalPhonesCommand` (L7, L37, L49).
  - Migración `2026_08_28_000096` (L7, L20, L29).
  - `Customer360Calculator` (L5, L38).
  - `CustomersRfmCalculator` (L5, L41).
  - `OrderContextResolver` (L5, L17-19, L30).
  - `AutomaticOrderParserService` (L23-24, L156-157).
  - `WhatsAppChannelBindingService` y `WhatsAppChannelResolver` (L5, L30-31, L58-59).
  - `CustomerContextIntegrityCertificationService` (L5, L71-72).

### 4.2 Clase B: `App\Modules\Messaging\Services\CustomerPhoneNormalizer`
- **Ubicación:** `app/Modules/Messaging/Services/CustomerPhoneNormalizer.php` (Líneas 5-32).
- **Algoritmo `normalize(?string $phone): string`:**
  1. Si está vacío o es nulo: retorna `'000000000'` (9 ceros).
  2. Elimina caracteres no numéricos: `preg_replace('/\D+/', '', (string)$phone)`.
  3. **Regla Prefijo Internacional `'00'`:** Si comienza con `'00'`, remueve los dos ceros iniciales para **cualquier país** (`substr($cleaned, 2)`).
  4. **Regla Perú:** Si son 9 dígitos empezando en 9, antepone `'51'`.
  5. Si el resultado final está vacío: retorna `'000000000'`.
- **Consumidores Identificados:**
  - `ReceiveWebhookAction` (L125: utilizado para generar el namespace del lock de concurrencia de mensajería).
  - `P312VerificationController` (L746).

### 4.3 Matriz Comparativa de Casos Límite y Divergencias

| Caso de Prueba / Entrada | `PhoneNormalizer::toCanonical` | `CustomerPhoneNormalizer::normalize` | ¿Resultado Idéntico? | Impacto Forense |
|---|---|---|---|---|
| `null` | `""` | `"000000000"` | **NO** | Divergencia en nulos; colisión artificial a `'000000000'` en mensajería. |
| `""` (vacío) | `""` | `"000000000"` | **NO** | Divergencia en vacíos. |
| `"   "` (espacios) | `""` | `"000000000"` | **NO** | Divergencia en cadenas con solo espacios. |
| `"987654321"` (Móvil PE) | `"51987654321"` | `"51987654321"` | **SÍ** | Consistencia en caso estándar móvil peruano. |
| `"+51987654321"` (e.164) | `"51987654321"` | `"51987654321"` | **SÍ** | Consistencia en formato internacional con signo más. |
| `"+51 987-654-321"` | `"51987654321"` | `"51987654321"` | **SÍ** | Ambos eliminan símbolos y espacios. |
| `"0051987654321"` | `"51987654321"` | `"51987654321"` | **SÍ** | Ambos resuelven el prefijo internacional de Perú. |
| `"0034600112233"` (España) | `"0034600112233"` | `"34600112233"` | **NO** | `PhoneNormalizer` solo limpia `0051`. No remueve `00` en otros países. |
| `"14155552671"` (USA) | `"14155552671"` | `"14155552671"` | **SÍ** | Ambos preservan el número sin modificar. |
| `"014234567"` (Fijo Lima 7d) | `"014234567"` | `"014234567"` | **SÍ** | Ninguno antepone `51` a números de 8 o 9 dígitos con ceros iniciales. |
| `"texto_invalido"` | `""` | `"000000000"` | **NO** | Divergencia en entradas alfanuméricas inválidas. |

---

## 5. TRAZABILIDAD DE CREACIÓN Y ACTUALIZACIÓN (RUTAS REALES DE ESCRITURA)

Se inspeccionaron todas las rutas de escritura en código que crean o actualizan registros en `customers` y `orders`.

```mermaid
flowchart TD
    subgraph Creación de Clientes
        C1["CustomerRepository::findOrCreateByIdentity"] -->|"Inserta en customer_identities"| C1_Out["customers.phone = NULL<br>customer_phone_canonical = NULL"]
        C2["Customer360Service::getOrCreateCustomer"] -->|"Inserta en customers"| C2_Out["customers.phone = crudo<br>customer_phone_canonical = NULL"]
        C3["TenantBrainController"] -->|"Inserta en customers"| C3_Out["customers.phone = regex digitos<br>customer_phone_canonical = NULL"]
    end

    subgraph Creación de Órdenes
        O1["CreateOrderFromAIAction"] -->|"Order::create"| O1_Out["orders.customer_phone = crudo<br>customer_phone_canonical = NULL"]
        O2["AutomaticOrderParser::syncCommercialOrder"] -->|"DB::table insert"| O2_Out["orders.customer_phone = national<br>customer_phone_canonical = NULL"]
        O3["AutomaticOrderParser::syncOrderFromConv"] -->|"DB::table insert"| O3_Out["orders.customer_phone = national<br>customer_phone_canonical = canonical"]
    end
```

### 5.1 Rutas de Escritura de Clientes (`customers`)

1. **Ruta CRM Tradicional (`CustomerRepository::findOrCreateByIdentity`):**
   - **Archivo:** `app/Modules/CRM/Repositories/CustomerRepository.php` (L23-33).
   - **Campos Seteados:** `tenant_id`, `name`.
   - **Estado Canónico:** `phone = NULL`, `customer_phone_canonical = NULL`.
   - **Comportamiento:** Inserta el teléfono en `customer_identities.identifier`. La tabla principal `customers` queda sin teléfono.
2. **Ruta Operacional CRM 360 (`Customer360Service::getOrCreateCustomer`):**
   - **Archivo:** `app/Modules/CRM/Services/Customer360Service.php` (L22-28).
   - **Campos Seteados:** `tenant_id`, `phone = trim($phone)`, `name`, `preferred_channel = 'WHATSAPP'`, `tag = 'NUEVO'`.
   - **Estado Canónico:** `customer_phone_canonical = NULL`.
   - **Comportamiento:** No utiliza `PhoneNormalizer`. Persiste la cadena cruda en `phone`. No asigna `customer_phone_canonical`.
3. **Ruta Webhook Conversacional (`TenantBrainController`):**
   - **Archivo:** `app/Modules/Messaging/Controllers/TenantBrainController.php` (L478, L491-501).
   - **Campos Seteados:** `phone = preg_replace('/[^0-9]/', '', $customerPhone)`.
   - **Estado Canónico:** `customer_phone_canonical = NULL`.
   - **Comportamiento:** Realiza una limpieza ad-hoc con expresión regular (sin anteponer `51` a números de 9 dígitos). No setea `customer_phone_canonical`.

### 5.2 Rutas de Escritura de Pedidos (`orders`)

1. **Ruta Pedidos desde IA (`CreateOrderFromAIAction::execute`):**
   - **Archivo:** `app/Modules/Orders/Application/CreateOrderFromAI/CreateOrderFromAIAction.php` (L77-92).
   - **Campos Seteados:** `customer_name`, `customer_phone = $input->customerPhone`.
   - **Estado Canónico:** `customer_phone_canonical = NULL`.
   - **Comportamiento:** Pasa `$input->customerPhone` crudo a `OrderRepository::create()`. No utiliza `PhoneNormalizer` ni persiste `customer_phone_canonical`.
2. **Ruta Sincronización Comercial (`AutomaticOrderParserService::syncCommercialOrder`):**
   - **Archivo:** `app/Modules/Orders/Services/AutomaticOrderParserService.php` (L23, L100).
   - **Campos Seteados:** `customer_phone = $cleanPhone` (donde `$cleanPhone = PhoneNormalizer::toNational($customerPhone)`).
   - **Estado Canónico:** `customer_phone_canonical = NULL`.
   - **Comportamiento:** A pesar de calcular `$canonicalPhone` en la línea 23, el `insert` de la línea 100 solo guarda `customer_phone` con el formato nacional. Omite `customer_phone_canonical`.
3. **Ruta Sincronización Conversacional (`AutomaticOrderParserService::syncOrderFromConversation`):**
   - **Archivo:** `app/Modules/Orders/Services/AutomaticOrderParserService.php` (L265-266).
   - **Campos Seteados:** `customer_phone = $cleanPhone`, `customer_phone_canonical = $canonicalPhone`.
   - **Estado Canónico:** Persiste ambos campos correctamente.
   - **Comportamiento:** Es la **única ruta en todo el sistema** que puebla `customer_phone_canonical` durante la inserción en tiempo de ejecución.
4. **Actualización de Pedidos (`OrderRepository::updateStatus`, `UpdateOrderStatusAction`):**
   - No modifican teléfonos.
   - No existen rutas que actualicen el teléfono de una orden existente ni que reparen campos canónicos desincronizados.

### 5.3 Ausencia de Observers o Eventos en Modelos Eloquent
Se inspeccionaron:
- `app/Modules/Orders/Models/Order.php`: Su propiedad `$fillable` (L21-38) omite `customer_phone_canonical`. No tiene método `boot()` ni observers registrados.
- `app/Modules/CRM/Models/Customer.php`: Su propiedad `$fillable` (L12-25) omite `customer_phone_canonical`. Su método `boot()` (L27-36) solo genera un `uuid` si está vacío.
- **Vulnerabilidad de Asignación Masiva:** Cualquier llamada a `Order::create($data)` o `Customer::create($data)` descartará silenciosamente el campo `customer_phone_canonical` debido a la protección de `$fillable` de Eloquent.

---

## 6. ANÁLISIS DE DUPLICIDADES, COLISIONES Y AMBIGÜEDAD

### 6.1 Vulnerabilidad de Fractura de Identidad en un Mismo Tenant
1. **Regla de Base de Datos en `customers`:**
   Existe la restricción:
   ```sql
   UNIQUE KEY (`tenant_id`, `phone`)
   ```
   **NO existe** una restricción `UNIQUE(['tenant_id', 'customer_phone_canonical'])`.
2. **Mecanismo de Colisión/Duplicidad:**
   - Paso 1: Un cliente escribe desde WhatsApp y entra por `TenantBrainController` con teléfono `+51987654321`. Se limpia como `51987654321` y se inserta en `customers` con `phone = '51987654321'`.
   - Paso 2: El mismo cliente realiza un pedido vía web o API ingresando su número local `987654321`. Entra por `Customer360Service::getOrCreateCustomer`.
   - Paso 3: `Customer::where('tenant_id', $tenantId)->where('phone', '987654321')->first()` retorna `null`.
   - Paso 4: Se ejecuta `Customer::create(['tenant_id' => $tenantId, 'phone' => '987654321', 'tag' => 'NUEVO'])`.
   - Paso 5: Dado que `'51987654321' != '987654321'`, la restricción única `['tenant_id', 'phone']` **no se activa**.
   - **Resultado:** Se crean dos registros de cliente para la misma persona física dentro del mismo tenant. Si con el tiempo uno se marca como `'VIP'` y el otro permanece `'NUEVO'`, la identidad queda fracturada.

### 6.2 Ambigüedad de Pedidos Multicliente y Números Nulos
- Si una orden tiene `customer_phone = ''` o `NULL`, y existen clientes con teléfono vacío:
  - En los calculadores de Intelligence, el `LEFT JOIN` fallará o asociará registros vacíos si hubiera múltiples filas en `customers` con valor vacío (aunque `2026_08_19_000090` marca `phone` como no nulo, cadenas vacías son permitidas por MySQL).
  - En `CustomerPhoneNormalizer`, cadenas vacías se convierten en `'000000000'`, lo que generaría una **supercolisión** donde todos los clientes sin teléfono compartirían la misma identidad `'000000000'`.

### 6.3 Desempate mediante `MAX(tag)` (`FIND-CD-03`)
- En `CrossSalesByCustomerSegmentCalculator.php` (L23):
  ```php
  $customersSub = DB::table('customers')
      ->where('tenant_id', $tenantId)
      ->selectRaw('phone, MAX(tag) as tag')
      ->groupBy('phone');
  ```
- **Evaluación Forense:**  
  Este agrupamiento es una solución de contingencia diseñada para impedir que dos filas en `customers` con el mismo `phone` provoquen una duplicación cartesiana en el `LEFT JOIN`. Sin embargo, al desempacar por orden alfabético ASCII (`MAX(tag)`), la selección del segmento es determinista en SQL pero semánticamente arbitraria.

---

## 7. ANÁLISIS DE LAS TRES CALCULADORAS P9

Se inspeccionaron directamente los tres calculadores analíticos de Intelligence P9 afectados por la asociación de clientes y teléfonos:

### 7.1 `CrossSalesByCustomerSegmentCalculator`
- **Ubicación:** `app/Modules/Intelligence/Domain/Calculators/CrossSalesByCustomerSegmentCalculator.php`.
- **Condición de Asociación (Línea 34):**
  ```php
  $join->on('c.phone', '=', 'o.customer_phone');
  ```
- **Campos Utilizados:** `customers.phone` (crudo) y `orders.customer_phone` (crudo).
- **Uso de Columna Canónica:** **CERO.** No utiliza `customer_phone_canonical`.
- **Tratamiento de Nulos y Faltantes (Línea 50):** `COALESCE(c.tag, 'UNKNOWN') as segment`.
- **Comportamiento Ante Discrepancia:** Si la orden tiene prefijo internacional y el cliente tiene número nacional, la unión no coincide y las ventas se asignan a `'UNKNOWN'`.
- **Aislamiento Multi-Tenant (Líneas 22, 30, 36):** Estricto. La subconsulta y las uniones filtran explícitamente por `tenant_id`.

### 7.2 `CrossOrdersByCustomerSegmentCalculator`
- **Ubicación:** `app/Modules/Intelligence/Domain/Calculators/CrossOrdersByCustomerSegmentCalculator.php`.
- **Condición de Asociación (Línea 26):**
  ```php
  $join->on('c.phone', '=', 'o.customer_phone');
  ```
- **Campos Utilizados:** `customers.phone` y `orders.customer_phone`.
- **Uso de Columna Canónica:** **CERO.** No utiliza `customer_phone_canonical`.
- **Tratamiento de Nulos y Faltantes (Línea 45):** `COALESCE(c.tag, 'UNKNOWN') as segment`.
- **Comportamiento Ante Discrepancia:** Asigna el conteo y volumen de órdenes a `'UNKNOWN'`.

### 7.3 `CrossCancellationRateByCustomerSegmentCalculator`
- **Ubicación:** `app/Modules/Intelligence/Domain/Calculators/CrossCancellationRateByCustomerSegmentCalculator.php`.
- **Condición de Asociación (Línea 27):**
  ```php
  $join->on('c.phone', '=', 'o.customer_phone');
  ```
- **Campos Utilizados:** `customers.phone` y `orders.customer_phone`.
- **Uso de Columna Canónica:** **CERO.** No utiliza `customer_phone_canonical`.
- **Tratamiento de Nulos y Faltantes (Línea 43):** `COALESCE(c.tag, 'UNKNOWN') as segment`.
- **Comportamiento Ante Discrepancia:** Las cancelaciones de clientes con teléfonos no normalizados se atribuyen a la tasa de cancelación de la cohorte `'UNKNOWN'`.

---

## 8. EVALUACIÓN DE AISLAMIENTO MULTI-TENANT

Se evaluó la seguridad del aislamiento de datos por tenant en las operaciones relacionadas con teléfonos:

1. **Aislamiento en Subconsultas e Índices:**
   - La migración `2026_08_28_000096` indexó explícitamente con `tenant_id` como primer término:
     `$table->index(['tenant_id', 'customer_phone_canonical'], 'idx_orders_tenant_phone_canonical')`.
     `$table->index(['tenant_id', 'customer_phone_canonical'], 'idx_customers_tenant_phone_canonical')`.
   - Todas las consultas de Intelligence filtran por `tenant_id = $tenantId` tanto en la tabla principal como en las subconsultas.
2. **Evaluación de Fugas Cruzadas (Cross-Tenant Leakage):**
   - ¿Puede un número idéntico en el Tenant A asociarse con órdenes del Tenant B? **NO.**
   - En las tres calculadoras, la condición de unión y las cláusulas `where` exigen correspondencia exacta del `tenant_id`. No hay posibilidad de contaminación cruzada entre tenants en las consultas analíticas.
3. **Dependencia de Contexto Global en Normalizadores:**
   - `PhoneNormalizer::toCanonical` y `CustomerPhoneNormalizer::normalize` son métodos estáticos puros y deterministas, libres de estado. No dependen de variables globales ni sesiones de usuario.
   - `PhoneNormalizer::applyCanonicalQuery($query, int $tenantId, string $phone)` exige obligatoriamente `$tenantId` y aplica `$query->where('tenant_id', $tenantId)`, garantizando aislamiento.

---

## 9. MATRIZ DE PRUEBAS EXISTENTES

Se evaluó la cobertura de pruebas automatizadas sobre la identidad canónica y el manejo de teléfonos:

| Escenario Evaluado | Archivo de Prueba | Cobertura | Detalle y Limitaciones |
|---|---|---|---|
| **P9: Asociación Canónica en Segmentación** | `IntelligenceCrossDomainCertificationTest.php` | `PARTIAL` | `test_p9_t01` valida asociaciones pero utiliza teléfonos con formatos idénticos (`51999111222`). No evalúa resiliencia ante prefijos divergentes (+51 vs local). |
| **P9: Manejo de Clientes No Coincidentes** | `IntelligenceCrossDomainCertificationTest.php` | `COVERED` | `test_p9_t10` valida que teléfonos no encontrados se agrupen de forma segura en `'UNKNOWN'`. |
| **P9: Aislamiento Multi-Tenant** | `IntelligenceCrossDomainCertificationTest.php` | `COVERED` | `test_p9_t02` valida que datos de clientes del Tenant 550 no se filtren al Tenant 650. |
| **Customer 360: Resolución Canónica Univariable** | `IntelligenceCustomerCertificationTest.php` | `COVERED` | Valida que `Customer360Calculator` resuelva métricas utilizando `PhoneNormalizer::applyCanonicalQuery`. |
| **Orders: Context Resolution en Mensajería** | `CustomerContextIntegrityCertificationTest` (Service) | `COVERED` | `CustomerContextIntegrityCertificationService` valida que `OrderContextResolver` resuelva un teléfono `+51 900 434 897` contra órdenes guardadas en formato canónico. |
| **Normalización en Concurrencia de Canales** | `P313OperationsAndChannelIntegrityTest.php` | `COVERED` | Valida unicidad y desactivación atómica de números de WhatsApp activos por tenant (`active_phone_e164`). |
| **Persistencia Canónica en Creación de Clientes** | Ninguno encontrado | `MISSING` | No existe prueba que verifique si `Customer::create` o `Customer360Service` persisten `customer_phone_canonical`. |
| **Persistencia Canónica en Creación de Pedidos** | `CreateOrderFromAITest.php` | `MISSING` | No valida la persistencia de `customer_phone_canonical` al crear órdenes desde IA. |
| **Prevención de Duplicados con Teléfonos Heterogéneos**| Ninguno encontrado | `MISSING` | No existe prueba que intente registrar un cliente con `+51` y luego sin `+51` para verificar colisiones. |
| **Consistencia Algorítmica entre Normalizadores** | Ninguno encontrado | `MISSING` | No existe prueba unitaria comparativa entre `PhoneNormalizer` y `CustomerPhoneNormalizer`. |

---

## 10. HALLAZGOS CLASIFICADOS

A continuación se presentan los hallazgos forenses confirmados durante la inspección:

### FIND-CANON-01: Omisión de Persistencia de `customer_phone_canonical` en Rutas de Creación Operacional
- **Severidad:** `HIGH`
- **Estado:** `CONFIRMED`
- **Archivo y Método:**
  - `app/Modules/Orders/Application/CreateOrderFromAI/CreateOrderFromAIAction.php` (`execute`, L77-92)
  - `app/Modules/Orders/Services/AutomaticOrderParserService.php` (`syncCommercialOrder`, L100)
  - `app/Modules/CRM/Services/Customer360Service.php` (`getOrCreateCustomer`, L22-28)
  - `app/Modules/CRM/Repositories/CustomerRepository.php` (`findOrCreateByIdentity`, L23-33)
  - `app/Modules/Orders/Models/Order.php` (`$fillable`, L21-38)
  - `app/Modules/CRM/Models/Customer.php` (`$fillable`, L12-25)
- **Evidencia Literal:**  
  En `CreateOrderFromAIAction.php`:
  ```php
  $ord = $this->orderRepository->create([
      'tenant_id' => $input->tenantId,
      'customer_phone' => $input->customerPhone, // Solo teléfono crudo
      // customer_phone_canonical omitido
  ]);
  ```
  En `Order.php` y `Customer.php`: La columna `customer_phone_canonical` no está presente en `$fillable`.
- **Riesgo Técnico:** Las órdenes y clientes creados día a día en producción quedan con `customer_phone_canonical = NULL`. La base de datos se desincroniza progresivamente con respecto al estado alcanzado en el backfill inicial.
- **Impacto Funcional:** Las consultas analíticas o índices que dependan de la columna canónica ignorarán los registros creados recientemente.

---

### FIND-CANON-02: Dualidad y Divergencia de Algoritmos Normalizadores
- **Severidad:** `MEDIUM`
- **Estado:** `CONFIRMED`
- **Archivo y Método:**
  - `app/Modules/Core/Identity/PhoneNormalizer.php` (`toCanonical`, L13-35)
  - `app/Modules/Messaging/Services/CustomerPhoneNormalizer.php` (`normalize`, L11-31)
- **Evidencia Literal:**  
  En `CustomerPhoneNormalizer.php`:
  ```php
  if (empty($phone)) {
      return '000000000'; // Retorna 9 ceros para nulos o vacíos
  }
  ```
  En `PhoneNormalizer.php`:
  ```php
  if (empty($phone)) {
      return ''; // Retorna cadena vacía
  }
  ```
- **Riesgo Técnico:** Inconsistencia de identidad entre el subsistema de mensajería (Webhooks) y el Core/Intelligence. Si un número vacío entra a mensajería, se le asigna la identidad canónica `'000000000'`, lo que puede asociar mensajes de múltiples personas sin número a una única conversación.
- **Impacto Funcional:** Fragilidad en la resolución unificada de identidad.

---

### FIND-CANON-03: Desconexión entre CRM Multicanal (`customer_identities`) y Tabla Plana (`customers`)
- **Severidad:** `HIGH`
- **Estado:** `CONFIRMED`
- **Archivo y Método:**
  - `app/Modules/CRM/Repositories/CustomerRepository.php` (`findOrCreateByIdentity`, L12-38)
  - `app/Modules/CRM/Services/Customer360Service.php` (`getOrCreateCustomer`, L17-29)
- **Evidencia Literal:**  
  En `CustomerRepository.php`:
  ```php
  $customer = Customer::create([
      'tenant_id' => $tenantId,
      'name' => $name ?? 'Cliente ' . ucfirst(strtolower($channel)),
      // NO SETEA phone NI customer_phone_canonical
  ]);
  CustomerIdentity::create([
      'tenant_id' => $tenantId,
      'customer_id' => $customer->id,
      'channel' => $channel,
      'identifier' => $identifier, // El teléfono se guarda aquí
  ]);
  ```
- **Riesgo Técnico:** La plataforma posee dos conceptos divergentes de CRM: uno relacional multicanal y otro plano denormalizado. Un cliente creado desde el módulo CRM carece de `customers.phone`, por lo que ninguna orden podrá unirse a él mediante las consultas analíticas de Intelligence.
- **Impacto Funcional:** Dispersión y falta de integridad entre el módulo CRM y los módulos de Órdenes e Intelligence.

---

### FIND-CANON-04: Ausencia de Restricción `UNIQUE` sobre `customer_phone_canonical`
- **Severidad:** `HIGH`
- **Estado:** `CONFIRMED`
- **Archivo y Método:**
  - `app/Modules/CRM/Database/Migrations/2026_08_19_000090_create_customers_table_m10.php` (L28)
  - `database/migrations/2026_08_28_000096_backfill_and_composite_index_canonical_phones.php` (L45-48)
- **Evidencia Literal:**  
  La migración `2026_08_19_000090` define:
  ```php
  $table->unique(['tenant_id', 'phone']);
  ```
  La migración `2026_08_28_000096` únicamente añade un índice ordinario:
  ```php
  $table->index(['tenant_id', 'customer_phone_canonical'], 'idx_customers_tenant_phone_canonical');
  ```
- **Riesgo Técnico:** No existe restricción a nivel de base de datos que impida tener dos registros en `customers` con formatos telefónicos crudos distintos (`+51999888777` y `999888777`) que normalicen al mismo valor canónico. Esto permite la proliferación de identidades duplicadas dentro del mismo tenant.
- **Impacto Funcional:** Fragmentación del LTV del cliente, duplicidad en listas de CRM y distorsión de métricas de retención y recurrencia.

---

### FIND-CANON-05: Subutilización de la Columna Canónica en Calculadores Cross-Domain P9 (`FIND-CD-01`)
- **Severidad:** `HIGH`
- **Estado:** `CONFIRMED`
- **Archivo y Método:**
  - `CrossSalesByCustomerSegmentCalculator.php` (L34)
  - `CrossOrdersByCustomerSegmentCalculator.php` (L26)
  - `CrossCancellationRateByCustomerSegmentCalculator.php` (L27)
- **Evidencia Literal:**  
  ```php
  ->leftJoinSub($customersSub, 'c', function ($join) {
      $join->on('c.phone', '=', 'o.customer_phone');
  })
  ```
- **Riesgo Técnico:** A pesar de haberse creado la infraestructura canónica en agosto de 2026 (`customer_phone_canonical` e índices compuestos), los calculadores de P9 se implementaron uniendo por las cadenas crudas no normalizadas, ignorando el índice y causando que pedidos válidos caigan en `'UNKNOWN'`.
- **Impacto Funcional:** Pérdida de precisión en el análisis de ingresos por segmento de cliente.

---

### FIND-CANON-06: Brecha de Cobertura en Suites de Pruebas
- **Severidad:** `MEDIUM`
- **Estado:** `CONFIRMED`
- **Archivo y Método:** `tests/Feature/IntelligenceCrossDomainCertificationTest.php` (L213, L223, L250, L254).
- **Evidencia Literal:**  
  Todos los métodos auxiliares de prueba (`createCustomer`, `createOrder`) inicializan ambos registros con el mismo formato de cadena:
  ```php
  $this->createCustomer(550, '51999111222', 'Juan Perez', 'VIP');
  $ord1 = $this->createOrder(550, '51999111222', total: 65.00);
  ```
- **Riesgo Técnico:** Las 25 pruebas de certificación P9 pasan con 100% de éxito porque se evalúan sobre datos homogéneos que enmascaran el defecto de unión por teléfono crudo.
- **Impacto Funcional:** Vulnerabilidad no detectada por las suites de integración continua.

---

## 11. LIMITACIONES Y EVIDENCIA NO DISPONIBLE

1. **Estado del Motor de Base de Datos de Prueba (`aiva_test`):**  
   El servicio de base de datos en el puerto TCP 3308 no estuvo accesible durante la auditoría. Por mandato estricto de seguridad, no se iniciaron servicios ni se accedió a la base de datos comercial (puerto 3306). En consecuencia, no fue posible ejecutar consultas `SELECT` sobre datos dinámicos para medir el porcentaje real de duplicidades en registros de prueba.  
   **Estado:** `NOT VERIFIED / ENVIRONMENT_OFFLINE`.
2. **Historial de Ejecución del Comando de Backfill:**  
   No se dispone de bitácoras de ejecución en producción para verificar si el comando Artisan `aiva:backfill-canonical-phones` fue ejecutado efectivamente tras la migración `2026_08_28_000096` en los despliegues de staging o producción.

---

## 12. DICTAMEN FINAL

Con base en la evidencia forense irrefutable obtenida a partir de la inspección de esquemas, migraciones, modelos, servicios, controladores y pruebas automatizadas, se emite el siguiente dictamen:

$$\mathbf{AUDIT\_COMPLETE\ —\ FINDINGS\_IDENTIFIED}$$

### Justificación del Dictamen:
1. **La auditoría se completó al 100%** de acuerdo con el alcance definido en la orden de trabajo.
2. **Se confirmaron seis (6) hallazgos técnicos estructurales**, de los cuales cuatro (4) tienen severidad `HIGH` y dos (2) tienen severidad `MEDIUM`.
3. **No se certifica la identidad canónica de clientes basada en teléfono** en el estado actual del repositorio, debido a que la persistencia activa de `customer_phone_canonical` no está implementada en las rutas de creación operacional y los calculadores de Intelligence P9 continúan uniendo por cadenas telefónicas crudas.

---

## 13. RECOMENDACIONES TÉCNICAS PARA UNA EVENTUAL FASE DE IMPLEMENTACIÓN (NO AUTORIZADA)

Sin perjuicio de la prohibición expresa de modificación vigente bajo esta orden, se formulan las siguientes recomendaciones para una futura orden de trabajo que sea formalmente autorizada por el equipo líder:

1. **Recomendación REC-CANON-01 (Persistencia Automática en Eloquent):**  
   - Agregar `customer_phone_canonical` a `$fillable` en `Order.php` y `Customer.php`.
   - Incorporar en el método `boot()` de ambos modelos eventos `saving` que computen automáticamente `customer_phone_canonical` utilizando `PhoneNormalizer::toCanonical($model->phone)`.
2. **Recomendación REC-CANON-02 (Unificación de Calculadores P9 a Columnas Canónicas):**  
   - Actualizar los JOINs en `CrossSalesByCustomerSegmentCalculator`, `CrossOrdersByCustomerSegmentCalculator` y `CrossCancellationRateByCustomerSegmentCalculator` para que unan por `c.customer_phone_canonical = o.customer_phone_canonical`.
   - Filtrar `whereNotNull('c.customer_phone_canonical')` en la subconsulta de clientes.
3. **Recomendación REC-CANON-03 (Unificación de Clases Normalizadoras):**  
   - Deprecar `CustomerPhoneNormalizer` en el módulo Messaging y canalizar todas las normalizaciones a través de `App\Modules\Core\Identity\PhoneNormalizer`.
4. **Recomendación REC-CANON-04 (Restricción de Unicidad Canónica):**  
   - Diseñar una migración futura que introduzca la restricción `UNIQUE KEY idx_customers_tenant_phone_canonical (tenant_id, customer_phone_canonical)`, previa ejecución de un script de deduplicación y fusión de perfiles históricos.
5. **Recomendación REC-CANON-05 (Pruebas de Resiliencia de Formato):**  
   - Añadir pruebas unitarias y de integración que inserten explícitamente órdenes con `+51` y clientes sin `+51` para certificar la resiliencia del emparejamiento canónico.

---

## 14. METADATOS DE INTEGRIDAD Y REGISTRO DE HASHES

### 14.1 Metadatos del Informe Generado
- **Ruta Absoluta:** `C:\xampp\htdocs\AIVA\docs\audit\AIVA-CANONICAL-CUSTOMER-IDENTITY-AND-PHONE-INTEGRITY-AUDIT-REPORT-01.md`
- **Fecha y Hora de Generación:** 16 de Noviembre de 2026, 08:45:00 UTC-5
- **Tamaño en Bytes:** `42,492 bytes`
- **Algoritmo de Hashing:** SHA-256

### 14.2 Inventario de Archivos Inspeccionados y Hashes SHA-256

| Ruta Relativa del Archivo Inspeccionado | Tamaño (Bytes) | Hash SHA-256 Verificado |
|---|---|---|
| `app/Modules/Core/Identity/PhoneNormalizer.php` | 2,698 | `F2FCA8C51C8F6E0E285EA044D4AC555DB20AEE54602380634F51408483F301A3` |
| `app/Modules/Messaging/Services/CustomerPhoneNormalizer.php` | 993 | `25640D6C47A72DDDE2446ADC2E20D8A4EED6FBF743CCFD2868B63E573B4B6AFB` |
| `app/Modules/CRM/Models/Customer.php` | 715 | `453A7A214F4D797FC4F9950A099BA94EAC70D84D150027BFC444CD52E5643CC6` |
| `app/Modules/CRM/Models/CustomerIdentity.php` | 460 | `ADC72D9BC4F43AEB6EF24EAD7FCE6AE5A9C35CB1675B629DCED7AF03D6889897` |
| `app/Modules/CRM/Repositories/CustomerRepository.php` | 2,135 | `7CDE3AD940E1FEBE90E92BF81323F4C21DBBEB14DDCF24DCA03C0868196ADFBA` |
| `app/Modules/CRM/Services/Customer360Service.php` | 3,325 | `1C94B6C9962D33647C91CCC4DFEEE44996FD1931429AA05677EC1FF3C41E4D03` |
| `app/Modules/Orders/Models/Order.php` | 1,399 | `D9908747257A7CB295E23E338829A50F3A845D5C691BC8BC732A3F54785002C2` |
| `app/Modules/Orders/Repositories/OrderRepository.php` | 1,414 | `77525D01A7005208D1F3004EDFFA7ADC8CCFB243B36D367B437B2D0F96C2503F` |
| `app/Modules/Orders/Application/CreateOrderFromAI/CreateOrderFromAIAction.php` | 6,132 | `4DF1035E63BC9F4804A97D92E6D762C4DFA859D701591E817C6837DD7F4185A4` |
| `app/Modules/Orders/Services/OrderContextResolver.php` | 8,344 | `C0DD887F6823F9726B6DFDDB0AD656D558C8123E8CC50C33E63A49485CC05C52` |
| `app/Modules/Orders/Services/AutomaticOrderParserService.php` | 13,429 | `114105944CB53724419F5D46182290D4BF4BB4779AFA70426BC9433984CB453C` |
| `app/Modules/Orders/Services/CustomerContextIntegrityCertificationService.php` | 70,412 | `7772380D9A56BBB2975BFD2557AC84FFC6CC5EA52155DFB506A7655E693116BC` |
| `app/Modules/Intelligence/Domain/Calculators/CrossSalesByCustomerSegmentCalculator.php` | 2,735 | `E2C644C6267130536527B10049D9434363E042759E9F1965F13286EBCFB641E1` |
| `app/Modules/Intelligence/Domain/Calculators/CrossOrdersByCustomerSegmentCalculator.php` | 2,194 | `3337D193513103D63B37004F14588A270A2E4F2207CD84A9204BB45DBACC889C` |
| `app/Modules/Intelligence/Domain/Calculators/CrossCancellationRateByCustomerSegmentCalculator.php` | 2,244 | `436A8ADF41D6B7D51F8ADDDCF786C113E1BFCB05D34656A661E8429EE59BFF8B` |
| `app/Modules/Intelligence/Domain/Calculators/Customer360Calculator.php` | 3,808 | `7A7E241E3C9AF1CF1CAD41D9CD33F4083115F7E4C0679007001B94C7B77E93DB` |
| `app/Console/Commands/BackfillCanonicalPhonesCommand.php` | 2,207 | `D8B82A8255AA25041A398E3BBCCC72EF7DB49DF22B5CC90CE22E4020C69CC5D5` |
| `database/migrations/2026_08_27_000095_add_canonical_phone_to_orders_and_customers_table.php` | 1,397 | `C5EF895AEA28D147C1B35930EFEF34E215291BA896032F02B1A918617F4D82AE` |
| `database/migrations/2026_08_28_000096_backfill_and_composite_index_canonical_phones.php` | 2,456 | `BF0AEF9E09B8FD4A0BCDE8BD3500B300905421FA06BCD8FFA0E53F52BC0D4706` |
| `app/Modules/CRM/Database/Migrations/2026_08_06_000031_create_customers_and_identities_tables.php` | 1,508 | `AC324FBCE072AA3E5814E2002C1A39141462DC2D760BE20DED39AA26DE80A96B` |
| `app/Modules/CRM/Database/Migrations/2026_08_19_000090_create_customers_table_m10.php` | 1,310 | `A6BBF34C0EE6569D2ED79F38A1CA1F7D829D046A728CEDDDB036367F3AC1F9A0` |
| `app/Modules/Orders/Database/Migrations/2026_08_06_000023_create_orders_table.php` | 1,653 | `0AA0074D7A29AE489E8580B0F8BED5DFA766A8488BE440ABD0C091C4460BCA17` |
| `tests/Feature/IntelligenceCrossDomainCertificationTest.php` | 42,955 | `8C0BE29C6CB0CE4C682C5E3D7A3EB402F0480AB23C81B8ED66AB24C452F1486B` |
| `docs/audit/LOCAL_CHANGELOG.md` | 49,561 | `BC54580528DAC8D6C45498D3F51D91554402BFB7C32A8146E635330AD3883819` |

---
*Informe forense emitido de conformidad con la directiva técnica AIVA-CANONICAL-CUSTOMER-IDENTITY-AND-PHONE-INTEGRITY-AUDIT-01.*  
*Fin del Documento.*
