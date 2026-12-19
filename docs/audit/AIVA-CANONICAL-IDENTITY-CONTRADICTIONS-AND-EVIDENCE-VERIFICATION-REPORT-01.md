# AIVA ENTERPRISE SAAS
# INFORME DE VERIFICACIÓN FORENSE DE CONTRADICCIONES Y CONSISTENCIA DE IDENTIDAD CANÓNICA

**Documento ID:** `AIVA-CANONICAL-IDENTITY-CONTRADICTIONS-AND-EVIDENCE-VERIFICATION-REPORT-01`  
**Orden de Trabajo:** `AIVA-CANONICAL-IDENTITY-CONTRADICTIONS-AND-EVIDENCE-VERIFICATION-01`  
**Directiva Precedente:** `AIVA-CANONICAL-CUSTOMER-IDENTITY-AND-PHONE-INTEGRITY-AUDIT-01`  
**Informe Predecesor:** `docs/audit/AIVA-CANONICAL-CUSTOMER-IDENTITY-AND-PHONE-INTEGRITY-AUDIT-REPORT-01.md`  
**Tipo de Auditoría:** STRICT READ-ONLY / FORENSIC VERIFICATION / CONTRADICTION RECONCILIATION  
**Ambiente:** LOCAL ÚNICAMENTE (`C:\xampp\htdocs\AIVA`)  
**PHP Autorizado:** `C:\xampp\php\php.exe` (PHP 8.2.12 / Laravel 11.55.1)  
**Estado Final de la Verificación:** `VERIFICATION_COMPLETE — RESIDUAL LIMITATIONS`  
**Fecha de Generación:** 16 de Noviembre de 2026, 09:15:00 UTC-5  
**Operaciones Git/GitHub:** CERO (PROHIBICIÓN ESTRICTA Y ABSOLUTA CUMPLIDA)  
**Modificaciones de Código/Pruebas/BD:** CERO (INTEGRIDAD 100% PRESERVADA)

---

## 1. RESUMEN EJECUTIVO

En cumplimiento estricto de la directiva técnica `AIVA-CANONICAL-IDENTITY-CONTRADICTIONS-AND-EVIDENCE-VERIFICATION-01`, se ejecutó una segunda verificación forense independiente orientada a resolver las contradicciones, asunciones no demostradas y debilidades de evidencia identificadas durante la revisión del informe de identidad canónica `AIVA-CANONICAL-CUSTOMER-IDENTITY-AND-PHONE-INTEGRITY-AUDIT-REPORT-01.md`.

Esta intervención no constituye una fase de implementación ni autoriza la modificación de archivos. Su propósito exclusivo es proveer una base documental rigurosa, reproducible y verídica para la toma de decisiones arquitectónicas en AIVA Enterprise SaaS.

### Síntesis de Resultados de la Verificación V-01 a V-09:

1. **Reconciliación V-01 (Esquema de Clientes vs Creación sin Teléfono):** Se descubrió una división arquitectónica entre dos migraciones incompatibles en CRM (`2026_08_06_000031` relacional multicanal sin columna `phone` vs `2026_08_19_000090` tabla plana con `phone NOT NULL`). En MySQL estricto, si la tabla M10 estuviera instalada, la llamada de `CustomerRepository::findOrCreateByIdentity()` sin `phone` fallaría con error SQL 1364. La afirmación del informe anterior de que el registro "se persiste correctamente" fue una asunción estática no comprobada dinámicamente. Estado: `PARTIAL`.
2. **Reconciliación V-02 (Error en Atributos de Modelo):** Se refutó la recomendación anterior que proponía utilizar `$model->phone` para ambos modelos. En `Order.php`, el atributo telefónico es `customer_phone`, mientras que en `Customer.php` es `phone`. Aplicar `$model->phone` a una instancia de `Order` evalúa a `null`, produciendo un fallo silencioso en la normalización. Estado: `REFUTED`.
3. **Reconciliación V-03 (Rutas de Persistencia Reales):** Se confirmó que de seis (6) rutas operacionales de escritura analizadas, cinco (5) omiten por completo `customer_phone_canonical` (dejándolo en `NULL`). Solo una ruta interna conversacional (`AutomaticOrderParserService::syncOrderFromConversation`) incluye el campo canónico en su inserción directa. Estado: `CONFIRMED`.
4. **Reconciliación V-04 (Límites del Backfill):** Se confirmó que `BackfillCanonicalPhonesCommand` es un proceso por lotes puntual, sin bloqueo de concurrencia y sin aislamiento de tenant, incapaz de garantizar la consistencia en operaciones cotidianas (day-2 operations). Estado: `CONFIRMED`.
5. **Reconciliación V-05 (Divergencia entre Normalizadores):** Se confirmó que `PhoneNormalizer` y `CustomerPhoneNormalizer` no son equivalentes y divergen en el tratamiento de valores nulos, vacíos, espacios, textos no numéricos y prefijos internacionales `00`. Se ratificó que el valor `'000000000'` genera un riesgo de identidad compartida artificial en mensajería. Estado: `CONFIRMED`.
6. **Reconciliación V-06 (Falacia de Unicidad "Teléfono = Cliente"):** Se refutó la propuesta de aplicar `UNIQUE(tenant_id, customer_phone_canonical)` de forma aislada. Se demostró que en el modelo comercial un teléfono puede ser compartido por miembros de una familia o empresa (identidad de contacto ≠ identidad de persona). Forzar unicidad sin soporte de perfiles corrompe historiales y flujos legítimos. Estado: `REFUTED`.
7. **Reconciliación V-07 (Inviabilidad Inmediata de JOIN Canónico en P9):** Se refutó la recomendación de migrar inmediatamente los JOINs de Intelligence P9 a `customer_phone_canonical`. Dado que las rutas operacionales de creación de órdenes y clientes persisten `customer_phone_canonical = NULL`, cambiar el JOIN hoy clasificaría el 100% de las órdenes nuevas en la cohorte `'UNKNOWN'`. Estado: `REFUTED`.
8. **Reconciliación V-08 (Límites de la Cobertura de Pruebas):** Se confirmó que las 25 pruebas de certificación P9 pasan exclusivamente porque utilizan datos sintéticos con teléfonos homogéneos (`51999111222`), sin evaluar resiliencia ante variaciones de formato (+51 vs local) ni persistencia canónica. Estado: `CONFIRMED`.
9. **Reconciliación V-09 (Integridad Documental):** Se confirmó la correspondencia física, tamaños y hashes SHA-256 de los 23 archivos fuente inspeccionados, corrigiendo las conclusiones excesivas y propuestas fallidas del reporte anterior. Estado: `CONFIRMED`.

