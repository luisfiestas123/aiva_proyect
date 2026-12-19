# AIVA ENTERPRISE SAAS
# ORDEN DE RECONCILIACIÓN CRÍTICA FINAL
## Addendum de Identidad Canónica de Clientes — Corrección de Contradicciones, Integridad de Evidencia y Cierre de Invariantes

**Documento ID:** `AIVA-CANONICAL-CUSTOMER-IDENTITY-FINAL-CRITICAL-RECONCILIATION-ADDENDUM-01`  
**Directiva de Origen:** `AIVA-CANONICAL-CUSTOMER-IDENTITY-FINAL-CRITICAL-RECONCILIATION-ORDER-01`  
**Directiva Matriz:** `AIVA-CANONICAL-CUSTOMER-IDENTITY-FINAL-DOCUMENTARY-GAP-CLOSURE-ORDER-01`  
**Documento Principal Objeto de Reconciliación:** `AIVA-CANONICAL-CUSTOMER-IDENTITY-FINAL-DOCUMENTARY-GAP-CLOSURE-REPORT-01.md`  
**Proyecto:** AIVA Enterprise SaaS  
**Áreas:** Core / CRM / Identity / Orders / Messaging / Intelligence / Governance  
**Fecha:** 2026-11-18  
**Modalidad:** `READ-ONLY / DOCUMENTARY CORRECTION ONLY / NO IMPLEMENTATION`  
**Prioridad:** `CRITICAL`  
**Estado Inicial:** `DOCUMENTARY GAP CLOSURE PARTIAL`  
**Dictamen Final Oficial:** **`CRITICAL RECONCILIATION COMPLETE`**

---

## 1. IDENTIFICACIÓN Y ALCANCE

El presente documento constituye el **Addendum de Reconciliación Crítica Final**, emitido en respuesta directa a la orden de servicio `AIVA-CANONICAL-CUSTOMER-IDENTITY-FINAL-CRITICAL-RECONCILIATION-ORDER-01`.

Su propósito único y vinculante es ejecutar una reconciliación documental exhaustiva, acotada y trazable de las ocho (8) brechas críticas (H-01 a H-08) detectadas durante la revisión independiente del informe principal `AIVA-CANONICAL-CUSTOMER-IDENTITY-FINAL-DOCUMENTARY-GAP-CLOSURE-REPORT-01.md`.

### Alcance y Régimen de Precedencia:
1. Este addendum **complementa** los documentos anteriores del expediente. **No los sobrescribe, no los elimina ni los modifica físicamente**.
2. En caso de discrepancia conceptual, metodológica o de gobernanza entre el informe principal y este addendum, **prevalecen de forma estricta las correcciones aquí documentadas**.
3. **No autoriza rediseñar la arquitectura** ni convierte propuestas documentales en decisiones técnicas aprobadas.
4. Distingue rigurosamente entre:
   - Evidencia documental.
   - Evidencia estática de código y esquema.
   - Evidencia dinámica (inexistente en esta sesión).
   - Decisiones de negocio y arquitectura pendientes de ratificación formal.

---

## 2. RESUMEN EJECUTIVO DE LOS HALLAZGOS H-01 A H-08

Se sintetiza la corrección documental aplicada sobre cada brecha crítica:

- **H-01 (Identidad y Teléfono):** Se erradica la equiparación entre coincidencia sintáctica telefónica e identidad confirmada. Se desacoplan formalmente seis (6) capas de identidad y se redefine la categoría `IDENTIFIED`, exigiendo evidencia de resolución explícita adecuada al nivel de identidad que se pretende afirmar.
- **H-02 (Reasignación de ContactPoint):** Se suprime la terminación automática de asociaciones ante discrepancias de nombre o cambios de sesión. Se proponen los estados documentales `ACTIVE`, `REVIEW_REQUIRED`, `SUSPENDED` y `TERMINATED`, asegurando la preservación del historial.
- **H-03 (Concurrencia e Integridad de Asociaciones):** Se corrige la insuficiencia del bloqueo individual de Customer, especificando el bloqueo del padre `ContactPoint` existente y Named Locks deterministas para puntos inexistentes. Se califica formalmente como `PARTIAL — TECHNICAL VALIDATION PENDING`, descartando cualquier afirmación de "cero deadlocks".
- **H-04 (GUEST y Resolución Tardía):** Se desacopla la atribución original histórica del pedido de su resolución posterior. Se evalúan de forma neutral dos alternativas arquitectónicas (Alternativa A: tabla separada de linaje; Alternativa B: columnas duales) sin adoptar decisiones unilaterales.
- **H-05 (Evidencia Exhaustiva del Esquema):** Se sustituye la generalización de migraciones base por un inventario estático exhaustivo de los 91 archivos de migración del repositorio, detallando los 13 directamente relevantes con sus líneas y hashes recalculados, bajo el dictamen `NOT FOUND IN THE SOURCES EXAMINED`.
- **H-06 (Corrección de Estados GC):** Se deflactan los controles sobrevalorados (GC-02, GC-03, GC-04, GC-08, GC-10, GC-11, GC-13, GC-14, GC-15, GC-17, GC-19, GC-21 y GC-22) para ajustarlos estrictamente al alcance demostrable de las fuentes.
- **H-07 (Identidad Histórica de ADR, BD y AD):** Se reconstruye la trazabilidad histórica de identificadores, restituyendo los significados originales de ADR-01..07, BD-01..04 y AD-01..04, y asignando a los temas nuevos el estado `PROPOSED_NEW_ID_PENDING_REGISTRY_APPROVAL`.
- **H-08 (Invariantes Técnicas, Comerciales y Legales):** Se clasifican todas las invariantes en 5 categorías formales, purgando afirmaciones normativas o fiscales no fundadas (INV-INT-04 e INV-ORD-03).

---

## 3. CORRECCIÓN INDIVIDUAL DE CADA HALLAZGO (H-01 A H-08)

### 3.1. H-01 — Separación de Identidad y Coincidencia Telefónica

#### Contradicción Resuelta
El informe principal definía en F-07 la categoría `IDENTIFIED` como una asociación determinista 1:1 basada en coincidencia exacta de teléfono canónico, contradiciendo la invariante F-03 que reconoce que la posesión de un canal telefónico no acredita identidad personal, civil o patrimonial. Un número telefónico puede ser compartido en el ámbito familiar o laboral, reciclado por la operadora telefónica, o transferido de usuario.

#### Separación Expresa de Seis (6) Capas de Identidad y Canal
1. **Identificación del Punto de Contacto:** Constatación técnica de que una cadena normalizada (e.g. `519XXXXXXXX`) existe en el repositorio o mensaje.
2. **Posesión Temporal del Canal:** Control de la sesión activa, dispositivo o socket de mensajería en un instante dado $t$.
3. **Autenticación de Sesión:** Validación criptográfica del webhook o desafío efímero (OTP).
4. **Selección Explícita de Perfil Comercial:** Declaración consciente del usuario indicando bajo qué perfil o persona actúa.
5. **Identidad Personal o Jurídica:** Reconocimiento fehaciente del titular de derechos y obligaciones civiles/tributarias.
6. **Autorización Comercial/Transaccional:** Consentimiento explícito para comprometer fondos o consultar datos patrimoniales sensibles.

#### Reformulación Normativa de Categorías de Resolución
- **`IDENTIFIED`:** Estado asignado **exclusivamente** a un pedido cuya identidad ha sido resuelta y atribuida unívocamente a un `Customer` sobre la base de **evidencia de resolución explícita y verificada bajo una política de identidad previamente aprobada**. La coincidencia exacta de teléfono canónico es únicamente un indicio necesario pero **insuficiente** por sí solo para declarar `IDENTIFIED`.
- **`AMBIGUOUS`:** Estado obligatorio cuando el punto de contacto coincide con múltiples perfiles activos, cuando existe discrepancia sustantiva entre el nombre declarado y el perfil registrado, cuando hay indicios de reciclaje de línea o cuando la evidencia disponible es contradictoria o insuficiente para resolver con certeza.
- **`UNRESOLVED_WITH_CONTACT`:** Pedido con punto de contacto sintácticamente válido pero sin perfil previo ni evidencia de identidad civil.
- **`INVALID`:** Pedido con datos de contacto no normalizables, corruptos o con centinelas espurios (`'000000000'`).
- **`WITHOUT_CONTACT`:** Pedido formalizado sin datos de contacto (`NULL` o vacío).

> [!IMPORTANT]
> Queda estrictamente **PROHIBIDO** resolver automáticamente una identidad personal mediante similitud fonética de nombre, coincidencia telefónica ciega o inferencia probabilística de modelos de lenguaje (LLM).

---

### 3.2. H-02 — Reasignación de ContactPoint y Preservación de Asociaciones

#### Contradicción Resuelta
El informe principal prescribía terminar la asociación histórica fijando `valid_to = NOW()` ante discrepancias de nombre o cambios de sesión. Esto destruía la continuidad de clientes legítimos ante eventos rutinarios (reinicios de app, correcciones tipográficas o compras para terceros).