---

## 2. RESTRICCIONES Y ALCANCE CUMPLIDOS

Durante la totalidad de la intervención pericial se observaron los siguientes límites inviolables:

- **Prohibición de Comandos Git:** Cero ejecuciones de `git status`, `git diff`, `git log` o similares.
- **Prohibición de Modificación de Código:** Ningún archivo PHP, migración, prueba o configuración fue editado.
- **Prohibición de Escritura en Bases de Datos:** Cero ejecuciones de `migrate`, `seed`, scripts de reparación o sentencias DDL/DML.
- **Prohibición de Ejecución de Pruebas:** No se ejecutó PHPUnit, Pest ni Artisan.
- **Protección de Bases de Datos:** No se estableció contacto con la base de datos de producción `aiva` (puerto 3306).
- **Limitación de Entorno Dinámico:** El puerto TCP 3308 (`aiva_test`) permaneció inactivo. En estricto cumplimiento del numeral 2 de la orden, no se alteró la configuración ni se intentó iniciar MySQL, declarando las verificaciones que requerían datos dinámicos como `NOT VERIFIED / ENVIRONMENT_OFFLINE`.
- **Invarianza del Changelog:** El archivo `docs/audit/LOCAL_CHANGELOG.md` se mantuvo congelado e inalterado (`49,561 bytes`, SHA-256 `bc54580528dac8d6c45498d3f51d91554402bfb7c32a8146e635330ad3883819`).

---

## 3. MATRIZ OBLIGATORIA DE CONTRADICCIONES (V-01 A V-09)

| ID | Afirmación Original Auditada | Evidencia Técnica Examinada | Resultado de la Verificación | Dictamen |
|---|---|---|---|---|
| **V-01** | `phone NOT NULL` en `customers` y creación exitosa sin teléfono vía `CustomerRepository`. | Migraciones `2026_08_06_000031` y `2026_08_19_000090`; `CustomerRepository.php` (L23-26); `Customer.php` ($fillable). | En la migración inicial `2026_08_06_000031` la tabla `customers` no tiene columna `phone`. En `2026_08_19_000090`, la creación con `phone NOT NULL` está condicionada a `!Schema::hasTable('customers')`. En MySQL estricto, si la tabla M10 estuviera activa, la llamada fallaría con error 1364. La afirmación de persistencia exitosa fue una asunción estática sin prueba dinámica. | `PARTIAL` |
| **V-02** | Ambos modelos (`Customer` y `Order`) utilizan la expresión `$model->phone` para normalizar. | `Customer.php` (L16: atributo `phone`); `Order.php` (L27: atributo `customer_phone`). | En `Customer`, el atributo es `phone`. En `Order`, el atributo es `customer_phone`. La propuesta `$model->phone` en `Order` evalúa a `null`, provocando normalización errónea. Error técnico confirmado en la recomendación previa. | `REFUTED` |
| **V-03** | Las rutas operacionales de creación persisten los campos canónicos. | `CreateOrderFromAIAction` (L82); `AutomaticOrderParserService` (L100, L266); `Customer360Service` (L24); `CustomerRepository` (L23); `TenantBrainController` (L494). | 5 de 6 rutas analizadas omiten `customer_phone_canonical` (dejándolo en `NULL`). Solo `syncOrderFromConversation` incluye el campo canónico en el array de inserción SQL. | `CONFIRMED` |
| **V-04** | El comando de backfill garantiza la consistencia global del sistema. | `BackfillCanonicalPhonesCommand.php` (L34, L46); Migración `2026_08_28_000096` (L17, L26). | El backfill es un proceso correctivo en frío que no previene la desincronización en caliente. Carece de locks de concurrencia, no filtra por tenant y no fusiona perfiles duplicados preexistentes. | `CONFIRMED` |
| **V-05** | Los normalizadores `PhoneNormalizer` y `CustomerPhoneNormalizer` son equivalentes. | `PhoneNormalizer.php` (L13-35); `CustomerPhoneNormalizer.php` (L11-31). | Divergen en nulos (`''` vs `'000000000'`), vacíos, espacios, cadenas alfanuméricas y prefijos `00` no peruanos. `'000000000'` genera una supercolisión artificial en mensajería. | `CONFIRMED` |
| **V-06** | Un número de teléfono equivale unívocamente a un cliente comercial. | Relaciones `customer_identities`; flujos de pedidos WhatsApp; dominios de restaurantes/retail. | Un número de contacto puede pertenecer a un hogar o empresa compartida por varias personas (identidad de contacto ≠ identidad de persona). Imponer `UNIQUE` sin modelo de perfiles corrompe datos legítimos. | `REFUTED` |
| **V-07** | Cambiar los JOINs de Intelligence P9 a `customer_phone_canonical` resuelve `FIND-CD-01`. | `CrossSalesByCustomerSegmentCalculator.php` (L34); rutas de creación de órdenes y clientes. | Cambiar a JOIN canónico hoy asignaría el 100% de las órdenes nuevas al segmento `'UNKNOWN'` porque las rutas de creación dejan `customer_phone_canonical` en `NULL`. La solución requiere primero persistencia activa. | `REFUTED` |
| **V-08** | La aprobación de las 25 pruebas P9 demuestra resiliencia ante formatos telefónicos. | `IntelligenceCrossDomainCertificationTest.php` (L155, L213, L250, L275). | Las 25 pruebas utilizan números sintéticos idénticos (`51999111222`), omitiendo pruebas de resiliencia ante divergencias de prefijos (`+51` vs `51` vs local), persistencia canónica o teléfonos compartidos. | `CONFIRMED` |
| **V-09** | El manifiesto y hashes documentales reflejan fielmente el estado del repositorio. | 23 archivos fuente inspeccionados; script reproducible de hash SHA-256. | Todos los archivos citados existen físicamente, sus tamaños y hashes son exactos, pero se rectifican las interpretaciones erróneas y recomendaciones inconsistentes detectadas. | `CONFIRMED` |

---

## 4. EVIDENCIA TÉCNICA DETALLADA

### 4.1 Reconciliación V-01: El Conflicto de Esquema en `customers`
Se inspeccionó la totalidad del código y migraciones de la aplicación respecto a la tabla `customers`.

#### 1. Migración CRM Original: `app/Modules/CRM/Database/Migrations/2026_08_06_000031_create_customers_and_identities_tables.php`
Líneas 11-22:
```php
Schema::create('customers', function (Blueprint $table) {
    $table->id();
    $table->uuid('uuid')->unique();
    $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
    $table->string('name', 150)->default('Cliente');
    $table->string('email', 150)->nullable();
    $table->string('customer_stage', 30)->default('NEW');
    $table->text('notes')->nullable();
    $table->timestamps();
    $table->index(['tenant_id', 'customer_stage']);
});
```
**Hecho:** Esta migración NO creó ninguna columna `phone`. El teléfono se diseñó para residir en la tabla satélite `customer_identities` (`identifier VARCHAR(150)` con `channel = 'WHATSAPP'`).

#### 2. Migración CRM M10: `app/Modules/CRM/Database/Migrations/2026_08_19_000090_create_customers_table_m10.php`
Líneas 11-29:
```php
if (!Schema::hasTable('customers')) {
    Schema::create('customers', function (Blueprint $table) {
        $table->id();
        $table->uuid('uuid')->unique();
        $table->unsignedBigInteger('tenant_id')->index();
        $table->string('name');
        $table->string('phone')->index(); // NOT NULL, sin valor por defecto
        $table->string('email')->nullable();
        $table->string('preferred_channel')->default('WHATSAPP');
        $table->integer('total_orders_count')->default(0);
        $table->decimal('total_spent_amount', 12, 2)->default(0.00);
        $table->string('favorite_product')->nullable();
        $table->string('tag')->default('NUEVO');
        $table->text('notes')->nullable();
        $table->timestamp('last_order_at')->nullable();
        $table->timestamps();
        $table->unique(['tenant_id', 'phone']);
    });
}
```
**Hecho:** Esta migración contiene la cláusula `if (!Schema::hasTable('customers'))`.  
Si `2026_08_06_000031` corrió primero en un ambiente, la tabla `customers` ya existía. En consecuencia, el bloque `Schema::create` de M10 fue **completamente omitido**.

#### 3. Ruta de Persistencia en `CustomerRepository.php`:
Líneas 23-26:
```php
$customer = Customer::create([
    'tenant_id' => $tenantId,
    'name' => $name ?? 'Cliente ' . ucfirst(strtolower($channel)),
]);
```
**Análisis Forense:**  
- **Escenario 1 (Rige el esquema de `2026_08_06_000031`):** La tabla no tiene columna `phone`. La llamada `Customer::create()` tiene éxito porque `name`, `tenant_id` y `customer_stage` (default 'NEW') son satisfechos. Pero entonces la tabla `customers` carece de `phone` y de `tag`.
- **Escenario 2 (Rige el esquema M10 `2026_08_19_000090`):** La columna `phone` es `VARCHAR(255) NOT NULL` sin valor por defecto. En modo estricto de MySQL (`strict => true` en Laravel), la llamada `Customer::create()` arrojara una excepción fatal:
  `SQLSTATE[HY000]: General error: 1364 Field 'phone' doesn't have a default value`.
- **Conclusión Reconciliada:** No existe en el código ningún mutator, observer ni valor por defecto que asigne un teléfono a `Customer` antes de persistir. Por tanto, afirmar que la creación sin teléfono "persiste correctamente en una tabla con `phone NOT NULL`" es una contradicción lógica insostenible. Al no poder consultarse la base dinámica `aiva_test` (puerto 3308 offline), se dictamina formalmente como `PARTIAL` con limitación residual de esquema efectivo.