#### Estados Conceptuales Propuestos de la Asociación Customer–ContactPoint
Se establecen documentalmente cuatro (4) estados de ciclo de vida de una asociación (propuestas de diseño, sin implementación física):
1. **`ACTIVE`:** Asociación vigente, verificada y operativa.
2. **`REVIEW_REQUIRED`:** Estado preventivo ante discrepancias de nombre, indicios de rotación o sospecha de reasignación.
3. **`SUSPENDED`:** Asociación inhabilitada temporalmente para transacciones automáticas hasta resolución formal.
4. **`TERMINATED`:** Asociación cerrada definitivamente mediante fijación de `valid_to = NOW()`.

#### Reglas de Transición y Preservación Histórica
- **Prohibición de Terminación Automática:** Se prohíbe de forma absoluta transicionar una asociación a `TERMINATED` basándose exclusivamente en:
  - Cambio de sesión o token de webhook.
  - Cambio de dispositivo o cliente de WhatsApp.
  - Diferencia de nombre o discrepancia en el formato del nombre.
  - Inicio de una nueva conversación.
  - Nuevo intento de autenticación OTP.
  - Coincidencia con otro perfil comercial en contactos compartidos (BD-01).
- **Protocolo ante Sospecha de Reasignación:**
  1. Preservar intacta la asociación histórica previa en CRM.
  2. Registrar la discrepancia clasificando el nuevo pedido como `REVIEW_REQUIRED` o `AMBIGUOUS`.
  3. Evitar atribuir automáticamente al usuario actual los datos o pedidos del titular anterior.
  4. Impedir que una sesión nueva sobrescriba o mute la historia del cliente anterior.
  5. Mantener intacta toda la evidencia histórica sin borrado físico (`DELETE`).
  6. *Evitar interpretación de rechazo:* El estado `REVIEW_REQUIRED` se define conceptualmente como una cola de verificación operativa y en ningún caso como un rechazo definitivo de la compra ni de la identidad.


---

### 3.3. H-03 — Concurrencia e Integridad de Asociaciones

#### Insuficiencia del Bloqueo Exclusivo de Customer
Se corrige formalmente la especificación del informe principal: bloquear exclusivamente la fila `Customer` (`SELECT id FROM customers ... FOR UPDATE`) no serializa las operaciones concurrentes que afectan a un mismo `ContactPoint` cuando intervienen clientes diferentes.

#### A. Unicidad de Asociaciones y Alternativas Evaluadas
- **Evaluación de `UNIQUE (tenant_id, customer_id, contact_point_id)` Ciego:** Si se aplicara una restricción de unicidad estricta e incondicional sobre estas tres columnas, el motor de base de datos **impediría permanentemente que un cliente reactive un número telefónico** que utilizó en el pasado y dio de baja legítimamente (`valid_to IS NOT NULL`).
- **Alternativa Conceptual con Garantías Equivalentes:** Para permitir múltiples intervalos históricos cerrados pero impedir estrictamente más de una asociación activa simultánea entre el mismo cliente y punto de contacto, se evalúa un **marcador generado de asociación activa**:
  ```sql
  -- Propuesta conceptual de diseño (sin implementación física):
  is_active_association TINYINT GENERATED ALWAYS AS (
      CASE WHEN valid_to IS NULL THEN 1 ELSE NULL END
  ) STORED,
  UNIQUE KEY uq_active_customer_contact (tenant_id, customer_id, contact_point_id, is_active_association)
  ```
  *Fundamento:* En el motor MySQL e InnoDB, los valores `NULL` no colisionan entre sí en índices únicos. Esto permite múltiples registros históricos inactivos (`valid_to IS NOT NULL` $\rightarrow$ `is_active_association IS NULL`), pero impone a nivel de motor un máximo de un registro activo (`is_active_association = 1`) para la misma terna `(tenant_id, customer_id, contact_point_id)`. Esta restricción **no impide** que el mismo `contact_point_id` se asocie activamente a otros `customer_id` distintos (soportando formalmente líneas compartidas).

#### B. Bloqueo de la Entidad Padre ContactPoint
Se establece como requisito que toda transacción que modifique asociaciones debe asegurar la serialización sobre el punto de contacto:
- **Caso A (ContactPoint Existente):** Bloqueo pesimista directo sobre la fila padre física preexistente:
  ```sql
  SELECT id FROM contact_points WHERE id = :contact_point_id AND tenant_id = :tenant_id FOR UPDATE;
  ```
- **Caso B (ContactPoint Inexistente):** Ningún comando `SELECT ... FOR UPDATE` puede bloquear una fila que aún no existe en las páginas de datos de InnoDB. Intentar buscarla induce *gap locks* susceptibles de deadlocks cruzados. Por ende, la creación concurrente exige:
  1. *Named Lock Previo:* Asegurar exclusión mutua mediante un Named Lock determinista derivado del canal y valor canónico antes de consultar o intentar insertar.
  2. *Restricción Única Física en Motor:* `UNIQUE KEY (tenant_id, channel, canonical_value)` en `contact_points`.
  3. *Tratamiento de Colisiones:* Si la inserción colisiona por carrera concurrente (`ER_DUP_ENTRY / 1062`), la aplicación captura el error y recupera el `id` creado por la transacción ganadora.

#### C. Especificación Formal de Named Locks (`GET_LOCK`) en MySQL 8.0
De acuerdo con la documentación oficial del motor (**MySQL 8.0 Reference Manual §12.14**):
1. **Límite de Longitud y Derivación Hash:** MySQL 8.0 restringe los nombres de lock a un **máximo absoluto de 64 caracteres**. Para no truncar ni colisionar valores telefónicos o correos extensos, el nombre del lock debe derivarse mediante un hash criptográfico determinista y acotado:
   ```sql
   -- Longitud total: 8 car. ('aiva_cp_') + 56 car. (hash SHA-256 truncado) = 64 caracteres
   SET @lock_name = CONCAT('aiva_cp_', SUBSTRING(SHA2(CONCAT(:tenant_id, ':', :channel, ':', :canonical_value), 256), 1, 56));
   SELECT GET_LOCK(@lock_name, 5);
   ```
2. **Inclusión Inequívoca del Tenant:** El identificador del tenant forma parte mandatoria de la entrada de la función hash para garantizar que transacciones de tenants distintos jamás colisionen ni compitan por el mismo lock.
3. **Timeout y Manejo de Retorno:** Timeout mandatorio de 5 segundos. Si la función retorna `0` (tiempo agotado) o `NULL` (error del motor o hilo abortado), la aplicación opera en **Fail-Closed**: interrumpe la operación, ejecuta rollback y libera locks previos.
4. **Semántica de Sesión y Liberación:** Los named locks pertenecen a la **conexión física de base de datos** y **NO se liberan con `COMMIT` ni `ROLLBACK`**. Su liberación debe ser explícita mediante `RELEASE_LOCK(@lock_name)` en bloques `finally` de la aplicación o `RELEASE_ALL_LOCKS()` en middleware de reciclaje de conexiones del pool. Si la conexión TCP se corta físicamente, el servidor MySQL libera automáticamente los locks asociados a esa sesión.
5. **Límites Anti-Deadlock:** Queda expresamente documentado que **el orden lexicográfico de adquisición de Named Locks NO elimina todos los deadlocks**. Los deadlocks internos de InnoDB originados por gap locks o índices secundarios permanecen como un riesgo residual que exige una política de reintentos limitados (máximo 3 con backoff exponencial).

#### D. Consistencia del Contacto Primario
1. **Representación y Alcance:** La regla implementada mediante la columna virtual generada `active_primary_channel` restringe a lo sumo un contacto primario activo **por cada canal (`channel`) específico** de un cliente (e.g. un teléfono en WhatsApp y un correo en Email), y **NO un único contacto primario global** entre todos los canales combinados.
2. **Reemplazo Concurrente sin Baja de Contacto:** Para sustituir un contacto primario, la transacción debe **desmarcar la condición primaria** fijando `is_primary = 0`, **conservando activa la asociación histórica (`valid_to IS NULL`)**. En ningún caso el reemplazo de primario debe fijar `valid_to = NOW()`, reservando la terminación temporal exclusivamente para desvinculaciones justificadas.

> **ESTADO FORMAL DE H-03:** **`PARTIAL`**  
> Justificación: Las garantías de concurrencia están especificadas documentalmente pero carecen de validación dinámica en pruebas de estrés bajo carga (TV-02). Queda prohibido declarar *Zero Deadlocks* o *Concurrency Certified*.

---

### 3.4. H-04 — GUEST y Resolución Tardía de Pedidos

#### Contradicción Resuelta
La afirmación previa de inmutabilidad absoluta de `orders.customer_id` tras la confirmación no contemplaba un mecanismo auditable para asociar compras que fueron confirmadas legítimamente como anónimas (`GUEST`, `customer_id IS NULL`) cuando la identidad del comprador es verificada con posterioridad.