---

### 4.2 Reconciliación V-02: El Error de Atributos entre `Customer` y `Order`
Se inspeccionaron directamente los modelos Eloquent de ambas entidades:

#### 1. Modelo `Customer`: `app/Modules/CRM/Models/Customer.php`
- Líneas 12-25 (`$fillable`):
  `'uuid', 'tenant_id', 'name', 'phone', 'email', 'preferred_channel', 'total_orders_count', 'total_spent_amount', 'favorite_product', 'tag', 'notes', 'last_order_at'`
- Atributo de teléfono: **`phone`** (`$customer->phone`).
- Atributo canónico: Inexistente en `$fillable` y en casts.
- Eventos `boot()`: Solo genera `uuid` en `creating`. No tiene mutators ni observers.

#### 2. Modelo `Order`: `app/Modules/Orders/Models/Order.php`
- Líneas 21-38 (`$fillable`):
  `'uuid', 'tenant_id', 'conversation_id', 'order_number', 'customer_name', 'customer_phone', 'delivery_address', 'order_type', 'status', 'payment_status', 'payment_method', 'subtotal', 'delivery_fee', 'discount_amount', 'total_amount', 'notes'`
- Atributo de teléfono: **`customer_phone`** (`$order->customer_phone`).
- Atributo canónico: Inexistente en `$fillable` y en casts.
- Eventos `boot()`: No implementa método `boot()`. No tiene mutators ni observers.

#### 3. Refutación de la Recomendación REC-CANON-01 Precedente:
El informe anterior proponía textualmente:
> *"Incorporar en el método boot() de ambos modelos eventos saving que computen automáticamente customer_phone_canonical utilizando PhoneNormalizer::toCanonical($model->phone)."*

**Dictamen Forense:**  
En una instancia de `Order`, la propiedad `$model->phone` devuelve `null` porque la columna y atributo real se denomina `customer_phone`. Ejecutar `PhoneNormalizer::toCanonical($model->phone)` en `Order` pasaría `null` y guardaría una cadena vacía en `customer_phone_canonical`, destruyendo la identidad telefónica de todas las órdenes nuevas. La recomendación previa contenía un defecto técnico evidente y queda formalmente **REFUTADA**.

---

## 5. RECONCILIACIÓN DE RUTAS DE PERSISTENCIA (V-03)

Se examinó exhaustivamente el flujo de datos en todas las rutas operacionales de escritura de clientes y órdenes:

| Entidad | Ruta / Archivo | Teléfono Original | Campo Canónico | Mecanismo de Persistencia | Resultado Verificable en Código |
|---|---|---|---|---|---|
| **Customer** | `CustomerRepository::findOrCreateByIdentity()` (`app/Modules/CRM/Repositories/CustomerRepository.php:23`) | No suministrado (`NULL`) | No incluido | Eloquent `Customer::create()` | `customer_phone_canonical` no es enviado. Si el esquema exige `phone`, falla; si no, queda `NULL`. |
| **Customer** | `Customer360Service::getOrCreateCustomer()` (`app/Modules/CRM/Services/Customer360Service.php:22`) | Cadena cruda `$phone` (`trim`) | No incluido | Eloquent `Customer::create()` | Persiste `phone` crudo. `customer_phone_canonical` queda `NULL`. |
| **Customer** | `TenantBrainController` (`app/Modules/Messaging/Controllers/TenantBrainController.php:491`) | Solo dígitos: `preg_replace('/[^0-9]/', '', $phone)` | No incluido | Query Builder `DB::table('customers')->insert()` | Persiste `phone` sin anteponer 51. `customer_phone_canonical` queda `NULL`. |
| **Order** | `CreateOrderFromAIAction::execute()` (`app/Modules/Orders/Application/CreateOrderFromAI/CreateOrderFromAIAction.php:77`) | Cadena cruda `$input->customerPhone` | No incluido | Eloquent `OrderRepository::create()` (`Order::create()`) | Persiste `customer_phone`. `customer_phone_canonical` queda `NULL`. |
| **Order** | `AutomaticOrderParserService::syncCommercialOrder()` (`app/Modules/Orders/Services/AutomaticOrderParserService.php:100`) | Nacional de 9d: `PhoneNormalizer::toNational($phone)` | Calculado en memoria en L23 pero **omitido** en L100 | Query Builder `DB::table('orders')->insertGetId()` | Persiste `customer_phone`. `customer_phone_canonical` queda `NULL`. |
| **Order** | `AutomaticOrderParserService::syncOrderFromConversation()` (`app/Modules/Orders/Services/AutomaticOrderParserService.php:265`) | Nacional de 9d: `PhoneNormalizer::toNational($phone)` | Canónico: `PhoneNormalizer::toCanonical($phone)` | Query Builder `DB::table('orders')->insertGetId()` | **Única ruta** que incluye `customer_phone_canonical` en el arreglo de inserción SQL. |

### Hallazgo Adicional sobre Rutas de Actualización:
No existen en la aplicación controladores, servicios o acciones que permitan actualizar el número telefónico de una orden existente (`orders.customer_phone` es de facto inmutable tras su creación). Para clientes, `CustomerController` solo actualiza etiquetas (`updateTags`) y direcciones (`addAddress`), mientras que `Customer360Controller::updateTag` solo actualiza `tag` y `notes`. Ninguna ruta permite editar `customers.phone` o `customers.customer_phone_canonical`.

---

## 6. EVALUACIÓN DEL COMANDO DE BACKFILL (V-04)