#### Separación Conceptual de Seis (6) Elementos de Atribución
1. **Identidad Conocida al Crear el Pedido:** Cliente vinculado en la captura inicial de la orden (o `NULL` si fue compra invitada).
2. **Identidad Resuelta al Confirmar el Pedido:** Cliente formalmente atribuido en el evento de confirmación comercial.
3. **Identidad Descubierta Posteriormente:** Cliente identificado tras la confirmación (e.g. conciliación de comprobante de pago o reclamo de soporte).
4. **Customer Relacionado Comercialmente:** Perfil vigente en CRM para fines de atención al cliente, fidelización y scoring.
5. **Evidencia de Resolución Posterior:** Registro documental o token criptográfico que justifica la rectificación tardía.
6. **Responsable y Motivo de la Rectificación:** Identificador del operador o sistema que autorizó la vinculación y causa registrada.

#### Evaluación Neutral de Alternativas Arquitectónicas (Sin Selección Unilateral)
Se documentan dos alternativas conceptuales que permanecen como propuestas abiertas:
- **Alternativa A (Tabla Separada de Linaje/Resolución `order_customer_resolutions`):**  
  *Caracterización:* Candidata conservadora. `orders.customer_id` permanece inmutablemente `NULL`, preservando el hecho histórico puro en la tabla transaccional. La vinculación comercial posterior se almacena en una entidad independiente de resolución con su evidencia y responsable.  
  *Límite:* Requiere consultas con JOIN en CRM y no está formalmente aprobada.
- **Alternativa B (Columnas Duales en la Tabla `orders`):**  
  *Caracterización:* Alternativa comparativa. La orden mantiene `original_customer_id` (inmutable, `NULL` para GUEST) y `current_customer_id` (mutable post-confirmación con metadatos de auditoría).  
  *Límite:* Exige relajar la inmutabilidad física de filas en `orders`, lo cual carece de autorización técnica.

#### Invariantes Obligatorias de la Resolución Tardía
1. La atribución original histórica **jamás se sobrescribe silenciosamente**.
2. La resolución posterior **no altera los snapshots históricos** (`customer_name_snapshot`, `customer_phone_snapshot`) congelados al confirmar.
3. Una identificación tardía **no modifica automáticamente las métricas históricas** de períodos analíticos cerrados en Intelligence P9.
4. Toda rectificación debe ser **estrictamente auditable**, conservando fecha, evidencia, origen y responsable.
5. La relación comercial vigente en CRM **no debe confundirse ni fusionarse** con la atribución histórica transaccional del pedido.

---

### 3.5. H-05 — Evidencia Exhaustiva del Esquema

#### Contradicción Resuelta
El informe principal infería que `customer_id` y las columnas snapshot no existían en el esquema final basándose únicamente en dos migraciones iniciales (SRC-24 y SRC-25), lo que constituía una brecha probatoria al ignorar migraciones posteriores.

#### Inventario Estático Exhaustivo del Repositorio Local
Se realizó una inspección estática completa de la totalidad de las migraciones en `C:\xampp\htdocs\AIVA`. Se identificaron exactamente **noventa y un (91) archivos de migración** distribuidos en 12 directorios:
- `database/migrations/`: 32 archivos
- `app/Modules/Orders/Database/Migrations/`: 10 archivos
- `app/Modules/Business/Database/Migrations/`: 13 archivos
- `app/Modules/Identity/Database/Migrations/`: 9 archivos
- `app/Modules/CRM/Database/Migrations/`: 6 archivos
- `app/Modules/Messaging/Database/Migrations/`: 6 archivos
- `app/Modules/Payments/Database/Migrations/`: 4 archivos
- `app/Modules/Tenant/Database/Migrations/`: 3 archivos
- `app/Modules/Automation/Database/Migrations/`: 3 archivos
- `app/Modules/AI/Database/Migrations/`: 2 archivos
- `app/Modules/Inventory/Database/Migrations/`: 2 archivos
- `app/Modules/Core/Database/Migrations/`: 1 archivo

#### Detalle de los Trece (13) Archivos Directamente Relevantes y Exclusión de los 78 Restantes
De los 91 archivos, exactamente **13 archivos** interactúan con `orders`, `customers` o tablas hijas de perfil de CRM (inspeccionados exhaustivamente en la Sección 4). Los **78 archivos restantes** corresponden a infraestructura del framework (sesiones, jobs, cache, users, tokens) y módulos desacoplados (catálogo, pasarelas de pago, stock de inventario, reglas de IA, outbox de mensajería) que no contienen instrucciones DDL que alteren `orders` o `customers`.

#### Dictamen Probatorio de Esquema y Limitaciones
> **DICTAMEN CALIFICADO:** **`NOT FOUND IN THE SOURCES EXAMINED`**  
> Las columnas `orders.customer_id`, `customer_name_snapshot`, `customer_phone_snapshot`, `customer_tag_snapshot` e `identity_resolution_evidence` **no han sido encontradas en las fuentes examinadas del repositorio local**.  
> **Delimitación de Esquema Activo:** Respecto a instancias vivas de base de datos en producción o staging, se dictamina **`NOT_VERIFIED — INVENTORY EXHAUSTIVENESS NOT ESTABLISHED`**, dado que bajo el régimen de solo lectura no se realizaron conexiones a bases de datos ni introspección física SQL (`SHOW COLUMNS`).


---

### 3.6. H-06 — Corrección y Deflación de Estados de Gobernanza GC

Se deflactan y corrigen los estados de los controles de gobernanza que excedían el alcance de la evidencia disponible, eliminando cualquier declaración de verificación dinámica o ratificación no demostrada:

- **GC-02 (Autoridad CRM):** Reclasificado a **`PARTIAL`**. La existencia de migraciones en CRM demuestra que la entidad `Customer` radica en dicho módulo, pero no demuestra la exclusividad de autoridad de servicio frente a otros controladores o módulos sin un inventario de límites de servicio.
- **GC-03 (Valores Centinela):** Reclasificado a **`PARTIAL`**. Normativamente prohibido en este expediente, pero el código fuente existente en Messaging (`CustomerPhoneNormalizer.php:14,30`) aún lo retorna físicamente.
- **GC-04 (Normalización Telefónica):** Reclasificado a **`PARTIAL`**. La inspección de `PhoneNormalizer.php` constata que solo normaliza números peruanos móviles de 9 dígitos que inician con 9. No demuestra compatibilidad completa con telefonía fija nacional, números internacionales ni el estándar universal E.164.
- **GC-08 (Protocolo de Concurrencia):** Reclasificado a **`PARTIAL`** mientras no exista validación dinámica de concurrencia bajo carga.
- **GC-10 (Ausencia de Fuzzy Matching):** Reclasificado a **`NOT_VERIFIED`** a nivel global del proyecto. Se constata que los calculadores analíticos P9 no usan fuzzy matching, pero no se ha verificado la ausencia de tales algoritmos en la totalidad de controladores y servicios de CRM y Messaging.
- **GC-11 (Tipos de Claves Primarias):** Reclasificado a **`PARTIAL`**. Las migraciones base examinadas usan `BIGINT UNSIGNED`, pero no se ha demostrado la uniformidad de tipos en la totalidad de tablas del esquema final.
- **GC-13 (Integridad Multi-Tenant):** Reclasificado a **`PARTIAL`**. La existencia de una clave foránea hacia `tenants` a nivel de motor relacional no demuestra por sí sola el aislamiento en todas las consultas y procesos de la aplicación.
- **GC-14 (Captura de Snapshots):** Reclasificado a **`PENDING_DECISION`**. Es una propuesta de diseño cuyas columnas no existen físicamente en las fuentes examinadas; queda prohibida la alteración de `OrderStateMachineEngine`.
- **GC-15 (Inmutabilidad Histórica):** Reclasificado a **`CONFORME_DOCUMENTAL`**, suprimiendo la expresión "ratificado" y presentándolo como principio de diseño documental propuesto.
- **GC-17 (Triple Representación Telefónica):** Reclasificado a **`PARTIAL`**. La necesidad técnica de mantener tres representaciones de un mismo dato requiere justificación formal de redundancia y aprobación de esquema (AD-05).
- **GC-19 (Pruebas de Métricas Diferidas):** Reclasificado a **`CONFORME_DOCUMENTAL`**. La expectativa de excepción `InvalidArgumentException` está demostrada mediante inspección estática del código del test (`CertificationTest:936-952`), pero no fue ejecutada dinámicamente en esta sesión.
- **GC-21 (Clasificación de Registros):** Reclasificado a **`PARTIAL`**. La ecuación de balanceo técnico está cerrada, pero la clasificación operativa real de registros en `IDENTIFIED` permanece subordinada a una política de identidad no aprobada.
- **GC-22 (Inmutabilidad de Changelog):** Reclasificado a **`PARTIAL`**. El hash SHA-256 verificado de `LOCAL_CHANGELOG.md` (`BC545805...`) demuestra la inmutabilidad exclusiva de ese archivo específico, no la inmutabilidad del repositorio completo.

---

### 3.7. H-07 — Reconciliación de la Identidad Histórica de ADR, BD y AD

Se restituyen los significados originales verificados en los documentos fuente para todos los identificadores históricos que sufrieron desplazamientos o sustituciones no autorizadas, y se cataloga a los temas nuevos bajo un estado formal de propuesta:

1. **Restitución de Identificadores Históricos:**
   - **ADR-01:** Restituido a su significado original: *Autoridad de Identidad (Core Identity Domain vs CRM Domain)* (`Spec-01: Secc. 5.1`).
   - **ADR-03:** Restituido a su significado original: *Normalización Telefónica Canónica Unificada en Core* (`Spec-01: Secc. 5.3`).
   - **ADR-04:** Restituido a su significado original: *Asociación Histórica e Inmutabilidad de Pedidos* (`Spec-01: Secc. 5.4`).
   - **ADR-05:** Restituido a su significado original: *Identidad Temporal y Reasignación de Líneas (SCD Tipo 2)* (`Spec-01: Secc. 5.5`).
   - **BD-01:** Restituido como *Política de Interacción ante Teléfonos Compartidos en Chatbot* (`Remediation-01: Secc. 17.1`).
   - **BD-02:** Restituido como *Política de Rectificación Registral y Legal de Clientes* (`Remediation-01: Secc. 17.2`).
   - **BD-03:** Restituido como *Umbral de Aceptación de Pedidos GUEST en Embudo Comercial* (`Remediation-01: Secc. 17.3`).
   - **BD-04:** Restaurado formalmente en el registro como *Workflow Operativo de la Bandeja de Revisión (`PENDING_REVIEW`)* (`Remediation-01: Secc. 17.4`).
   - **AD-01:** Restituido como *Ratificación de Alternativa A (Core congelado) vs Alternativa B* (`Remediation-01: Secc. 18.1`).
   - **AD-02:** Restituido como *Estrategia Zero-Downtime DDL para Incorporación de Claves Foráneas* (`Remediation-01: Secc. 18.2`).
   - **AD-03:** Restituido como *Modo de Ejecución Síncrono/Asíncrono de Normalización Telefónica* (`Remediation-01: Secc. 18.3`).
   - **AD-04:** Restaurado formalmente en el registro como *Hoja de Ruta para Adopción Universal de `BINARY(16)` UUIDs* (`Remediation-01: Secc. 18.4`).

2. **Asignación Formal a Identificadores Nuevos Propuestos:**  
   A los temas nuevos introducidos en versiones previas se les asigna formal y exclusivamente el estado:  
   **`PROPOSED_NEW_ID_PENDING_REGISTRY_APPROVAL`**  
   - **`ADR-08`:** *Protocolo de Concurrencia y Named Locks en ContactPoints.*
   - **`BD-05`:** *Política de Reasignación de Números Reciclados y Purga/Aislamiento de Historial.*
   - **`BD-06`:** *Umbral de Aceptación de Discrepancias en Segmentación Histórica As-Is vs As-Was.*
   - **`AD-05`:** *Estrategia de Migración de Esquema en orders para customer_id y Snapshots.*
   - **`AD-06`:** *Sustitución de MySQL Named Locks por Distributed Redis Locks.*
   - **`AD-07`:** *Refactorización de Calculadores Intelligence P9 para Vistas Materializadas As-Was.*

---

### 3.8. H-08 — Clasificación Rigurosa de Invariantes Técnicas, Comerciales y Legales

Se realiza una depuración rigurosa de las invariantes declaradas para clasificarlas en sus auténticas categorías de dominio, suprimiendo cualquier afirmación normativa, fiscal o legal no respaldada por evidencia verificable:

1. **`TECHNICAL_INVARIANT`:** Regla derivada de las propiedades matemáticas, relacionales o del software:
   - *INV-CP-01:* Unicidad física `(tenant_id, canonical_value)` en `ContactPoint`.
   - *INV-CP-03:* Restricción a nivel motor de un primario activo por canal (`channel`).
   - *INV-ORD-05:* Nulabilidad de clave foránea opcional en SQL estándar.
   - *INV-INT-02:* Aislamiento y comportamiento Fail-Closed de métricas diferidas.
   - *INV-MIG-01 / INV-MIG-02:* Unidad atómica de conteo y balanceo técnico de partición.
2. **`DOMAIN_INVARIANT`:** Regla fundamental del modelo de negocio de AIVA SaaS:
   - *INV-ID-01:* Aislamiento conceptual de tenant (alcance parcial de esquema).
   - *INV-ID-02:* Separación de responsabilidades: Core (utilidades) vs CRM (clientes).
   - *INV-ID-03:* Desacoplamiento conceptual entre contacto e identidad civil.
   - *INV-ID-04 / INV-ORD-02:* Inmutabilidad de datos históricos de compra confirmados.
   - *INV-ID-05:* Tratamiento de ambigüedad (contactos compartidos, reciclaje, nombres).
   - *INV-ID-06:* No presunción de titularidad por compras históricas pasadas.
   - *INV-ORD-06:* Topología DAG estricta en fusiones MERGE con fallo cerrado ante ciclos.
3. **`BUSINESS_POLICY`:** Directriz comercial u operativa sujeta a decisión de producto:
   - *INV-INT-04:* No recalcular períodos analíticos o fiscales pasados por cambios de etiqueta de cliente en CRM. **Se reclasifica formalmente como Política de Negocio Propuesta (BD-06)**; no constituye un requisito legal demostrado ni una consecuencia directa del contrato congelado de P9.
   - *INV-ORD-03:* Mantenimiento de entrada cruda, índice canónico y snapshot comercial. Se describe como **Política Técnica y de Auditoría Propuesta**; se purga formalmente cualquier referencia que lo califique de "registro legal inmutable".
4. **`LEGAL_REQUIREMENT`:** Exigencia emanada de un marco normativo externo (protección de datos, tributación).  
   *Dictamen:* **Ninguna invariante en este expediente califica formalmente como `LEGAL_REQUIREMENT`**, al no haberse aportado dictámenes jurídicos ni textos normativos específicos durante la auditoría.
5. **`PROPOSAL_PENDING_APPROVAL`:** Especificación documental pendiente de ratificación:
   - *INV-ORD-01:* Captura de snapshots al confirmar (pendiente de aprobación técnica sin alterar `OrderStateMachineEngine`).
   - *INV-ORD-04:* Integridad referencial mediante FK compuesta (pendiente de migración AD-05).
   - *INV-MIG-03:* Clasificación operativa en `IDENTIFIED` (pendiente de aprobación de política de identidad H-01).

---

## 4. EVIDENCIA Y REFERENCIAS EXACTAS DEL INVENTARIO DE MIGRACIONES

Se documenta la inspección estática exhaustiva de los trece (13) archivos de migración directamente relevantes que interactúan con `orders` y `customers`. Los hashes SHA-256 han sido **recalculados directamente por el agente auditor durante esta revisión con salida verificable en consola**:

| ID | Archivo de Migración | Ruta Local Completa | SHA-256 Recalculado por el Agente | Alcance / Tabla | Tipo de Operación | Líneas Clave | Conclusión Sustentada |
| :-: | :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| **M-01** | `2026_08_06_000023_create_orders_table.php` | `app/Modules/Orders/Database/Migrations/` | `0AA0074D7A29AE489E8580B0F8BED5DFA766A8488BE440ABD0C091C4460BCA17` | `orders` | `CREATE` | 11–33 | Clave primaria es `BIGINT UNSIGNED`. `customer_id` y snapshots **NO EXISTEN**. |
| **M-02** | `2026_08_19_000079_enhance_orders_table_m8.php` | `app/Modules/Orders/Database/Migrations/` | `B93920F0D9F99D70E1B0BC18B03276547D1BB98E83229D26FF0B7B77E828A278` | `orders` | `ADD` | 11–20 | Agrega `fulfillment_status`, `channel`, `delivery_zone`. No agrega `customer_id`. |
| **M-03** | `2026_08_25_000300_add_operation_number_to_orders_table.php` | `app/Modules/Orders/Database/Migrations/` | `17F776D0ACF59245B1D0EA97619C362D522FDB3BB6E43548DC4CFE7C487DADF2` | `orders` | `ADD` | 11–15 | Agrega `operation_number`. No agrega `customer_id` ni snapshots. |
| **M-04** | `2026_08_27_000095_add_canonical_phone_to_orders_and_customers_table.php` | `database/migrations/` | `C5EF895AEA28D147C1B35930EFEF34E215291BA896032F02B1A918617F4D82AE` | `orders`, `customers` | `ADD / INDEX` | 11–20 | Agrega `customer_phone_canonical` indexado. No agrega `customer_id`. |
| **M-05** | `2026_08_27_000300_add_cancellation_and_refund_fields_to_orders_table.php` | `database/migrations/` | `1A9FE2D6240ABC23D0037222C5A0353C086B31CC322FF021EBCDA2DBD15C741B` | `orders` | `ADD` | 14–30 | Agrega campos de cancelación. No agrega `customer_id` ni snapshots. |
| **M-06** | `2026_08_28_000096_backfill_and_composite_index_canonical_phones.php` | `database/migrations/` | `BF0AEF9E09B8FD4A0BCDE8BD3500B300905421FA06BCD8FFA0E53F52BC0D4706` | `orders`, `customers` | `INDEX / BACKFILL` | 11–40 | Agrega índice compuesto `(tenant_id, customer_phone_canonical)`. No agrega `customer_id`. |
| **M-07** | `2026_08_28_000097_add_payment_revision_to_orders_table.php` | `database/migrations/` | `94B1BB96FBFD107DB46C2C09F13A8F0652FF4DD33B3B635DC0A764362A067F4C` | `orders` | `ADD` | 14–25 | Agrega campos de revisión de pagos. No agrega `customer_id`. |
| **M-08** | `2026_08_06_000031_create_customers_and_identities_tables.php` | `app/Modules/CRM/Database/Migrations/` | `AC324FBCE072AA3E5814E2002C1A39141462DC2D760BE20DED39AA26DE80A96B` | `customers`, `customer_identities` | `CREATE` | 11–35 | Clave primaria es `BIGINT UNSIGNED`. No define claves foráneas hacia `orders`. |
| **M-09** | `2026_08_06_000032_create_customer_profiles_table.php` | `app/Modules/CRM/Database/Migrations/` | `2F550C4AD9DC29CD0915B705656D210F063E63F3912A6E08E432419BEEE00C04` | `customer_profiles` | `CREATE` | 11–32 | Relación perfil-cliente en CRM. |
| **M-10** | `2026_08_06_000033_create_customer_timeline_table.php` | `app/Modules/CRM/Database/Migrations/` | `D4074AB49937CDE9A2882D0DB95CB3396A396A639226BA6DE81CA0250CF525A6` | `customer_timeline` | `CREATE` | 11–21 | Trazabilidad de eventos de cliente en CRM. |
| **M-11** | `2026_08_06_000034_create_customer_addresses_geoloc_table.php` | `app/Modules/CRM/Database/Migrations/` | `9367409E9042FA09C4EFB11432062765C6FF13B498A6BC39F8ABB668437CF99E` | `customer_addresses` | `CREATE` | 11–26 | Direcciones geolocalizadas de clientes en CRM. |
| **M-12** | `2026_08_06_000035_create_customer_tags_and_marketing_tables.php` | `app/Modules/CRM/Database/Migrations/` | `BFA428D7369AD4151C639E40D7EDEE5661D35BC3E6D16CE3B276805EC1B1CE35` | `customer_tags`, `customer_tag_map` | `CREATE` | 11–42 | Gestión de etiquetas y preferencias en CRM. |
| **M-13** | `2026_08_19_000090_create_customers_table_m10.php` | `app/Modules/CRM/Database/Migrations/` | `A6BBF34C0EE6569D2ED79F38A1CA1F7D829D046A728CEDDDB036367F3AC1F9A0` | `customers` | `CREATE (Condicional)` | 11–30 | Define índice único `(tenant_id, phone)`. No interactúa con `orders`. |