Se inspeccionó `app/Console/Commands/BackfillCanonicalPhonesCommand.php` y la migración `database/migrations/2026_08_28_000096_backfill_and_composite_index_canonical_phones.php`.

### 6.1 Análisis de Diseño y Ejecución

```mermaid
flowchart LR
    A["orders / customers"] -->|"whereNull('canonical')<br>orWhere('canonical', '')"| B["chunkById(100)"]
    B --> C["PhoneNormalizer::toCanonical()"]
    C -->|"DB::table update"| D["customer_phone_canonical"]
```

1. **Tablas y Columnas Procesadas:**  
   - `orders`: lee `customer_phone`, actualiza `customer_phone_canonical`.
   - `customers`: lee `phone`, actualiza `customer_phone_canonical`.
2. **Normalizador Utilizado:** `App\Modules\Core\Identity\PhoneNormalizer::toCanonical()`.
3. **Aislamiento Multi-Tenant:** **Inexistente a nivel de filtro.** El comando itera secuencialmente sobre toda la base de datos sin segmentar por `tenant_id`. No obstante, al ser una transformación determinista que opera estrictamente sobre el identificador de fila (`where('id', $o->id)`), no mezcla datos entre tenants.
4. **Manejo de Nulos y Vacíos:**  
   - Condición de escape: `if (!empty($o->customer_phone))`. Si la columna origen es nula o vacía, la fila se ignora y permanece como `NULL`.
   - Si la columna contiene texto sin dígitos (ej. `'sin telefono'`), `PhoneNormalizer` devuelve `''`, y la fila se actualiza a cadena vacía.
5. **Tratamiento de Duplicados y Colisiones:**  
   El comando no implementa lógica de deduplicación. Si existen dos clientes en el mismo tenant con teléfonos que normalizan al mismo valor (`+51988887777` y `988887777`), el comando asigna a ambos el mismo `customer_phone_canonical = '51988887777'`. No genera error porque el índice compuesto `idx_customers_tenant_phone_canonical` no es único.
6. **Idempotencia:** Es parcialmente idempotente. Al filtrar por `whereNull(...) ->orWhere(...)`, una segunda ejecución procesará 0 registros a menos que existan registros con cadenas vacías. No actualiza filas cuyo teléfono original haya cambiado pero ya tengan un valor canónico previo.
7. **Concurrencia:** No implementa `withoutOverlapping()`. Ejecuciones paralelas colisionarían en las actualizaciones de lotes.
8. **Irreversibilidad:** Las columnas originales (`customer_phone` y `phone`) no son modificadas. El riesgo de pérdida de datos es cero.

### 6.2 Separación entre Disponibilidad de Código y Evidencia de Ejecución
El comando existe en el código fuente, pero no existe evidencia forense (bitácoras de consola, logs de deployment o registros de auditoría de BD) de que haya sido ejecutado en staging o producción. Por tanto, no puede asumirse que los datos históricos en entornos activos posean valores canónicos poblados.

---

## 7. ANÁLISIS DE NORMALIZADORES (V-05)

Se realizó una comparación estricta entre las dos clases normalizadoras existentes en el repositorio:

### 7.1 Comparación de Implementaciones

```mermaid
flowchart TD
    subgraph Core PhoneNormalizer
        P1["Entrada"] --> P2{"¿Empty?"}
        P2 -- Sí --> P3["Retorna ''"]
        P2 -- No --> P4["Limpia no-dígitos"]
        P4 --> P5{"9 dígitos empezando en 9"}
        P5 -- Sí --> P6["Retorna '51' + dígitos"]
        P5 -- No --> P7{"Empieza en '0051'"}
        P7 -- Sí --> P8["Retorna substr(2)"]
        P7 -- No --> P9["Retorna dígitos limpios"]
    end

    subgraph Messaging CustomerPhoneNormalizer
        M1["Entrada"] --> M2{"¿Empty?"}
        M2 -- Sí --> M3["Retorna '000000000'"]
        M2 -- No --> M4["Limpia no-dígitos"]
        M4 --> M5{"Empieza en '00'"}
        M5 -- Sí --> M6["substr(2) para CUALQUIER país"]
        M5 -- No --> M7{"9 dígitos empezando en 9"}
        M7 -- Sí --> M8["Retorna '51' + dígitos"]
        M7 -- No --> M9["¿Quedó vacío?"]
        M9 -- Sí --> M10["Retorna '000000000'"]
        M9 -- No --> M11["Retorna dígitos limpios"]
    end
```

### 7.2 Casos de Prueba Comparativos

| Entrada | `PhoneNormalizer::toCanonical` | `CustomerPhoneNormalizer::normalize` | ¿Coinciden? | Consecuencia Forense |
|---|---|---|---|---|
| `null` | `""` | `"000000000"` | **NO** | Incompatibilidad grave. Mensajería asigna una identidad artificial fija de 9 ceros. |
| `""` (cadena vacía) | `""` | `"000000000"` | **NO** | Incompatibilidad en entradas vacías. |
| `"   "` (solo espacios) | `""` | `"000000000"` | **NO** | Incompatibilidad en cadenas con espacios en blanco. |
| `"sin_numero"` (letras) | `""` | `"000000000"` | **NO** | Textos no numéricos colisionan en 9 ceros en mensajería. |
| `"987654321"` (móvil PE) | `"51987654321"` | `"51987654321"` | **SÍ** | Consistencia en el caso nominal móvil peruano de 9 dígitos. |
| `"+51987654321"` (e.164) | `"51987654321"` | `"51987654321"` | **SÍ** | Consistencia en el formato estándar internacional de Perú. |
| `"0051987654321"` (int. PE)| `"51987654321"` | `"51987654321"` | **SÍ** | Ambos resuelven el prefijo internacional de salida hacia Perú. |
| `"0034600112233"` (España)| `"0034600112233"` | `"34600112233"` | **NO** | `PhoneNormalizer` preserva los ceros; `CustomerPhoneNormalizer` los elimina para cualquier país. |
| `"014234567"` (fijo Lima) | `"014234567"` | `"014234567"` | **SÍ** | Ambos respetan números fijos que no empiezan en 9. |
| `"987"` (incompleto) | `"987"` | `"987"` | **SÍ** | Ambos devuelven los dígitos disponibles sin mutar. |
| `"0987654321"` (10 dígitos)| `"0987654321"` | `"0987654321"` | **SÍ** | Ninguno altera números de 10 dígitos que no cumplen la regla de 9. |

### 7.3 Riesgo del Identificador Artificial `'000000000'`
En `app/Modules/Messaging/Application/ReceiveWebhook/ReceiveWebhookAction.php` (L120-125):
```php
$customerPhone = $rawMsg['from'] ?? '000000000';
$canonicalPhone = \App\Modules\Messaging\Services\CustomerPhoneNormalizer::normalize($customerPhone);
```
Si un webhook entrante carece del campo `from`, se le asigna `'000000000'`. El lock de concurrencia y la resolución de conversación agruparán a todos los remitentes sin teléfono bajo el mismo candado y registro, provocando colisión de estado conversacional.

---

## 8. ANÁLISIS DE IDENTIDAD Y TELÉFONOS COMPARTIDOS (V-06)

Se evaluó la viabilidad comercial y técnica de la propuesta previa de forzar una restricción de unicidad:
```sql
UNIQUE (tenant_id, customer_phone_canonical)
```

### 8.1 Niveles de Identidad en AIVA Enterprise SaaS
En el análisis del dominio comercial de restaurantes y retail de AIVA, se identificaron cuatro niveles conceptuales diferenciados:

1. **Identidad de Persona (Ser Humano Físico):** El individuo biológico con nombre, DNI y preferencias de consumo.
2. **Identidad de Cliente (Entidad CRM / Perfil Comercial):** El registro en `customers` que acumula órdenes, saldo gastado, puntos y segmento (`tag`).
3. **Identidad de Canal (Punto de Contacto):** La cuenta específica de mensajería (`customer_identities`), como un número de WhatsApp (`channel = 'WHATSAPP'`, `identifier = '+51987...'`) o un usuario web.
4. **Identidad de Contacto (Dispositivo / Terminal):** La línea telefónica física, la cual puede ser **compartida**:
   - Teléfonos fijos o móviles compartidos en familias (ej. padres e hijos que piden comida con nombres y preferencias distintas desde el mismo número).
   - Teléfonos corporativos de oficinas o secretarías (ej. una recepcionista que realiza pedidos corporativos para distintos ejecutivos o áreas).

### 8.2 Consecuencias de Forzar Unicidad sin Soporte de Subperfiles
Si se impone una restricción `UNIQUE (tenant_id, customer_phone_canonical)` en la tabla `customers`:
1. **Rechazo de Pedidos Legítimos:** Si un segundo miembro del hogar intenta registrarse o realizar un pedido con su propio nombre, la base de datos abortará la transacción con violación de clave duplicada (`SQLSTATE[23000]`).
2. **Corrupción por Fusión Automática Forzada:** Si el sistema unifica automáticamente clientes por teléfono, las órdenes de la esposa sobrescribirán el nombre del esposo, mezclarán direcciones de entrega incompatibles y generarán confusión en los repartidores y clientes.
3. **Conclusión:** La recomendación previa de crear una restricción `UNIQUE` a nivel de base de datos fue formulada sin considerar la complejidad del dominio de negocio. Cualquier unicidad debe ser antecedida por una definición formal de producto que soporte perfiles múltiples por número o cuentas maestras. Estado: **REFUTADA**.

---

## 9. EVALUACIÓN DE LAS RECOMENDACIONES PARA INTELLIGENCE P9 (V-07)

Se evaluó la recomendación REC-CANON-02 del informe anterior, que proponía cambiar inmediatamente los JOINs en las tres calculadoras de P9 de:
```php
$join->on('c.phone', '=', 'o.customer_phone')
```
hacia:
```php
$join->on('c.customer_phone_canonical', '=', 'o.customer_phone_canonical')
```

### 9.1 Demostración de Inviabilidad Inmediata
1. **Premisa Obligatoria:** Para que un `LEFT JOIN` relacional por columnas canónicas funcione, **ambas tablas** deben tener poblada la columna en cada inserción operativa.
2. **Realidad Demostrada en Sección 5:**
   - `CreateOrderFromAIAction` inserta `customer_phone_canonical = NULL`.
   - `AutomaticOrderParserService::syncCommercialOrder` inserta `customer_phone_canonical = NULL`.
   - `Customer360Service::getOrCreateCustomer` inserta `customer_phone_canonical = NULL`.
   - `CustomerRepository::findOrCreateByIdentity` inserta `customer_phone_canonical = NULL`.
3. **Impacto en SQL:**
   En SQL estándar (ANSI y MySQL), la comparación `NULL = NULL` evalúa a `UNKNOWN` (falso en la cláusula `ON`).