---

## 5. MATRIZ GC CORREGIDA

Se presenta la matriz completa de los 22 controles de gobernanza evaluados de forma no-inflacionaria, con estados proporcionales a la evidencia disponible:

| Control | Nombre del Control de Gobernanza | Estado Corregido | Tipo de Evidencia | Justificación Técnica Proporcional a la Evidencia |
| :--- | :--- | :--- | :--- | :--- |
| **GC-01** | Normalización telefónica única y compartida | `PARTIAL` | Estática de Código | Coexisten `PhoneNormalizer` en Core (SRC-21) y `CustomerPhoneNormalizer` en Messaging (SRC-22). Unificación sujeta a ADR-03. |
| **GC-02** | Autoridad de dominio sobre datos de cliente | `PARTIAL` | Estática de Esquema | La entidad `Customer` radica en CRM (M-08, M-13), pero la exclusividad de autoridad frente a otros servicios requiere formalización. |
| **GC-03** | Eliminación de valores centinela espurios | `PARTIAL` | Documental / Código | Prohibido normativamente en documentos, pero el código fuente existente en Messaging (SRC-22) aún lo retorna físicamente. |
| **GC-04** | Formato canónico estándar E.164 / Nacional | `PARTIAL` | Estática de Código | `PhoneNormalizer.php` solo normaliza números móviles peruanos de 9 dígitos que inician con 9. No cubre telefonía fija ni E.164 global. |
| **GC-05** | Modelo de identidad desacoplado del canal | `CONFORME_DOCUMENTAL` | Documental | Especificación conceptual cerrada en F-02 y F-03. Las tablas físicas no existen en las fuentes examinadas. |
| **GC-06** | Soporte de relaciones N:M entre cliente y canal | `CONFORME_DOCUMENTAL` | Documental | Modelo de asociaciones $N:M$ formalizado documentalmente. Pendiente de implementación física en base de datos. |
| **GC-07** | Garantía de canal primario único por cliente | `CONFORME_DOCUMENTAL` | Documental | Formulado mediante columna generada `active_primary_channel`. Garantiza un primario por canal (`channel`), no un primario global. |
| **GC-08** | Control de concurrencia mediante bloqueos | `PARTIAL` | Documental / Pendiente | Protocolo de Named Locks acotados y orden jerárquico especificado en H-03. Validación dinámica bajo carga `NOT VERIFIED`. |
| **GC-09** | Protección contra reciclaje de líneas telefónicas | `CONFORME_DOCUMENTAL` | Documental | Formalizado en H-01 y H-02: protocolo FAIL-CLOSED, caducidad controlada y no presunción de titularidad. |
| **GC-10** | Prohibición de algoritmos de matching difuso | `NOT_VERIFIED` | Documental / Pendiente | Calculadores P9 (SRC-10) no usan fuzzy matching, pero no se ha demostrado la ausencia en todo el proyecto. |
| **GC-11** | Tipado uniforme de identidades primarias | `PARTIAL` | Estática de Esquema | Migraciones base examinadas (M-01, M-08) usan `BIGINT UNSIGNED`, pero no se ha demostrado uniformidad en todo el esquema final. |
| **GC-12** | Integridad multi-tenant por claves compuestas | `PENDING_DECISION` | Documental / Pendiente | Diseñado en F-04, pero `orders.customer_id` y el índice compuesto en `customers` no existen en las fuentes examinadas (H-05, AD-05). |
| **GC-13** | Aislamiento multi-tenant ante valores NULL | `PARTIAL` | Estática de Esquema | FK a `tenants` garantiza integridad referencial de base de datos ante nulos, pero no demuestra aislamiento en consultas de aplicación. |
| **GC-14** | Captura de snapshots al confirmar órdenes | `PENDING_DECISION` | Documental / Pendiente | Propuesta de diseño. Columnas inexistentes en fuentes examinadas (H-05); prohibida la alteración de `OrderStateMachineEngine`. |
| **GC-15** | Inmutabilidad de datos históricos de compra | `CONFORME_DOCUMENTAL` | Documental | Principio y especificación de diseño documental propuesto. No constituye ratificación formal institucional. |
| **GC-16** | Fusión de clientes como Grafo Acíclico Dirigido | `CONFORME_DOCUMENTAL` | Documental | Especificación formal de tabla de linaje con validación DAG y fallo cerrado ante ciclos. |
| **GC-17** | Triple redundancia telefónica justificada | `PARTIAL` | Documental / Pendiente | Coexistencia justificada conceptualmente por función y temporalidad, pero sujeta a justificación de redundancia y AD-05. |
| **GC-18** | Congelamiento de contratos Intelligence P9 | `CONFORME_CON_EVIDENCIA` | Estática de Código | Verificado en `MetricRegistry.php` (SRC-09): 8 métricas registradas, estructura de interfaces intacta. |
| **GC-19** | Manejo fail-closed de métricas diferidas | `CONFORME_DOCUMENTAL` | Estática de Código | Código del test (`CertificationTest:936-952`) inspeccionado estáticamente comprobando que arrojan excepción. No ejecutado dinámicamente. |
| **GC-20** | Segmentación histórica basada en As-Was | `CONFORME_DOCUMENTAL` | Documental | Se documenta formalmente la discrepancia entre el cálculo actual As-Is y el requisito futuro As-Was sustentado en snapshots. |
| **GC-21** | Partición matemática disjunta en migración | `PARTIAL` | Documental / Pendiente | Ecuación matemática cerrada, pero la clasificación operativa real en `IDENTIFIED` permanece subordinada a política no aprobada (H-01). |
| **GC-22** | Auditoría y trazabilidad de cambios inmutable | `PARTIAL` | Criptográfica | Hash SHA-256 de `LOCAL_CHANGELOG.md` (`BC545805...`) demuestra inmutabilidad exclusiva de ese archivo, no del repositorio completo. |


---

## 6. CORRESPONDENCIA HISTÓRICA DE ADR, BD Y AD

Se presenta la tabla completa de correspondencia que reconcilia la evolución documental y elimina cualquier ambigüedad referencial. Los temas nuevos introducidos reciben formalmente el estado de propuesta pendiente:

| ID | Significado Original | Documento de Origen | Significado Actual en Report-01 | Estado Formal | Acción Documental Reconciliada |
| :--- | :--- | :--- | :--- | :--- | :--- |
| **ADR-01** | **Autoridad de Identidad:** Core Identity Domain vs CRM Domain. | `Spec-01: Secc. 5.1` | Unificación de Normalizadores (Core vs Messaging). | `REVIEW_PENDING` | **Restaurado a significado original:** Core vs CRM. |
| **ADR-02** | **Teléfonos Compartidos:** Rechazo de UNIQUE ciego y modelo $N:M$. | `Spec-01: Secc. 5.2` | Desacoplamiento de Identidad y ContactPoint $N:M$. | `SPECIFIED` | **Conservado con alcance original refinado:** Modelo $N:M$. |
| **ADR-03** | **Normalización Telefónica Canónica Unificada en Core.** | `Spec-01: Secc. 5.3` | Delimitación de Autoridad Core v21.0 vs CRM. | `DECISION_PENDING`| **Restaurado a significado original:** Normalizador en Core. |
| **ADR-04** | **Asociación Histórica e Inmutabilidad de Pedidos.** | `Spec-01: Secc. 5.4` | Protocolo de Concurrencia y Named Locks. | `SPECIFIED` | **Restaurado a significado original:** Inmutabilidad de órdenes. |
| **ADR-05** | **Identidad Temporal y Reasignación de Líneas (SCD Tipo 2).** | `Spec-01: Secc. 5.5` | Inmutabilidad de Snapshots al Confirmar. | `SPECIFIED` | **Restaurado a significado original:** Identidad temporal SCD-2. |
| **ADR-06** | **Aislamiento Multi-Tenant Estricto / Claves Compuestas.** | `Spec-01: Secc. 5.6` | Claves Foráneas Compuestas en `orders`. | `VALIDATION_PENDING`| **Conservado con significado original:** Claves compuestas. |
| **ADR-07** | **Evolución Analítica en Intelligence P9.** | `Spec-01: Secc. 5.7` | Preservación del Contrato Congelado de P9. | `SPECIFIED` | **Conservado con significado original:** Congelamiento P9. |
| **ADR-08** | *No existía en documentos originales.* | Addendum 01 | Protocolo de Concurrencia y Named Locks. | `PROPOSED_NEW_ID_PENDING_REGISTRY_APPROVAL` | Registrado como propuesta nueva; pendiente de registro formal. |
| **BD-01** | **Interacción ante Teléfonos Compartidos en Chatbot (UX).** | `Remediation-01: 17.1` | Modelo corporativo B2B vs B2C. | `OPEN / PENDING` | **Conservado con alcance original:** Freno vs GUEST checkout. |
| **BD-02** | **Rectificación Registral y Legal de Clientes (Habeas Data).** | `Remediation-01: 17.2` | Reasignación de Números Reciclados. | `OPEN / PENDING` | **Restaurado a significado original:** Rectificación registral. |
| **BD-03** | **Umbral de Aceptación de Pedidos GUEST en Embudo Comercial.**| `Remediation-01: 17.3` | Discrepancias As-Is vs As-Was. | `OPEN / PENDING` | **Restaurado a significado original:** Umbral de compras GUEST. |
| **BD-04** | **Workflow Operativo de la Bandeja `PENDING_REVIEW` (SLAs).** | `Remediation-01: 17.4` | *Omitido en Report-01.* | `OPEN / PENDING` | **Restaurado formalmente en el registro:** SLAs de revisión. |
| **BD-05** | *No existía en documentos originales.* | Addendum 01 | Reasignación de Números Reciclados. | `PROPOSED_NEW_ID_PENDING_REGISTRY_APPROVAL` | Registrado como propuesta nueva; pendiente de aprobación. |
| **BD-06** | *No existía en documentos originales.* | Addendum 01 | Discrepancias Analíticas As-Is vs As-Was. | `PROPOSED_NEW_ID_PENDING_REGISTRY_APPROVAL` | Registrado como propuesta nueva; pendiente de aprobación. |
| **AD-01** | **Ratificación de Alternativa A vs Alternativa B de Dominio.** | `Remediation-01: 18.1` | Estrategia de Migración DDL en `orders`. | `OPEN / PENDING` | **Restaurado a significado original:** Alternativa A vs B. |
| **AD-02** | **Estrategia Zero-Downtime DDL para Clave Foránea en `orders`.**| `Remediation-01: 18.2` | Redis Locks vs MySQL Named Locks. | `OPEN / PENDING` | **Restaurado a significado original:** Zero-Downtime DDL. |
| **AD-03** | **Modo de Ejecución de Normalización (Síncrono vs Asíncrono).**| `Remediation-01: 18.3` | Vistas Materializadas en Intelligence P9. | `OPEN / PENDING` | **Restaurado a significado original:** Modo síncrono/asíncrono. |
| **AD-04** | **Hoja de Ruta para Adopción Universal de `BINARY(16)` UUIDs.** | `Remediation-01: 18.4` | *Omitido en Report-01.* | `OPEN / PENDING` | **Restaurado formalmente en el registro:** Hoja de ruta UUID. |
| **AD-05** | *No existía en documentos originales.* | Addendum 01 | Estrategia de Migración DDL en `orders`. | `PROPOSED_NEW_ID_PENDING_REGISTRY_APPROVAL` | Registrado como propuesta nueva; pendiente de RFC. |
| **AD-06** | *No existía en documentos originales.* | Addendum 01 | Redis Locks vs MySQL Named Locks. | `PROPOSED_NEW_ID_PENDING_REGISTRY_APPROVAL` | Registrado como propuesta nueva; pendiente de RFC. |
| **AD-07** | *No existía en documentos originales.* | Addendum 01 | Vistas Materializadas en Intelligence P9. | `PROPOSED_NEW_ID_PENDING_REGISTRY_APPROVAL` | Registrado como propuesta nueva; pendiente de RFC. |

---

## 7. MATRIZ DE INVARIANTES CLASIFICADAS

Se formaliza la clasificación de cada invariante en una de las cinco (5) categorías normativas, especificando su fundamento, alcance y estado de aprobación:

| Invariante | Enunciado Técnico Corregido | Fundamento Técnico | Dominio Propietario | Alcance | Categoría Formal | Estado de Aprobación |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| **INV-ID-01** | Entidades deben pertenecer a un único tenant. | Aislamiento multi-tenant SaaS. | Core / Tenant | Esquema (parcial en app) | `DOMAIN_INVARIANT` | Conforme Esquema / Parcial App |
| **INV-ID-02** | Core provee utilidades; CRM administra clientes. | Separación de responsabilidades. | Core / CRM | Arquitectura | `DOMAIN_INVARIANT` | Documentalmente Especificado |
| **INV-ID-03** | ContactPoint no equivale a identidad civil. | Desacoplamiento canal-persona. | Identity / CRM | Conceptual | `DOMAIN_INVARIANT` | Documentalmente Especificado |
| **INV-ID-04** | Atribución y snapshots confirmados son inmutables. | Trazabilidad histórica y fiscal. | Orders | Transaccional | `DOMAIN_INVARIANT` | Propuesta de Diseño |
| **INV-ID-05** | Ambigüedad opera en FAIL-CLOSED ante discrepancias. | Prevención de fraude e identidad cruzada.| Identity / CRM | Operativo | `DOMAIN_INVARIANT` | Documentalmente Especificado |
| **INV-ID-06** | Compras históricas no presumen titularidad futura. | Manejo de reciclaje de líneas. | CRM / Messaging | Dominio | `DOMAIN_INVARIANT` | Documentalmente Especificado |
| **INV-ID-07** | Prohibición de matching difuso en identidad patrimonial. | Certeza legal y relacional. | Core / CRM | Contractual | `DOMAIN_INVARIANT` | Documentalmente Especificado |
| **INV-ID-08** | Prohibición de centinelas espurios (`'000000000'`). | Integridad de datos de canal. | Core / Messaging | Técnico | `TECHNICAL_INVARIANT` | Documentalmente Especificado |
| **INV-CP-01** | Unicidad `UNIQUE(tenant_id, canonical_value)` en canal. | Unicidad física de canal. | Identity | Base de datos | `TECHNICAL_INVARIANT` | Propuesta de Diseño |
| **INV-CP-02** | Relación $N:M$ vía tabla de asociaciones temporales. | Soporte de líneas compartidas. | CRM / Identity | Modelo | `DOMAIN_INVARIANT` | Propuesta de Diseño |
| **INV-CP-03** | Máximo un primario activo por canal (`channel`). | Restricción de canal en motor. | CRM | Esquema motor | `TECHNICAL_INVARIANT` | Propuesta de Diseño |
| **INV-CP-04** | Protocolo de Named Locks acotados y orden jerárquico. | Prevención de carreras y deadlocks. | Core / Infra | Concurrencia | `TECHNICAL_INVARIANT` | Validación Pendiente (PARTIAL) |
| **INV-CP-05** | Adquisición jerárquica ordenada de recursos. | Prevención de deadlocks en InnoDB. | Infra / DB | Concurrencia | `TECHNICAL_INVARIANT` | Validación Pendiente (PARTIAL) |
| **INV-CP-06** | Validez temporal `[valid_from, valid_to]` sin borrado. | Auditoría y no destrucción de datos. | CRM | Auditoría | `DOMAIN_INVARIANT` | Propuesta de Diseño |
| **INV-ORD-01** | Captura de snapshots comerciales al confirmar. | Congelamiento de datos al confirmar. | Orders | Proceso | `PROPOSAL_PENDING_APPROVAL`| Pendiente Decisión Técnica |
| **INV-ORD-02** | Snapshots confirmados inmunes a eventos CRM o MERGE. | Inmutabilidad de órdenes cerradas. | Orders | Histórico | `DOMAIN_INVARIANT` | Documentalmente Especificado |
| **INV-ORD-03** | Triple representación telefónica (cruda, canónica, snap).| Trazabilidad, indexación y auditoría. | Orders | Auditoría / Diseño | `BUSINESS_POLICY` | Propuesta de Diseño (PARTIAL) |
| **INV-ORD-04** | Clave foránea compuesta `(tenant_id, customer_id)`. | Integridad referencial multi-tenant. | Orders / DB | Esquema motor | `PROPOSAL_PENDING_APPROVAL`| Pendiente Migración AD-05 |
| **INV-ORD-05** | Pedidos GUEST (`customer_id NULL`) aislados por tenant. | SQL estándar: FK simple independiente.| Orders / DB | Modelo relacional | `TECHNICAL_INVARIANT` | Conforme Teórico Relacional |
| **INV-ORD-06** | Topología DAG en fusiones MERGE con fallo cerrado. | Grafos acíclicos de linaje. | CRM | Modelo de datos | `TECHNICAL_INVARIANT` | Documentalmente Especificado |
| **INV-INT-01** | Congelamiento absoluto de Intelligence P1–P9. | Estabilidad de métricas analíticas. | Intelligence | Contractual | `TECHNICAL_INVARIANT` | Conforme con Evidencia |
| **INV-INT-02** | Aislamiento Fail-Closed de métricas diferidas. | Contrato de certificación congelado. | Intelligence | Contractual | `TECHNICAL_INVARIANT` | Conforme Documental (Test AST) |
| **INV-INT-03** | Requisito de segmentación histórica basada en As-Was. | Exactitud retrospectiva de ventas. | Intelligence | Analítico | `DOMAIN_INVARIANT` | Documentalmente Especificado |
| **INV-INT-04** | No recalcular períodos cerrados por cambios de etiqueta. | Consistencia de reporting analítico. | Business / Finanzas | Reporting comercial | `BUSINESS_POLICY` | Pendiente Aprobación (BD-06) |
| **INV-INT-05** | Trazabilidad de procedencia mediante `MetricProvenanceDTO`.| Trazabilidad de métricas. | Intelligence | Contractual | `TECHNICAL_INVARIANT` | Conforme con Evidencia |
| **INV-MIG-01** | Unidad atómica de conteo: 1 fila física de `orders`. | Medición biyectiva de partición. | Metodología | Cómputo | `TECHNICAL_INVARIANT` | Documentalmente Especificado |
| **INV-MIG-02** | Balanceo: $records\_in\_scope = processed + not\_processed$.| Ecuación de conservación matemática. | Metodología | Cómputo | `TECHNICAL_INVARIANT` | Documentalmente Especificado |
| **INV-MIG-03** | Partición en 5 estados disjuntos (H-01 corregido). | Clasificación formal de identidad. | Metodología | Clasificación | `PROPOSAL_PENDING_APPROVAL`| Subordinada a Política H-01 |
| **INV-MIG-04** | Separación ortogonal de la cola de revisión humana. | Desacoplamiento de ciclo de vida. | Metodología | Operativo | `DOMAIN_INVARIANT` | Documentalmente Especificado |

---

## 8. MANIFIESTO DE FUENTES Y TRAZABILIDAD CRIPTOGRÁFICA

Se relacionan las veinticinco (25) fuentes de evidencia utilizadas en el expediente. Todos los hashes SHA-256 han sido **recalculados directamente por el agente auditor durante esta revisión con salida verificable en consola**:

| ID Fuente | Documento / Archivo Fuente | Versión / Fecha | Ruta Local Completa | Líneas Utilizadas | Hallazgo Relacionado | Conclusión Sustentada | SHA-256 Recalculado por el Agente |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| **SRC-01** | `FINAL-CONSISTENCY-REMEDIATION-REPORT-01.md` | 2026-11-17 | `docs/audit/` | Secc. 5–14 | Antecedentes | Propuesta base de remediación y contradicciones previas. | `50788FA446DC86E437A0D4F26355D5B303A7691327BFD91587003ED71930CA59` |
| **SRC-02** | `FINAL-REMEDIATION-ADDENDUM-01.md` | 2026-11-17 | `docs/audit/` | Secc. 4–12 | Antecedentes | Addendum técnico preliminar de divergencias. | `11735BC360342E7A1EE3C3032826FD953824EEAFC17444B6C558B59DA023CD9D` |
| **SRC-03** | `ARCHITECTURE-REFINEMENT-REPORT-01.md` | 2026-11-17 | `docs/audit/` | Secc. 5–12 | Antecedentes | Primer informe de refinamiento de hallazgos H-01 a H-08. | `43DCAA7E6CB38ED346F182AA260C90108FA8946A1FDE828705CF7976BD041BB3` |
| **SRC-04** | `DOMAIN-ARCHITECTURE-AND-DECISION-SPEC-01.md`| 2026-11-17 | `docs/audit/` | Secc. 4–8 | H-07 | Títulos y alcances originales de ADR-01 a ADR-07. | `EC1F2C2CB48DAD4736B8B0679894EBE303D3C66B7F118308E74DDA6E1F4A2431` |
| **SRC-05** | `CONTRADICTIONS-AND-EVIDENCE-REPORT-01.md` | 2026-11-16 | `docs/audit/` | Secc. 4–9 | H-05 | Verificación inicial de ausencia de `orders.customer_id`. | `40C2BA3FC5D4D4E6F072720BB38DFD1D2D26D11F16C18D117CA9C69DB285050E` |
| **SRC-06** | `CROSS-DOMAIN-INTEGRITY-AUDIT-REPORT-01.md` | 2026-11-16 | `docs/audit/` | Secc. P9 | H-08 | Congelamiento de contratos analíticos de Intelligence P9. | `85411ED555C4CC6187E85FAFBEC8FC89C307F265F9D1104D4428BFF5614F4196` |
| **SRC-07** | `CROSS-DOMAIN-FINDINGS-REPORT-01.md` | 2026-11-16 | `docs/audit/` | FIND-CD-01..05 | H-01, H-08 | Demostración de sesgos analíticos en JOINs de teléfonos. | `83C1F2712251196BD0A67C835A4C1EB594F67D2C097835BDCEDDBBA46696F5A7` |
| **SRC-08** | `LOCAL_CHANGELOG.md` | 2026-11-13 | `docs/audit/` | Completo | GC-22 | Certificación de inmutabilidad estricta del registro de auditoría. | `BC54580528DAC8D6C45498D3F51D91554402BFB7C32A8146E635330AD3883819` |
| **SRC-09** | `MetricRegistry.php` | Actual | `app/Modules/Intelligence/Domain/Registry/` | 763–860 | GC-18 | Registro formal de 8 métricas cross-domain certificadas. | `E06BEF22509482A97EBA1E0FB4AAB81A441F1D0A118446D7D37F0D87AF45AAC0` |
| **SRC-10** | `CrossSalesByCustomerSegmentCalculator.php` | Actual | `app/Modules/Intelligence/Domain/Calculators/` | 20–32 | H-01, GC-10 | JOIN crudo `c.phone = o.customer_phone` sin fuzzy matching. | `E2C644C6267130536527B10049D9434363E042759E9F1965F13286EBCFB641E1` |
| **SRC-11** | `CrossOrdersByCustomerSegmentCalculator.php` | Actual | `app/Modules/Intelligence/Domain/Calculators/` | 16–28 | H-01, GC-10 | JOIN crudo `c.phone = o.customer_phone` sin fuzzy matching. | `3337D193513103D63B37004F14588A270A2E4F2207CD84A9204BB45DBACC889C` |
| **SRC-12** | `CrossCancellationRateByCustomerSegmentCalc.php`| Actual | `app/Modules/Intelligence/Domain/Calculators/` | 17–29 | H-01, GC-10 | JOIN crudo `c.phone = o.customer_phone` sin fuzzy matching. | `436A8ADF41D6B7D51F8ADDDCF786C113E1BFCB05D34656A661E8429EE59BFF8B` |
| **SRC-13** | `CrossRevenueByOrderStatusCalculator.php` | Actual | `app/Modules/Intelligence/Domain/Calculators/` | 15–30 | GC-18 | Métrica 3 de P9; no cruza datos de cliente. | `82592F40E9DB9F35AF1AF76909D73FA44CFCC627F0897D477341F3E35983A5B7` |
| **SRC-14** | `CrossOrderValueVsCollectedCalculator.php` | Actual | `app/Modules/Intelligence/Domain/Calculators/` | 18–40 | GC-18 | Métrica 4 de P9; cruce órdenes y cobros sin cliente. | `1BA8A07B3B5422E7B364CF4EDA8B4F489F52A968D76B7139E6F4CDF0822BD44B` |
| **SRC-15** | `CrossPaymentStatusByFulfillmentStatusCalc.php` | Actual | `app/Modules/Intelligence/Domain/Calculators/` | 15–28 | GC-18 | Métrica 5 de P9; matriz de estados operativos y pago. | `4D688F94E81B25442E8F80BF6FE1A221256791CE5323451ED35FA5A14C585E92` |
| **SRC-16** | `CrossProductSalesWithCurrentStockCalc.php` | Actual | `app/Modules/Intelligence/Domain/Calculators/` | 18–38 | GC-18 | Métrica 7 de P9; cruce productos y stock sin cliente. | `F8238985891CE8C07510537369E4BF192C226A216AF116C5AFC8578E202FFE93` |
| **SRC-17** | `CrossLowStockSalesExposureCalculator.php` | Actual | `app/Modules/Intelligence/Domain/Calculators/` | 15–25 | GC-18 | Métrica 8 de P9; exposición de ventas a stock crítico. | `B870091D5A6C568A83D13B05D4A6F8234AEE4A2526975251EE826C6F2785C0DC` |
| **SRC-18** | `CustomersRepeatCalculator.php` | Actual | `app/Modules/Intelligence/Domain/Calculators/` | 30 | H-01 | Uso de `COALESCE(customer_phone_canonical, ...)` en CRM. | `044E168CBC0938654D039755165213A2F8F923C8F9EF408B88C0E28BB05BF12C` |
| **SRC-19** | `CustomersRfmCalculator.php` | Actual | `app/Modules/Intelligence/Domain/Calculators/` | 41 | H-01 | Uso de `applyCanonicalQuery()` en CRM. | `7C574658D5E1DE34250414E699E3D51EA710411B86F6988F3C7F7D1B01656917` |
| **SRC-20** | `IntelligenceCrossDomainCertificationTest.php`| Actual | `tests/Feature/` | 936–952 | GC-19 | Comprobación estática de excepción en métricas diferidas. | `8C0BE29C6CB0CE4C682C5E3D7A3EB402F0480AB23C81B8ED66AB24C452F1486B` |
| **SRC-21** | `PhoneNormalizer.php` | Actual | `app/Modules/Core/Identity/` | 8–86 | GC-01, GC-04 | Lógica oficial de normalización móvil peruana en Core. | `F2FCA8C51C8F6E0E285EA044D4AC555DB20AEE54602380634F51408483F301A3` |
| **SRC-22** | `CustomerPhoneNormalizer.php` | Actual | `app/Modules/Messaging/Services/` | 14, 30 | GC-01, GC-03 | Implementación alternativa con retorno de `'000000000'`. | `25640D6C47A72DDDE2446ADC2E20D8A4EED6FBF743CCFD2868B63E573B4B6AFB` |
| **SRC-23** | `OrderStateMachineEngine.php` | Actual | `app/Modules/Orders/Services/` | 11–55 | GC-14, H-04 | Transición `NEW -> CONFIRMED` sin persistencia de snapshots.| `3C07FD02302C7A254AD5850CF42639D169361433C60111333DA45964527AFB61` |
| **SRC-24** | `2026_08_06_000023_create_orders_table.php` | Actual | `app/Modules/Orders/Database/Migrations/` | 11–33 | H-05, M-01 | Tabla base `orders` sin `customer_id`. Clave `BIGINT`. | `0AA0074D7A29AE489E8580B0F8BED5DFA766A8488BE440ABD0C091C4460BCA17` |
| **SRC-25** | `2026_08_06_000031_create_customers_...php` | Actual | `app/Modules/CRM/Database/Migrations/` | 11–22 | H-05, M-08 | Tabla base `customers` con clave `BIGINT UNSIGNED`. | `AC324FBCE072AA3E5814E2002C1A39141462DC2D760BE20DED39AA26DE80A96B` |