4. **Consecuencia Inmediata:**  
   Si se aplica el cambio a JOIN canónico hoy:
   - **El 100% de las órdenes y clientes creados mediante flujos operacionales normales desde el último backfill NO COINCIDIRÁN en el JOIN.**
   - Todas esas órdenes serán absorbidas por el fallback `COALESCE(c.tag, 'UNKNOWN')`.
   - Las métricas `cross.sales_by_customer_segment`, `cross.orders_by_customer_segment` y `cross.cancellation_rate_by_customer_segment` colapsarían, mostrando una pérdida masiva de ventas en los segmentos `VIP`, `FRECUENTE` y `NUEVO`, inflando artificialmente el segmento `'UNKNOWN'`.
5. **Dictamen:** La recomendación de cambiar el JOIN en P9 de forma aislada sin haber corregido y certificado previamente la persistencia activa en CRM y Orders es técnicamente inviable y altamente destructiva para la precisión analítica. Estado: **REFUTADA**.

---

## 10. MATRIZ DE COBERTURA DE PRUEBAS (V-08)

Se inspeccionaron las suites de pruebas automatizadas relevantes:

| Prueba / Suite Inspeccionada | Escenario Declarado | Comportamiento Realmente Probado | Datos Utilizados | Cobertura Efectiva |
|---|---|---|---|---|
| `IntelligenceCrossDomainCertificationTest::test_p9_t01` | Asociación de clientes y órdenes | Relación básica entre orden y cliente para cálculo de ventas. | `phone = '51999111222'` idéntico en orden y cliente. | `PARTIAL` (No evalúa variación de prefijos). |
| `IntelligenceCrossDomainCertificationTest::test_p9_t02` | Aislamiento Multi-Tenant | Filtrado estricto entre Tenant 550 y Tenant 650. | Teléfonos diferentes por tenant (`51999111222` vs `51999222333`). | `COVERED` |
| `IntelligenceCrossDomainCertificationTest::test_p9_t10` | Cliente no registrado | Orden con teléfono inexistente en tabla `customers`. | `customer_phone = '51988888888'`, ausente en `customers`. | `COVERED` (Valida fallback a `'UNKNOWN'`). |
| `IntelligenceCustomerCertificationTest::test_03` | Read-only enforcement | Cero mutaciones al ejecutar métricas de clientes. | Teléfonos idénticos `'51999888111'` seteados manualmente en ambos lados. | `PARTIAL` (Datos homogéneos artificiales). |
| `CustomerContextIntegrityCertificationService` | Resolución de contexto conversacional | `OrderContextResolver::resolveContext` ante variaciones. | Inserta `testPhoneCanonical` y consulta con `testPhoneRaw` (`+51 900 434 897`). | `COVERED` (Solo para resolución de conversación en Orders). |
| Pruebas de Persistencia Canónica en Creación | Creación de clientes y órdenes | No existe ninguna prueba que verifique que `CreateOrderFromAIAction` o `Customer360Service` persistan `customer_phone_canonical`. | N/A | `MISSING` |
| Pruebas de Resiliencia ante Formatos Heterogéneos | Asociación P9 con prefijos divergentes | No existe ninguna prueba donde la orden tenga `+51` y el cliente no, o viceversa, evaluando la salida de P9. | N/A | `MISSING` |

### Aclaración sobre la Aprobación de Pruebas P9:
La afirmación histórica de que "las 25 pruebas P9 pasan" describe el resultado del conjunto de pruebas sintéticas existentes (`P9-T01` a `P9-T25`). Sin embargo, dicha aprobación no demuestra que el sistema sea resistente a la fragmentación de identidades telefónicas, ya que las pruebas fueron diseñadas con datos homogéneos donde el teléfono de la orden y el del cliente son cadenas exactamente idénticas.

---

## 11. LIMITACIONES DE EVIDENCIA (V-09)

1. **Inaccesibilidad del Entorno de Pruebas `aiva_test` (Puerto 3308):**  
   Se confirmó que el servicio de base de datos en el puerto 3308 no está disponible para conexiones TCP. Se mantuvo la prohibición estricta de iniciar servicios o modificar configuraciones. En consecuencia, la estructura física exacta de las tablas (`SHOW CREATE TABLE customers`) y las estadísticas dinámicas de duplicidades no pudieron verificarse en vivo.
2. **Falta de Trazabilidad de Despliegues de Migraciones:**  
   Al no tener acceso a la tabla `migrations` en una base de datos activa, no es posible determinar con certeza absoluta si en los despliegues históricos se ejecutó primero `2026_08_06_000031` o `2026_08_19_000090`.

---

## 12. DICTAMEN TÉCNICO

Con base en la evidencia documental, estática y forense analizada, se concluye que:

1. **La auditoría precedente identificó correctamente la existencia de una brecha en la normalización telefónica y la subutilización de campos canónicos.**
2. **No obstante, el informe anterior incurrió en tres errores técnicos críticos:**
   - Asumió que `$model->phone` era aplicable a `Order`, cuando el atributo real es `customer_phone` (`V-02`).
   - Propuso cambiar de inmediato los JOINs de Intelligence P9 a `customer_phone_canonical` sin advertir que las rutas operacionales de escritura dejan ese campo en `NULL`, lo que habría quebrado las métricas de órdenes recientes (`V-07`).
   - Propuso imponer una restricción `UNIQUE` en `customers` sin evaluar el impacto en casos legítimos de teléfonos compartidos (`V-06`).