---

## 9. LIMITACIONES TÉCNICAS Y DECLARACIÓN DE NO VERIFICABILIDAD

En estricta observancia del principio de honestidad técnica forense, se declaran explícitamente las siguientes limitaciones operacionales:

1. **Ausencia de Pruebas Dinámicas bajo Carga (Concurrencia):** En cumplimiento de la prohibición de ejecución de código y pruebas, no se han ejecutado pruebas de estrés con hilos concurrentes para evaluar contención de `GET_LOCK` ni deadlocks internos de InnoDB (TV-02). Su eficacia técnica permanece como `NOT_VERIFIED`.
2. **Imposibilidad de Introspección Física de Esquema Activo:** Al no haberse establecido conexiones a MySQL 3306 ni 3308 ni ejecutado comandos de introspección física (`SHOW CREATE TABLE orders`), la ausencia de columnas se certifica exclusivamente sobre las fuentes examinadas del repositorio (`NOT FOUND IN THE SOURCES EXAMINED`), quedando la exhaustividad sobre bases de datos vivas como `NOT_VERIFIED — INVENTORY EXHAUSTIVENESS NOT ESTABLISHED`.
3. **Carencia de Telemetría Real de Producción:** No se cuenta con datos de producción para cuantificar la tasa real de reciclaje de números telefónicos por operadoras en el mercado peruano ni la proporción de compras GUEST en los tenants activos.
4. **Inspección Estática de Pruebas:** Los tests automatizados (SRC-20) han sido evaluados mediante lectura estática de su código fuente en PHP; no fueron ejecutados en tiempo de ejecución en esta sesión.

---

## 10. DICTAMEN FINAL

Habiéndose completado de manera exhaustiva y conservadora la corrección de las ocho (8) brechas críticas (H-01 a H-08), eliminadas todas las afirmaciones no sustentadas, armonizadas las invariantes de dominio, deflactados los estados de gobernanza, y mantenida la inmutabilidad estricta de todos los componentes y contratos congelados:

Se emite el siguiente dictamen técnico oficial único:

# **CRITICAL RECONCILIATION COMPLETE**

### Fundamentación y Alcance del Dictamen:
- Este dictamen certifica **exclusivamente** que la reconciliación documental y la consistencia interna del expediente de identidad canónica han sido completadas satisfactoriamente sin contradicciones lógicas.
- **Limitaciones Institucionales Expresas:**  
  Queda terminantemente prohibido interpretar o utilizar este dictamen como:
  - *Architecture Approved* (Arquitectura Aprobada).
  - *Implementation Authorized* (Implementación Autorizada).
  - *Technically Certified* (Técnicamente Certificado en Runtime).
  - *Production Ready* (Listo para Producción).
  - *Concurrency Certified* (Seguridad de Concurrencia Demostrada).
  - *Schema Verified* (Integridad del Esquema Dinámicamente Comprobada).
- Cualquier avance hacia la implementación física o alteración de esquemas de base de datos requerirá una orden de cambio formalmente ratificada por los Comités de Arquitectura y Negocio.

---

## 11. DECLARACIÓN DE CIERRE OBLIGATORIA (SECCIÓN 16)

En cumplimiento estricto de la Sección 16 de la directiva `AIVA-CANONICAL-CUSTOMER-IDENTITY-FINAL-CRITICAL-RECONCILIATION-ORDER-01`, el agente auditor suscribe la siguiente declaración jurada de actividades y recuentos reales:

```text
========================================================================================
AIVA ENTERPRISE SAAS — DECLARACIÓN DE CIERRE Y RECUENTOS REALES DEL AGENTE AUDITOR
========================================================================================
1. ¿Se modificó algún archivo preexistente en el repositorio?:                  NO (0)
2. ¿Se creó algún archivo distinto del addendum autorizado?:                    NO (0)
   -> Archivo único creado: docs/audit/AIVA-CANONICAL-CUSTOMER-IDENTITY-FINAL-CRITICAL-RECONCILIATION-ADDENDUM-01.md
3. ¿Se accedió, consultó o modificó alguna base de datos (3306 / 3308)?:         NO (0)
4. ¿Se ejecutaron pruebas dinámicas (PHPUnit, Pest, Artisan, scripts)?:          NO (0)
5. ¿Se ejecutaron comandos Git (status, diff, commit, branch, checkout)?:        NO (0)
6. ¿Se realizaron interacciones remotas con GitHub (API, push, pull, PRs)?:     NO (0)
7. ¿Se modificó o alteró el archivo docs/audit/LOCAL_CHANGELOG.md?:             NO (0)
8. ¿Se recalcularon hashes criptográficos durante esta revisión?:              SÍ (25 fuentes recalculadas
                                                                                    con salida verificable)
9. Afirmaciones que no pudieron verificarse dinámicamente:
   - Eficacia del protocolo de concurrencia bajo carga masiva (TV-02: NOT_VERIFIED).
   - Ausencia universal de columnas en bases de datos vivas sin introspección SQL (NOT_VERIFIED).
   - Ausencia de fuzzy matching en la totalidad de módulos de CRM/Messaging (GC-10: NOT_VERIFIED).
10. Decisiones que continúan formalmente pendientes de ratificación:
   - Decisiones de Negocio: BD-01, BD-02, BD-03, BD-04, BD-05, BD-06 (OPEN / PENDING APPROVAL).
   - Decisiones de Arquitectura: AD-01, AD-02, AD-03, AD-04, AD-05, AD-06, AD-07 (OPEN / PENDING RFC).
========================================================================================
CERTIFICACIÓN CRIPTOGRÁFICA DE INMUTABILIDAD DE LOCAL_CHANGELOG.MD:
Hash SHA-256 Verificado: BC54580528DAC8D6C45498D3F51D91554402BFB7C32A8146E635330AD3883819
Longitud Exacta:         49,561 bytes
Estado de Integridad:    INTACTO / CERO DRIFT / 100% INALTERADO
========================================================================================
```

---
*Fin del Addendum de Reconciliación Crítica Final.*