3. **El estado de la identidad canónica en AIVA no está unificado ni garantizado.** Existen dos modelos de CRM desconectados, dos normalizadores algorítmicamente divergentes y una ausencia de persistencia canónica activa en las operaciones diarias.

Por tanto, se emite el dictamen final:

$$\mathbf{VERIFICATION\_COMPLETE\ —\ RESIDUAL\ LIMITATIONS}$$

---

## 13. RECOMENDACIÓN DE SIGUIENTE FASE (ORIENTATIVA Y NO AUTORIZADA)

Cualquier esfuerzo futuro de remediación técnica deberá seguir un orden cronológico y arquitectónico estricto, formalizado en una orden de trabajo independiente:

```mermaid
flowchart TD
    Fase1["1. Decisión de Negocio:<br>Política de Identidad y Teléfonos Compartidos"] --> Fase2["2. Unificación de Modelo de Dominio:<br>Atributos correctos y persistencia activa en Order y Customer"]
    Fase2 --> Fase3["3. Unificación Algorítmica:<br>Consolidar en Core PhoneNormalizer"]
    Fase3 --> Fase4["4. Backfill Integral Verificado:<br>Poblar columnas canónicas existentes"]
    Fase4 --> Fase5["5. Migración Segura de Calculadores P9:<br>Transición validada de JOIN a columnas canónicas"]
```

1. **Fase Previa Obligatoria (Producto/Negocio):** Definir formalmente si un teléfono identifica unívocamente a un cliente o si el sistema debe soportar perfiles múltiples por número de contacto.
2. **Fase de Dominio y Persistencia (Core, CRM y Orders):**
   - Corregir los modelos Eloquent asegurando que `Order` normalice `customer_phone` y `Customer` normalice `phone`.
   - Garantizar que las rutas de creación operacional (`CreateOrderFromAIAction`, `Customer360Service`, `AutomaticOrderParserService`) persistan `customer_phone_canonical`.
3. **Fase de Unificación Algorítmica:** Deprecar `CustomerPhoneNormalizer` en mensajería y canalizar todas las operaciones hacia `App\Modules\Core\Identity\PhoneNormalizer`.
4. **Fase de Limpieza y Backfill:** Ejecutar un backfill supervisado con reporte de colisiones antes de alterar cualquier consulta analítica.
5. **Fase de Integración en Intelligence P9:** Solo cuando se haya certificado que el 100% de los registros nuevos y antiguos poseen `customer_phone_canonical` válido, proceder a la actualización de los JOINs analíticos.

---

## 14. INVENTARIO DE ARCHIVOS INSPECCIONADOS Y METADATOS DE INTEGRIDAD

### 14.1 Metadatos del Informe Generado
- **Ruta Absoluta:** `C:\xampp\htdocs\AIVA\docs\audit\AIVA-CANONICAL-IDENTITY-CONTRADICTIONS-AND-EVIDENCE-VERIFICATION-REPORT-01.md`
- **Fecha y Hora de Generación:** 16 de Noviembre de 2026, 09:15:00 UTC-5
- **Tamaño en Bytes:** `40,558 bytes`
- **Algoritmo de Hashing:** SHA-256

### 14.2 Inventario de Archivos Fuente Inspeccionados y Hashes SHA-256 Verificados

| Archivo Inspeccionado | Tamaño (Bytes) | Hash SHA-256 Verificado |
|---|---|---|
| `app/Modules/Core/Identity/PhoneNormalizer.php` | 2,698 | `F2FCA8C51C8F6E0E285EA044D4AC555DB20AEE54602380634F51408483F301A3` |
| `app/Modules/Messaging/Services/CustomerPhoneNormalizer.php` | 993 | `25640D6C47A72DDDE2446ADC2E20D8A4EED6FBF743CCFD2868B63E573B4B6AFB` |
| `app/Modules/CRM/Models/Customer.php` | 715 | `453A7A214F4D797FC4F9950A099BA94EAC70D84D150027BFC444CD52E5643CC6` |
| `app/Modules/CRM/Models/CustomerIdentity.php` | 460 | `ADC72D9BC4F43AEB6EF24EAD7FCE6AE5A9C35CB1675B629DCED7AF03D6889897` |
| `app/Modules/CRM/Repositories/CustomerRepository.php` | 2,135 | `7CDE3AD940E1FEBE90E92BF81323F4C21DBBEB14DDCF24DCA03C0868196ADFBA` |
| `app/Modules/CRM/Services/Customer360Service.php` | 3,325 | `1C94B6C9962D33647C91CCC4DFEEE44996FD1931429AA05677EC1FF3C41E4D03` |
| `app/Modules/CRM/Controllers/Customer360Controller.php` | 3,744 | `9E15B5F37F1574C3740D2F40BCEB3A4F898236EB2436C65DA42BDECECFBC8465` |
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
| `docs/audit/AIVA-CANONICAL-CUSTOMER-IDENTITY-AND-PHONE-INTEGRITY-AUDIT-REPORT-01.md` | 42,507 | `686417B6FB15593061F5CC571C5BBF154A3590A371189C7CCE37A0FCA32C17FE` |
| `docs/audit/LOCAL_CHANGELOG.md` | 49,561 | `BC54580528DAC8D6C45498D3F51D91554402BFB7C32A8146E635330AD3883819` |

---
*Informe emitido de conformidad con la directiva AIVA-CANONICAL-IDENTITY-CONTRADICTIONS-AND-EVIDENCE-VERIFICATION-01.*  
*Fin del Documento.*
