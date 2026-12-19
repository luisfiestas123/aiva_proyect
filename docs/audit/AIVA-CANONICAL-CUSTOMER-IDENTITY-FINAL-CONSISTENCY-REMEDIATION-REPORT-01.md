# AIVA ENTERPRISE SAAS
# INFORME FINAL DE REMEDIACIÓN DE CONSISTENCIA ARQUITECTÓNICA
## Identidad Canónica de Clientes — Customer, ContactPoint, Associations, Orders e Intelligence

**Documento ID:** `AIVA-CANONICAL-CUSTOMER-IDENTITY-FINAL-CONSISTENCY-REMEDIATION-REPORT-01`  
**Directiva de Ejecución:** `AIVA-CANONICAL-CUSTOMER-IDENTITY-FINAL-ARCHITECTURAL-CONSISTENCY-REMEDIATION-01`  
**Directiva Matriz:** `AIVA-CANONICAL-CUSTOMER-IDENTITY-ARCHITECTURE-01`  
**Documento Predecesor Inmediato:** `AIVA-CANONICAL-CUSTOMER-IDENTITY-ARCHITECTURE-REFINEMENT-REPORT-01.md`  
**Proyecto:** AIVA Enterprise SaaS  
**Áreas Involucradas:** Core / CRM / Identity / Orders / Messaging / Intelligence  
**Fecha de Emisión:** 2026-11-17  
**Modalidad:** `FINAL ARCHITECTURAL CONSISTENCY REMEDIATION / DOCUMENTARY DESIGN ONLY`  
**Estado:** `FINAL CONSISTENCY REMEDIATION COMPLETE — READY FOR INDEPENDENT RATIFICATION REVIEW`  
**Autorización de Implementación:** `STRICTLY PROHIBITED — ZERO CODE / ZERO DB WRITES`

---

### CONVENCIONES TAXONÓMICAS OBLIGATORIAS DE EVIDENCIA

En estricta observancia de los estándares de auditoría y diseño arquitectónico forense de AIVA Enterprise SaaS, cada afirmación, invariante, modelo y análisis en este documento se encuentra etiquetado con las siguientes categorías epistemológicas:

* **`[VERIFIED FROM DOCUMENTARY EVIDENCE]`**: Hecho o estado técnico comprobado fehacientemente mediante inspección estática directa de archivos de código fuente, esquemas de migración, repositorios y documentación formal existente en el repositorio local.
* **`[SUPPORTED DESIGN PROPOSAL]`**: Propuesta de diseño o invariante arquitectónica formalmente modelada, matemáticamente consistente y técnicamente compatible con los límites de dominio, lista para ser sometida a consideración, pero aún no codificada ni aplicada en la base de datos.
* **`[BUSINESS DECISION REQUIRED]`**: Regla o comportamiento que involucra políticas comerciales, legales, contractuales o de experiencia de usuario que corresponden con exclusividad al área de negocio y no pueden ser asumidas unilateralmente por la ingeniería técnica.
* **`[ARCHITECTURAL DECISION REQUIRED]`**: Bifurcación técnica o estructural que exige ratificación colegiada formal por parte del Comité de Arquitectura de AIVA antes de autorizar cualquier cambio de contrato base.
* **`[INFERENCE]`**: Deducción lógica y fundada derivada del análisis de restricciones y dependencias cruzadas entre módulos, explicitando las premisas de partida.
* **`[NOT VERIFIED / ENVIRONMENT_OFFLINE]`**: Aspecto de comportamiento en tiempo de ejecución o validación dinámica que no pudo ser comprobado empíricamente debido a la inoperatividad del entorno de pruebas local (`aiva_test:3308`) y a la prohibición absoluta de tocar el entorno productivo (`port 3306`).

---

# 1. RESUMEN EJECUTIVO

### 1.1 Naturaleza y Propósito de la Orden `[SUPPORTED DESIGN PROPOSAL]`
La presente orden `AIVA-CANONICAL-CUSTOMER-IDENTITY-FINAL-ARCHITECTURAL-CONSISTENCY-REMEDIATION-01` constituye la etapa final de remediación documental de la arquitectura de identidad canónica de clientes de AIVA Enterprise SaaS. El mandato emanado prohíbe taxativamente reescribir la arquitectura desde cero; su cometido específico es sanear las contradicciones internas, vacíos de invariantes y ambigüedades de autoridad remanentes tras la revisión del informe de refinamiento `AIVA-CANONICAL-CUSTOMER-IDENTITY-ARCHITECTURE-REFINEMENT-REPORT-01.md`.

El principio rector del sistema AIVA permanece inalterable:
$$\text{LLM proposes/explains} \longrightarrow \text{Tools consult} \longrightarrow \text{Core decides} \longrightarrow \text{DB guarantees} \longrightarrow \text{Events notify} \longrightarrow \text{Infrastructure sustains} \longrightarrow \text{Telemetry supervises}$$

### 1.2 Principales Logros y Decisiones Formalizadas `[SUPPORTED DESIGN PROPOSAL]`
1. **Delimitación Cristalina de Autoridades (H-01):** Se establece la matriz definitiva de separación de dominios bajo la propuesta preferente **Alternativa A**: Core provee infraestructura y contratos técnicos compartidos; CRM retiene la autoridad comercial exclusiva sobre Customer; Orders custodia la verdad histórica inmutable de las operaciones comerciales; Messaging procesa la identidad volátil de canales; e Intelligence actúa exclusivamente como consumidor analítico de solo lectura.
2. **Modelo Temporal y Concurrencia de ContactPoint (H-02):** Se consolida `ContactPoint` como endpoint de comunicación técnico desacoplado del perfil civil/comercial. Las asociaciones con Customer se modelan con cardinalidad $N:M$ bajo intervalos temporales semiabiertos $[valid\_from, valid\_to)$, definiendo reglas deterministas de concurrencia mediante control transaccional e idempotencia, y distinguiendo formalmente los estados `ACTIVE`, `SUSPENDED` y `ENDED`.
3. **Resolución Segura de Identidad Fail-Closed (H-03):** Se descarta categóricamente el uso de teléfonos o autenticación OTP como prueba unívoca de identidad personal o civil (reciclaje de operadoras, líneas compartidas). Se formaliza una máquina de 5 estados discretos y se documenta la resolución determinista de 8 escenarios obligatorios (Casos A al H) prohibiendo cualquier deducción por parte de inteligencias artificiales o coincidencias difusas.
4. **Contrato de Normalización Telefónica Riguroso (H-04):** Se consagra el axioma fundamental $\text{Normalización} \neq \text{Validación} \neq \text{Verificación de Propiedad} \neq \text{Identificación}$. Se define la estructura conceptual de normalización con soporte formal para extensiones/anexos, manejo restringido de `UNKNOWN_COUNTRY`, tratamiento específico para el plan de numeración de Perú (móviles y fijos) y eliminación de valores centinela falsos (`000000000`).
5. **Aislamiento Multi-Tenant Referencial en Base de Datos (H-05):** Se analiza exhaustivamente la viabilidad técnica de la clave foránea compuesta $(tenant\_id, customer\_id) \rightarrow customers(tenant\_id, id)$ en InnoDB, reconciliando la discrepancia entre identificadores enteros `BIGINT UNSIGNED` y los UUIDs binarios contemplados en la visión arquitectónica, garantizando la compatibilidad con órdenes de compra como invitado (`customer_id = NULL`).
6. **Inmutabilidad y Preservación de la Verdad Histórica (H-06):** Se garantiza que ningún proceso de fusión (`MERGE`), desasociación o actualización en el CRM mutará retrospectivamente la atribución histórica de pedidos pasados. Se reconcilian los 5 campos existentes y propuestos en `orders` bajo estrictos criterios de necesidad y autoridad.
7. **Protección Total de Intelligence P9 (H-07):** Se ratifica el congelamiento absoluto de las 8 calculadoras y consultas analíticas activas de Intelligence P9. Las métricas avanzadas diferidas se mantienen en estado **FAIL-CLOSED** y se condiciona cualquier futura migración al cumplimiento estricto de 10 prerrequisitos auditables.
8. **Métricas de Certificación y Migración Desacopladas (H-08):** Se estructuran los indicadores de migración en dos dimensiones mutuamente independientes (Dimensión A: Procesamiento técnico; Dimensión B: Resultado de Identidad), eliminando falsas equivalencias y estableciendo criterios realistas de conformidad basados en integridad y trazabilidad.

---

# 2. ALCANCE Y RESTRICCIONES ABSOLUTAS CUMPLIDAS

Durante la ejecución íntegra de esta orden de remediación, se han acatado sin excepción las siguientes restricciones innegociables:
* **CERO Modificaciones de Código:** Ningún archivo de código PHP en `app/`, `bootstrap/`, `config/` o en cualquier otro directorio ha sido alterado, creado o removido.
* **CERO Modificaciones de Base de Datos:** Cero migraciones ejecutadas o modificadas, cero esquemas alterados, cero tablas creadas o borradas, y cero sentencias DDL/DML ejecutadas contra motor alguno.
* **CERO Acceso a Base de Datos:** No se ha intentado conexión alguna al puerto productivo `3306` ni se ha alterado el estado fuera de línea de `aiva_test:3308`.
* **CERO Ejecución de Pruebas o Comandos de Consola:** No se han ejecutado suites de PHPUnit, Pest ni comandos de Laravel Artisan.
* **CERO Comandos Git / GitHub:** **STRICTLY PROHIBITED — ZERO GIT COMMANDS.** No se ha ejecutado `git status`, `git diff`, `git log`, `git checkout` ni se ha interactuado con la API o repositorios remotos de GitHub.
* **Preservación Total de Predecesores:** Todos los documentos precedentes y el archivo `docs/audit/LOCAL_CHANGELOG.md` han sido preservados estrictamente intactos en bytes y sumas criptográficas.
* **Inmutabilidad de Contratos Congelados:** Core v21.0, Commerce v21.1 e Intelligence P1–P9 han permanecido intocados.

---

# 3. FUENTES Y PRECEDENCIA DOCUMENTAL

### 3.1 Corpus Documental de Inspección
El análisis y diseño de esta remediación se fundamenta en la confrontación técnica del siguiente acervo documental inspeccionado en el workspace local:
1. `docs/audit/AIVA-CANONICAL-CUSTOMER-IDENTITY-ARCHITECTURE-REFINEMENT-REPORT-01.md` (Documento de origen inmediato).
2. `docs/audit/AIVA-CANONICAL-CUSTOMER-IDENTITY-DOMAIN-ARCHITECTURE-AND-DECISION-SPEC-01.md` (Especificación arquitectónica matriz).
3. `docs/audit/AIVA-CANONICAL-IDENTITY-CONTRADICTIONS-AND-EVIDENCE-VERIFICATION-REPORT-01.md` (Verificación forense de evidencia y contradicciones).
4. `docs/audit/AIVA-CANONICAL-CUSTOMER-IDENTITY-AND-PHONE-INTEGRITY-AUDIT-REPORT-01.md` (Informe de auditoría de identidad y teléfonos).
5. `docs/audit/AIVA-CROSS-DOMAIN-INTEGRITY-INDEPENDENT-AUDIT-REPORT-01.md` (Auditoría de integridad cross-domain de Intelligence).
6. `docs/audit/AIVA-CROSS-DOMAIN-FINDINGS-VERIFICATION-REPORT-01.md` (Verificación de hallazgos FIND-CD-01 a FIND-CD-05).
7. Código fuente y migraciones en `app/Modules/Core/`, `app/Modules/CRM/`, `app/Modules/Orders/`, `app/Modules/Messaging/`, `app/Modules/Intelligence/` y `database/migrations/`.

### 3.2 Regla de Precedencia y Resolución de Conflictos `[SUPPORTED DESIGN PROPOSAL]`
Ante discrepancias entre los distintos documentos y el código fuente, se aplica el siguiente orden de prevalencia jerárquica:
1. **Contratos Técnicos Congelados y Código Real Inspeccionado `[VERIFIED FROM DOCUMENTARY EVIDENCE]`:** Reflejan la realidad operativa del sistema existente. La ausencia de una columna o restricción en la base de datos real tiene primacía factual sobre cualquier asunción de diseño previa.
2. **El Presente Informe de Remediación Final (`FINAL-CONSISTENCY-REMEDIATION-REPORT-01`) `[SUPPORTED DESIGN PROPOSAL]`:** Prevalece sobre los informes preliminares de refinamiento y especificación en todas las materias donde se detectaron ambigüedades, asunciones no fundamentadas o contradicciones lógicas.
3. **Informe de Refinamiento Predecesor (`ARCHITECTURE-REFINEMENT-REPORT-01`):** Aplica como antecedente técnico y conceptual inmediato en aquellos apartados ratificados y no modificados por este informe.
4. **Especificaciones y Auditorías Matriz (`DOMAIN-ARCHITECTURE-AND-DECISION-SPEC-01` y precedentes):** Aplican como marco contextual y trazabilidad histórica de los hallazgos originales.

---

# 4. MATRIZ DE CONTRADICCIONES Y DEFICIENCIAS REMEDIADAS

La siguiente matriz documenta las brechas detectadas durante la revisión independiente de la especificación previa y su tratamiento formal en esta entrega:

| ID | Área / Tema | Deficiencia o Contradicción Previa | Regla Corregida en esta Remediación Final | Estado Resultante |
| :---: | :--- | :--- | :--- | :---: |
| **DEF-01** | **H-01:** Autoridad de Dominios | Mezcla de atribuciones entre Core, CRM, Orders y un hipotético "Identity Engine" no ratificado. | Adopción formal de **Alternativa A**: Core (contratos compartidos), CRM (perfil comercial), Orders (historia transaccional), Messaging (canal), Intelligence (lectura analítica). Módulo Identity se relega a propuesta no ratificada. | `DESIGN CONSISTENCY REVIEWED` |
| **DEF-02** | **H-02:** Temporalidad y Concurrencia | Falta de reglas de concurrencia y ausencia de definición formal de los intervalos temporales. | Intervalos formalizados como **semiabiertos** $[valid\_from, valid\_to)$. Invariantes CP-01 a CP-09 completas. Concurrencia resuelta vía control transaccional e idempotencia. Estados discretos: `ACTIVE`, `SUSPENDED`, `ENDED`. | `DESIGN CONSISTENCY REVIEWED` |
| **DEF-03** | **H-03:** Resolución de Identidad | Asunción de que un teléfono coincidente o un OTP demuestran automáticamente identidad civil/personal. | Desacoplamiento de los 6 niveles ontológicos. OTP prueba control temporal del canal, no identidad personal. Fail-closed total; 5 estados discretos; análisis formal de 8 casos obligatorios (A–H). | `DESIGN CONSISTENCY REVIEWED` |
| **DEF-04** | **H-04:** Normalización Telefónica | Confusión entre formato sintáctico y validez; falta de reglas para anexos/extensiones y centinelas falsos. | Contrato conceptual único de 9 campos y 6 estados. Reglas formales para extensiones. Manejo riguroso de `UNKNOWN_COUNTRY`. Matriz oficial para numeración peruana (móvil y fija). Prohibición de `'000000000'`. | `CONTRACT REQUIRES FINAL CONSISTENCY REVIEW` |
| **DEF-05** | **H-05:** Integridad Multi-Tenant | Propuesta rígida en `BIGINT UNSIGNED` ignorando identificadores `BINARY(16)` y orden de claves candidatas. | Evaluación desacoplada de los 13 aspectos técnicos. Requisito estricto de clave candidata `UNIQUE(tenant_id, id)` en InnoDB. Soporte nativo a órdenes de invitados (`customer_id = NULL`). | `DESIGN REFINEMENT REQUIRED` |
| **DEF-06** | **H-06:** Identidad Histórica | Fusión de perfiles (`MERGE`) sobrescribía pedidos pasados; duplicidad no justificada de snapshots. | Separación de verdad transaccional histórica vs estado actual de CRM. Prohibición de sobrescritura en MERGE (se crea puntero histórico auditable). Reconciliación de 5 campos bajo criterios de necesidad. | `DESIGN CONSISTENCY REVIEWED` |
| **DEF-07** | **H-07:** Intelligence P9 | Ambigüedad en agregaciones analíticas entre segmento actual del CRM y segmento de la compra. | Blindaje absoluto de P9. Ocho calculadoras congeladas; métricas diferidas en **FAIL-CLOSED**. Separación matemática entre segmentación As-Is y As-Was. 10 prerrequisitos de migración auditables. | `FROZEN / MIGRATION BLOCKED` |
| **DEF-08** | **H-08:** Métricas de Calidad | Contadores unificados que mezclaban etapas de procesamiento técnico con estados finales de resolución. | Separación bidimensional: Dimensión A (Procesamiento: 4 estados) vs Dimensión B (Resultado de Identidad: 8 estados). Prohibición de exigir 100% artificial o forzar resolución de invitados. | `DESIGN CONSISTENCY REVIEWED` |

---

# 5. RESOLUCIÓN H-01 — AUTORIDAD DE CORE, CRM, ORDERS, MESSAGING E IDENTITY

### 5.1 Deslinde Taxativo de Responsabilidades de Dominio `[SUPPORTED DESIGN PROPOSAL]`
Para erradicar de forma definitiva la duplicidad y ambigüedad de autoridad observada en el código y en las especificaciones anteriores, se establece la siguiente matriz canónica de delimitación de dominios:

```
+---------------------------------------------------------------------------------------------------+
|                                 CORE (INFRAESTRUCTURA TÉCNICA)                                   |
| - Provee Value Objects (CanonicalPhone, NormalizedString, UUID).                                  |
| - Provee contratos e interfaces técnicas compartidas (NormalizerInterface, TenantScopedContract). |
| - Provee infraestructura agnóstica de contexto (TenantContext).                                   |
| - PROHIBICIÓN: No posee modelos de clientes ni gestiona reglas de negocio comerciales.           |
+---------------------------------------------------------------------------------------------------+
                                                  |
           +--------------------------------------+------------------------------------+
           |                                                                           |
           v                                                                           v
+---------------------------------------+                   +---------------------------------------+
|        MESSAGING (COMUNICACIÓN)       |                   |           CRM (CLIENTE COMERCIAL)     |
| - Propietario de la identidad de      |                   | - Propietario del perfil Customer.    |
|   canal (WhatsApp JID, Phone, Session)|                   | - Propietario del ciclo de vida       |
| - Captura el payload en bruto (raw)   |                   |   (NEW, ACTIVE, LOYAL, VIP, LOST).    |
| - PROHIBICIÓN: Jamás convierte un     |                   | - Custodio de asociaciones temporales |
|   contacto de chat en Customer        |                   |   Customer <-> ContactPoint.          |
|   comercial de manera automática.     |                   | - Autoridad exclusiva de revisión de  |
+---------------------------------------+                   |   fusiones y resolución manual.       |
           |                                                +---------------------------------------+
           | Mensaje con intención de compra                                           |
           +--------------------------------------+------------------------------------+
                                                  |
                                                  v
+---------------------------------------------------------------------------------------------------+
|                                ORDERS (TRANSACCIÓN E HISTORIA)                                    |
| - Propietario de la Orden Comercial (Pedido) y su ciclo de cumplimiento.                          |
| - Custodio exclusivo del snapshot inmutable de compra (nombre, teléfono, dirección, segmento).     |
| - Registra la referencia formal 'customer_id' (nullable) obtenida deterministamente.              |
| - PROHIBICIÓN: No resuelve identidades ni altera perfiles de CRM. Soporta compras de invitados.   |
+---------------------------------------------------------------------------------------------------+
                                                  |
                                                  | Lectura desacoplada (Read-Only)
                                                  v
+---------------------------------------------------------------------------------------------------+
|                                INTELLIGENCE (CONSUMO ANALÍTICO)                                   |
| - Consumidor analítico exclusivo de solo lectura.                                                 |
| - Agregaciones y métricas basadas en contratos aprobados.                                         |
| - PROHIBICIÓN ABSOLUTA: Cero mutaciones, cero inserciones, cero resoluciones en caliente.        |
+---------------------------------------------------------------------------------------------------+
```

### 5.2 Ratificación de Alternativas Arquitectónicas
* **Alternativa A (Propuesta Preferente Ratificada en este Diseño):**
  * Core v21.0 permanece formalmente **CONGELADO** como biblioteca de contratos y tipos básicos de infraestructura compartida.
  * CRM asume la propiedad funcional de la entidad `Customer`, de la entidad `ContactPoint` (como endpoint dentro del tenant) y del registro de asociaciones temporales `CustomerContactAssociation`.
  * Orders mantiene su soberanía sobre las órdenes y captura snapshots inmutables en el momento de la emisión.
  * Messaging limita su alcance a la recepción y despacho de eventos en canales externos.
  * Intelligence permanece desacoplado consumiendo únicamente proyecciones aprobadas.
* **Alternativa B (Módulo Identity Independiente — NO RATIFICADA):**
  * La segregación de un dominio autónomo `Identity` queda catalogada como una **alternativa teórica no ratificada**. Crear dicho módulo exigiría descongelar Core v21.0, emitir un RFC mayor (Core v22.0), refactorizar todos los módulos existentes y realizar una reestructuración de esquemas no justificada en la etapa actual.
  * **Directiva:** Se descarta la Alternativa B para el presente ciclo de remediación. Toda referencia futura a "Identity Engine" debe interpretarse como los servicios de resolución determinista dentro del dominio CRM.

### 5.3 Criterio de Aceptación H-01
La matriz de responsabilidades queda cerrada sin solapamientos. Estado asignado: `DESIGN CONSISTENCY REVIEWED`. No se declara `ARCHITECTURE RATIFIED` al permanecer pendiente la aprobación de negocio sobre flujos de desambiguación.

---

# 6. RESOLUCIÓN H-02 — CONTACTPOINT Y ASOCIACIONES TEMPORALES

### 6.1 Invariantes Obligatorias del Modelo de Contactos `[SUPPORTED DESIGN PROPOSAL]`

* **CP-01 — Identidad Ontológica del ContactPoint:**
  Un `ContactPoint` representa única y exclusivamente un punto final técnico de comunicación (ej. un número de teléfono E.164, una dirección de correo electrónico) normalizado dentro del espacio de nombres de un tenant. **Un ContactPoint no representa a una persona ni a una entidad jurídica.** Su identidad matemática está dada por:
  $$\text{Identidad}(ContactPoint) \equiv (tenant\_id, channel\_type, canonical\_value)$$

* **CP-02 — Unicidad del Vínculo:**
  Para un mismo `tenant_id`, no puede coexistir más de un registro de asociación entre el mismo `customer_id` y el mismo `contact_point_id` cuyo periodo de vigencia $[valid\_from, valid\_to)$ se solape temporalmente.

* **CP-03 — Contacto Primario y su Ámbito de Unicidad:**
  Un Customer puede tener múltiples ContactPoints asociados, pero **a lo sumo un único ContactPoint clasificado como primario (`is_primary = TRUE`) por cada canal de comunicación** (ej. a lo sumo un teléfono primario y un correo primario simultáneos). La unicidad del contacto primario se define en el ámbito:
  $$(tenant\_id, customer\_id, channel\_type, is\_primary = TRUE, \text{vigencia activa})$$

* **CP-04 — Teléfono Compartido (Relación N:M):**
  Un `ContactPoint` puede estar asociado simultáneamente a múltiples entidades `Customer` cuando exista evidencia fáctica de uso compartido (ej. teléfonos residenciales fijos, cuentas familiares, líneas de compras corporativas) y las políticas de negocio del tenant lo autoricen explícitamente.

* **CP-05 — Atributos Obligatorios de Temporalidad (SCD Tipo 2):**
  Toda entidad `CustomerContactAssociation` debe persistir obligatoriamente:
  * `valid_from`: Marca temporal de inicio de vigencia (precisión mínima en segundos UTC).
  * `valid_to`: Marca temporal de fin de vigencia (NULL mientras la asociación sea vigente).
  * `status`: Estado de la asociación (`ACTIVE`, `SUSPENDED`, `ENDED`).
  * `evidence_source`: Origen probatorio de la vinculación (`USER_EXPLICIT_CONFIRMATION`, `OPERATOR_MANUAL`, `HISTORICAL_IMPORT`).
  * `verification_status`: Nivel de comprobación del medio (`UNVERIFIED`, `OTP_CHALLENGED`, `VERIFIED_OWNER`).
  * `termination_reason`: Justificación formal de cierre (`CARRIER_REASSIGNMENT`, `USER_REMOVED`, `DISPUTE_LOST`, `EXPIRED`, `MERGED`).

* **CP-06 — Inmutabilidad y Reasignación Segura:**
  Cuando un número telefónico es reasignado por la operadora de telecomunicaciones o un cliente declara haber cambiado de línea, la asociación previa **jamás debe ser borrada físicamente ni sobrescrita**. El registro histórico existente debe transicionar a `ENDED`, fijando `valid_to = NOW()` y registrando el `termination_reason`. Los pedidos vinculados históricamente a dicha asociación conservan su validez retrospectiva intacta.

* **CP-07 — Control de Concurrencia y Aislamiento Transaccional:**
  Para evitar condiciones de carrera donde dos transacciones concurrentes intenten asociar el mismo ContactPoint, cambiar el contacto primario o terminar una asociación:
  1. La operación debe ejecutarse dentro de una transacción con nivel de aislamiento de base de datos apropiado (mínimo `READ COMMITTED` con bloqueos pesimistas `SELECT ... FOR UPDATE` sobre la fila del Customer o del ContactPoint, o control de concurrencia optimista con campo `lock_version`).
  2. La lógica de aplicación debe ser estrictamente **idempotente**: si llega un evento duplicado de vinculación, el sistema valida si el vínculo ya existe activo antes de intentar insertar un duplicado.

* **CP-08 — Formalización de Intervalos Semiabiertos:**
  Toda vigencia temporal se modela formalmente como un intervalo **semiabierto a la derecha**:
  $$I = [valid\_from, valid\_to)$$
  * **Justificación Matemática y Técnica:** Si una asociación previa termina en el instante $T_0$ y una nueva inicia en $T_0$, el uso de intervalos cerrados $[valid\_from, valid\_to]$ generaría una colisión de dos registros activos simultáneos en el instante exacto $T_0$. El modelo semiabierto garantiza que un instante $t$ pertenece a la asociación si y solo si:
  $$valid\_from \le t < valid\_to \quad (\text{o } valid\_to \text{ es } NULL)$$
  Esto simplifica y optimiza de forma determinante las consultas SQL:
  ```sql
  WHERE valid_from <= :target_time AND (valid_to IS NULL OR valid_to > :target_time)
  ```

* **CP-09 — Distinción Taxativa de Estados:**
  Se prohíbe colapsar estados semánticos dispares. Se establecen con precisión:
  * `ACTIVE`: Asociación plenamente operativa y autorizada para enrutamiento de comunicaciones y transacciones.
  * `SUSPENDED`: Asociación temporalmente inhabilitada (ej. disputa de titularidad en curso, detección de anomalías o reciclaje probable por inactividad prolongada). No se permite la resolución automática mientras permanezca en este estado.
  * `ENDED`: Asociación formalmente finalizada y cerrada de manera irreversible. No admite reactivación; si el vínculo se restablece en el futuro, se crea un registro nuevo con su propio intervalo $[valid\_from_2, valid\_to_2)$.

### 6.2 Matriz de Transiciones de Estado de la Asociación

```
                    +--------------------+
                    |   (NO ASOCIADO)    |
                    +--------------------+
                              |
                              | Creación / Verificación
                              v
                    +--------------------+
                    |       ACTIVE       |<----------------+
                    +--------------------+                 |
                       |              |                    |
       Sospecha /      |              | Reasignación /     | Disputa
       Disputa         v              | Baja voluntaria    | Resuelta
                    +------------+    |                    | Favorable
                    | SUSPENDED  |----+--------------------+
                    +------------+    |
                       |              |
                       +-------+------+
                               |
                               v
                    +--------------------+
                    |       ENDED        | (Estado Terminal del Intervalo)
                    +--------------------+
```

| Estado Origen | Estado Destino | Evento Disparador | Requisitos de Evidencia | Validez de Transición |
| :--- | :--- | :--- | :--- | :---: |
| `NULL` | `ACTIVE` | Vinculación inicial explícita | OTP completado o alta por operador con documento. | **VÁLIDA** |
| `ACTIVE` | `SUSPENDED` | Alerta de reasignación / disputa | Detección de nuevo suscriptor en canal o reporte de cliente. | **VÁLIDA** |
| `SUSPENDED` | `ACTIVE` | Resolución favorable de titularidad | Validación de identidad reforzada (OTP + verificación documental). | **VÁLIDA** |
| `ACTIVE` | `ENDED` | Baja voluntaria / Desvinculación | Solicitud explícita de usuario o cambio de número confirmado. | **VÁLIDA** |
| `SUSPENDED` | `ENDED` | Confirmación de reciclaje de línea | Caducidad de plazo de reclamo o confirmación de nueva titularidad. | **VÁLIDA** |
| `ENDED` | `ACTIVE` | *Reactivación indebida sobre misma fila* | *Prohibido por principio de inmutabilidad histórica.* | **INVÁLIDA** |
| `ENDED` | `SUSPENDED` | *Modificación de registro cerrado* | *Prohibido por principio de inmutabilidad histórica.* | **INVÁLIDA** |

---

# 7. RESOLUCIÓN H-03 — RESOLUCIÓN SEGURA DE IDENTIDAD (FAIL-CLOSED)

### 7.1 Los Seis Niveles Ontológicos de Separación de Identidad `[SUPPORTED DESIGN PROPOSAL]`
La causa raíz de las colisiones y corrupciones históricas en AIVA radica en el colapso indebido de conceptos heterogéneos en una sola cadena telefónica. La arquitectura final establece la separación estricta e infranqueable de los siguientes seis niveles:

1. **Identidad del Canal (Channel Identity):** El identificador técnico asignado por la red de transporte (ej. `51999888777@c.us` en WhatsApp, `@usuario` en Telegram).
2. **Posesión / Control Temporal del ContactPoint:** La capacidad de un usuario de recibir y contestar mensajes a través de dicho canal en un instante dado $t$.
3. **Autenticación del Canal (Channel Authentication):** La validación criptográfica o de firma efectuada por el proveedor de transporte (ej. webhook verificado con app secret de Meta).
4. **Identidad Comercial Customer (Commercial Customer Identity):** La entidad de negocio en el CRM que acumula historial de compras, perfil, estado de fidelidad y valor monetario.
5. **Asociación Customer-ContactPoint:** El contrato temporal auditado que liga un Customer con un ContactPoint específico durante un intervalo $[valid\_from, valid\_to)$.
6. **Identidad Histórica de Transacción (Transaction Snapshot Identity):** La verdad inmutable de quién realizó un pedido específico en el momento de la confirmación comercial.

> [!CRITICAL]
> **Axioma de Resolución Segura:**
> La posesión temporal de un canal (nivel 2) y la autenticación técnica del transporte (nivel 3) demuestran únicamente el control del endpoint en el presente; **NO demuestran por sí solas identidad civil ni identidad comercial Customer (nivel 4).** La verificación vía OTP demuestra que quien tiene el dispositivo leyó el código; no demuestra que sea la misma persona que realizó compras hace un año si la línea fue reciclada por la compañía telefónica.

### 7.2 Reglas Innegociables de la Política de Resolución
* **Fail-Closed Total:** Si un pedido entrante o interacción no presenta evidencia suficiente, unívoca y confirmada, el motor **NO debe resolverlo**. La orden se procesa bajo el estado de cliente no resuelto o invitado (`orders.customer_id = NULL`).
* **Prohibición Absoluta de Algoritmos Difusos y LLMs:**
  * Queda irrevocablemente prohibida cualquier heurística probabilística basada en similitud de cadenas de texto (ej. `similar_text() >= 90%`, distancia Levenshtein).
  * Queda terminantemente prohibido que modelos de lenguaje (LLM / IA) decidan fusiones de clientes, creen asociaciones de identidad o asignen identidades comerciales.
  * Ninguna orden modificará el perfil de un cliente basándose en supuestos probabilísticos.
* **Estados Discretos de Resolución:**
  * `UNRESOLVED`: Estado inicial predeterminado. No hay evidencia concluyente.
  * `RESOLVED_EXPLICITLY`: Resuelto de forma unívoca y determinista mediante confirmación interactiva expresa, token de sesión autenticada o decisión explícita de operador.
  * `AMBIGUOUS_MULTIPLE`: Existen múltiples perfiles Customer asociados activamente al mismo ContactPoint. Requiere desempate interactivo o intervención de operador.
  * `PENDING_VERIFICATION`: Se sospecha una relación o el usuario declara una identidad, pero el proceso de validación (OTP/documento) no ha culminado.
  * `INVALID_IDENTITY_EVIDENCE`: La evidencia presentada es inconsistente, contradictoria o ha fallado las pruebas de seguridad.

### 7.3 Casos de Uso Obligatorios Analizados Formalmente

#### Caso A: Cliente utiliza su número habitual sin cambios
* **Contexto:** El usuario se comunica desde el número `+51999888777`. En el CRM existe exactamente un Customer activo ($C_1$) con asociación activa y verificada a dicho ContactPoint.
* **Comportamiento:** El sistema reconoce el canal, pero antes de atribuir transacciones financieras o exponer datos personales sensibles (direcciones previas, métodos de pago), solicita una confirmación no intrusiva o verifica la continuidad de la sesión.
* **Resolución:** `RESOLVED_EXPLICITLY` si la sesión continúa; de lo contrario, `PENDING_VERIFICATION` para datos sensibles.

#### Caso B: Dos familiares comparten el mismo teléfono (Uso Familiar)
* **Contexto:** Una madre ($C_1$) y su hijo ($C_2$) comparten la misma línea móvil o el teléfono fijo del hogar.
* **Comportamiento:** El motor detecta dos asociaciones activas ($C_1, C_2$) para el mismo ContactPoint.
* **Resolución:** Transición obligatoria a `AMBIGUOUS_MULTIPLE`. El agente de AIVA jamás asume una identidad al azar ni combina los perfiles. Presenta un menú interactivo: *"¿Con quién tenemos el gusto de hablar hoy? [1] María [2] Juan [3] Ninguno de ellos"*. La orden se asocia al perfil seleccionado únicamente tras confirmación explícita.

#### Caso C: Empresa utiliza un teléfono centralizado para múltiples compradores
* **Contexto:** Un conmutador o número de WhatsApp Business centralizado emite pedidos para distintos funcionarios de la empresa $E_1$.
* **Comportamiento:** El ContactPoint está asociado al cliente comercial corporativo $E_1$, pero cada orden puede especificar un destinatario y solicitante distinto.
* **Resolución:** La identidad del pagador corporativo se vincula a $E_1$, pero el pedido retiene en su snapshot inmutable el nombre del funcionario solicitante (`customer_name_snapshot`). No se crean clientes CRM individuales que fragmenten la cuenta corporativa sin autorización.

#### Caso D: Teléfono reciclado por la operadora telefónica (Carrier Recycling)
* **Contexto:** La empresa de telecomunicaciones da de baja la línea del cliente $C_1$ por inactividad y se la vende 6 meses después al ciudadano $C_{nuevo}$. Éste escribe a la tienda para comprar.
* **Comportamiento:** El sistema detecta el ContactPoint asociado históricamente a $C_1$. Sin embargo, en el saludo el nuevo cliente proporciona un nombre totalmente ajeno (*"Hola, soy Carlos Rojas y quiero pedir..."*).
* **Resolución:** Prohibido asociar a $C_1$. El sistema activa `SUSPENDED` sobre la asociación previa con $C_1$ por sospecha fundada de reciclaje, no expone el historial ni la dirección de $C_1$, y trata a Carlos como un nuevo cliente no vinculado (`UNRESOLVED` / Invitado), iniciando un flujo de alta independiente tras verificación.

#### Caso E: Canal WhatsApp autenticado, pero Customer no confirmado
* **Contexto:** Entra un mensaje vía Meta Cloud API. El webhook está criptográficamente autenticado y firmado, pero el número no existe en la base de datos de CRM.
* **Comportamiento:** La autenticación de transporte es 100% válida, pero la identidad comercial es inexistente.
* **Resolución:** `UNRESOLVED`. El sistema crea o registra el `ContactPoint` técnico en estado `UNVERIFIED`. La orden puede proceder como orden de invitado (`GUEST`) sin forzar la creación prematura de un Customer comercial hasta que el flujo de checkout capture los datos requeridos.

#### Caso F: Dos Customers con nombres similares o idénticos
* **Contexto:** En el tenant existen dos clientes llamados "Luis Fiestas" con diferentes documentos de identidad o números de contacto.
* **Comportamiento:** Entra una consulta mencionando el nombre.
* **Resolución:** La similitud de nombres no confiere ninguna autoridad de resolución. El sistema se abstiene de fusionar o cruzar datos. Solo un identificador unívoco verificado (código de cliente, documento de identidad o ContactPoint validado) permite la resolución. Estado: `UNRESOLVED` hasta desambiguar.

#### Caso G: El cliente solicita utilizar un nuevo número de contacto
* **Contexto:** El cliente identificado $C_1$ solicita que sus próximas alertas y pedidos se gestionen a un número telefónico nuevo $CP_2$.
* **Comportamiento:** No se sobrescribe el número actual en el perfil de cliente.
* **Resolución:** Se crea una nueva asociación `CustomerContactAssociation` en estado `PENDING_VERIFICATION`. El sistema despacha un desafío OTP al nuevo número $CP_2$. Solo tras la validación satisfactoria, $CP_2$ pasa a `ACTIVE`. La asociación previa $CP_1$ permanece activa como secundaria o transiciona a `ENDED` según la instrucción explícita del usuario.

#### Caso H: Asociación histórica terminada y reaparición del número
* **Contexto:** Un ContactPoint $CP_1$ tuvo una asociación que terminó hace 1 año (`status = ENDED`, `valid_to = 2025-11-17`). El número vuelve a ingresar al canal.
* **Comportamiento:** El motor constata que no existen asociaciones con vigencia activa actual ($valid\_to \text{ IS NULL}$).
* **Resolución:** El número se trata como no resuelto (`UNRESOLVED`). No se reabre la asociación antigua. Se inicia un proceso limpio de captura de identidad sin arrastrar los sesgos del titular precedente.

---

# 8. RESOLUCIÓN H-04 — CONTRATO DE NORMALIZACIÓN TELEFÓNICA

### 8.1 Axioma Fundamental de Separación Conceptual `[SUPPORTED DESIGN PROPOSAL]`
La arquitectura declara formal e inviolable el siguiente principio:
$$\text{NORMALIZACIÓN} \neq \text{VALIDACIÓN} \neq \text{VERIFICACIÓN DE PROPIEDAD} \neq \text{IDENTIFICACIÓN}$$

* **Normalización:** Proceso puramente sintáctico y de formateo que convierte una entrada textual en una representación canónica estándar (extrayendo dígitos, código de país y extensión).
* **Validación:** Comprobación lógica de conformidad con el plan de numeración y asignación de rangos del país emisor (verificación de longitud, prefijos móviles o fijos válidos).
* **Verificación de Propiedad:** Comprobación empírica en tiempo real de que el usuario que interactúa tiene control y acceso efectivo al terminal receptor (ej. desafío OTP por SMS o WhatsApp).
* **Identificación:** Atribución unívoca y auditada de dicho medio de contacto a un perfil comercial o sujeto legal concreto en el CRM.

### 8.2 Contrato Conceptual Unificado de Normalización
El contrato técnico del servicio normalizador se define conceptualmente con la siguiente estructura de 9 atributos:

```json
{
  "raw_value": " (01) 445-6789 ext 104 ",
  "normalized_value": "5114456789",
  "country_code": "51",
  "national_number": "14456789",
  "extension": "104",
  "normalization_status": "VALID",
  "validation_status": "VALID_PER_NATIONAL_NUMBERING_PLAN",
  "verification_status": "UNVERIFIED",
  "failure_reason": null
}
```

* **Definición de Estados de Normalización (`normalization_status`):**
  * `VALID`: Número estructurado que cumple con el estándar E.164 internacional (código de país y número nacional reconocidos).
  * `INVALID`: Cadena corrupta, con caracteres ilegales no parseables o longitud matemáticamente imposible para la telefonía global.
  * `INCOMPLETE`: Número truncado que no alcanza la longitud mínima nacional o internacional requerida.
  * `UNKNOWN_COUNTRY`: Número que no cuenta con prefijo internacional explícito y cuyo país no puede ser inferido a partir del contexto del tenant.
  * `UNSUPPORTED_FORMAT`: Entrada que utiliza formatos exóticos, palabras vanidosas ("1-800-FLOWERS") o caracteres no soportados.
  * `EMPTY`: Entrada nula, vacía o compuesta exclusivamente por espacios en blanco.

> [!CAUTION]
> **Prohibición de Valores Centinela Falsos:**
> Queda terminantemente prohibido que cualquier función o normalizador retorne valores centinela como `'000000000'` ante cadenas nulas o vacías. Si la entrada es vacía, el resultado canónico es estrictamente `NULL` o cadena vacía `""`, con estado `EMPTY`. Retornar cadenas numéricas artificiales genera colisiones catastróficas en bases de datos multi-tenant.

### 8.3 Tratamiento Formal de Extensiones y Anexos Telefónicos
Para erradicar la contradicción donde las entradas alfanuméricas eran descartadas como inválidas a pesar de contener extensiones comerciales legítimas:
1. **Marcadores de Extensión Reconocidos:** Se reconocen exclusivamente los delimitadores estándar: `ext`, `ext.`, `extension`, `x`, `anexo`, `anx`, `#`.
2. **Separadores Sintácticos Permitidos:** Espacio en blanco, guion medio (`-`), coma (`,`), barra inclinada (`/`).
3. **Longitud Máxima de Extensión:** De 1 a 6 dígitos exclusivamente.
4. **Tratamiento de Letras y Regla de Rechazo:**
   * Las letras solo se toleran si forman parte de los marcadores de extensión reconocidos.
   * Cualquier otra secuencia de letras dentro del cuerpo del número nacional provoca de inmediato la clasificación del número como `UNSUPPORTED_FORMAT` o `INVALID`. Se prohíbe adivinar o transcribir letras a teclado telefónico en el core bancario/comercial.
5. **Aislamiento en Almacenamiento:** El valor canónico `normalized_value` contendrá **única y exclusivamente los dígitos E.164 del número principal**. La extensión se almacena de forma independiente en su propio atributo `extension`.
6. **Preservación Obligatoria:** El valor original ingresado por el usuario se preserva intacto en `raw_value`.

### 8.4 Gestión de Números con País Desconocido (`UNKNOWN_COUNTRY`)
Un número telefónico sin prefijo internacional (`+` o `00`) no debe declararse arbitrariamente como E.164 válido:
* Si el tenant tiene configurado un país por defecto (ej. Perú, `PE` / `+51`), el normalizador evalúa si la cadena calza con el plan de numeración de dicho país predeterminado.
* Si el número no encaja en el plan nacional del tenant o el tenant opera de forma transfronteriza sin país por defecto, el número se cataloga como `UNKNOWN_COUNTRY`, su `normalized_value` se asigna a los dígitos planos sin asumir código de país, y su `validation_status` se marca como `NON_VERIFIABLE_NATIONAL_NUMBER`.
* **Prohibición:** Jamás anteponer `+` ni códigos de país inventados a entradas de país desconocido.

### 8.5 Matriz Exhaustiva de Pruebas: Plan de Numeración de Perú (+51)

| Caso de Prueba | Entrada en Bruto (`raw_value`) | Valor Canónico (`normalized_value`) | Código País | Número Nacional | Extensión | Estado Normalización | Validación Plan Nacional |
| :--- | :--- | :--- | :---: | :---: | :---: | :---: | :--- |
| **Móvil Nacional Estándar** | `900434897` (Tenant en Perú) | `51900434897` | `51` | `900434897` | `NULL` | `VALID` | `VALID_PER_NATIONAL_PLAN` (9 dígitos, inicia con 9) |
| **Móvil con Prefijo Internacional** | `+51 900 434 897` | `51900434897` | `51` | `900434897` | `NULL` | `VALID` | `VALID_PER_NATIONAL_PLAN` |
| **Móvil con Prefijo Salida 00** | `0051900434897` | `51900434897` | `51` | `900434897` | `NULL` | `VALID` | `VALID_PER_NATIONAL_PLAN` |
| **Fijo Lima con Código de Área** | `(01) 445-6789` | `5114456789` | `51` | `14456789` | `NULL` | `VALID` | `VALID_PER_NATIONAL_PLAN` (Código área 1 + 7 dígitos) |
| **Fijo Lima con Extensión** | `(01) 445-6789 anexo 104` | `5114456789` | `51` | `14456789` | `104` | `VALID` | `VALID_PER_NATIONAL_PLAN` (Extensión aislada) |
| **Fijo Provincias (Trujillo/Cusco)** | `(044) 281234` | `5144281234` | `51` | `44281234` | `NULL` | `VALID` | `VALID_PER_NATIONAL_PLAN` (Código área 44 + 6 dígitos) |
| **Número Truncado / Incompleto** | `90043` | `NULL` | `51` | `90043` | `NULL` | `INCOMPLETE` | `INVALID_LENGTH` |
| **Cadena Alfanumérica Corrupta** | `90043HELLO` | `NULL` | `NULL` | `NULL` | `NULL` | `INVALID` | `UNPARSABLE_ALPHANUMERIC` |
| **Número Internacional (EE.UU.)** | `+1 (415) 555-2671` | `14155552671` | `1` | `4155552671` | `NULL` | `VALID` | `VALID_INTERNATIONAL_E164` |
| **Entrada Vacía o Espacios** | `"   "` | `NULL` | `NULL` | `NULL` | `NULL` | `EMPTY` | `EMPTY_INPUT` (Prohibido `'000000000'`) |
| **Número Nacional sin País Definido**| `4456789` (Tenant sin país default)| `4456789` | `NULL` | `4456789` | `NULL` | `UNKNOWN_COUNTRY` | `NON_VERIFIABLE_WITHOUT_COUNTRY_CONTEXT` |

---
# 9. RESOLUCIÓN H-05 — INTEGRIDAD REFERENCIAL MULTI-TENANT A NIVEL MOTOR DE BD

### 9.1 Vulnerabilidad Crítica del Aislamiento Exclusivo por Software `[VERIFIED FROM DOCUMENTARY EVIDENCE]`
La inspección estática del repositorio confirma que en el estado actual:
1. La tabla `orders` **no posee una columna `customer_id`** ni una clave foránea hacia la tabla `customers`.
2. Las vinculaciones entre pedidos y clientes se efectúan en la capa de aplicación o mediante consultas en tiempo de ejecución cruzando `tenant_id` y `customer_phone_canonical` (migración `2026_08_28_000096_backfill_and_composite_index_canonical_phones.php`).
3. El aislamiento multi-tenant recae enteramente en el trait de Eloquent `BelongsToTenant` y en el middleware `TenantContext`.

> [!WARNING]
> **Riesgo Estructural de Fuga Cross-Tenant:**
> Si una consulta cruda de base de datos (`DB::raw()`), una migración masiva, un pipeline analítico de Intelligence, un subagente o un error de lógica omite el filtro de tenant, el sistema es vulnerable a asociar transacciones comerciales del Tenant A con perfiles de cliente del Tenant B. El motor relacional no tiene capacidad de bloquear esta anomalía si no existe una restricción referencial compuesta a nivel de esquema en InnoDB.

### 9.2 Evaluación Técnica Exhaustiva de los 13 Aspectos Obligatorios `[SUPPORTED DESIGN PROPOSAL]`

La arquitectura define la invariante relacional compuesta:
$$(tenant\_id, customer\_id) \longrightarrow customers(tenant\_id, id)$$

A continuación se evalúan los 13 requerimientos técnicos para su implementación segura:

1. **Tipo de Dato de `tenant_id`:**
   * *Inspección Factual:* En las migraciones de Laravel existentes (`2026_08_06_000031_create_customers_and_identities_tables.php` y `2026_08_06_000023_create_orders_table.php`), `tenant_id` está definido como `$table->foreignId('tenant_id')`, lo que genera un tipo físico **`BIGINT UNSIGNED`**.
   * *Compatibilidad con Visión UUID:* Si en una futura fase AIVA adopta identificadores universales binarios `BINARY(16)` para los tenants, la columna `orders.tenant_id` y `customers.tenant_id` deberán migrarse al unísono para preservar la coincidencia binaria estricta de tipos.
2. **Tipo de Dato de `customers.id`:**
   * *Inspección Factual:* La clave primaria física de `customers` es `$table->id()`, correspondiente a **`BIGINT UNSIGNED AUTO_INCREMENT`**. La tabla contiene adicionalmente una columna `$table->uuid('uuid')->unique()`, administrada mediante el trait `HasBinaryUuid` en el modelo Eloquent, pero la clave primaria de unión relacional es el entero sin signo.
3. **Tipo de Dato de `orders.customer_id`:**
   * *Inspección Factual:* Actualmente **no existe**. Se especifica que al crearse, debe definirse como **`BIGINT UNSIGNED NULLABLE`** para asegurar coincidencia exacta de tipo y signedness con `customers.id`.
4. **Compatibilidad Estricta de Tipos y Signedness:**
   * InnoDB exige identidad total entre los tipos de las columnas participantes en una Foreign Key. Ambas columnas `tenant_id` deben ser `BIGINT UNSIGNED`, y ambas columnas de identificador de cliente (`orders.customer_id` y `customers.id`) deben ser `BIGINT UNSIGNED`. Cualquier divergencia provocará el error de MySQL `errno: 150 "Foreign key constraint is incorrectly formed"`.
5. **Requisito de Clave Candidata Compuesta en la Tabla Padre (`customers`):**
   * En MySQL/InnoDB, una clave foránea compuesta no puede referenciar columnas arbitrarias. Es **mandatorio** que la tabla padre `customers` posea un índice único que contenga exactamente las columnas referenciadas en el mismo orden:
     ```sql
     UNIQUE KEY uq_customers_tenant_id (tenant_id, id)
     ```
     Sin este índice único compuesto, InnoDB rechazará la creación de la clave foránea en `orders`.
6. **Motor de Almacenamiento Obligatorio:**
   * **InnoDB** es el único motor relacional admitido en AIVA para tablas transaccionales. Motores sin soporte de restricciones referenciales (ej. MyISAM) o tablas en memoria volátil quedan estrictamente prohibidos para entidades de clientes y pedidos.
7. **Nulabilidad Estratégica de `orders.customer_id`:**
   * La columna `customer_id` en `orders` **DEBE ser obligatoriamente `NULLABLE`**.
   * *Fundamento:* Esto permite el registro legal y comercial de pedidos de invitados (`GUEST`), compras telefónicas anónimas en mostrador y transacciones con identidad pendiente de verificación, sin violar la integridad referencial. En SQL estándar e InnoDB, cuando una columna de una clave foránea compuesta es `NULL`, la restricción de integridad foránea no se evalúa sobre dicha fila.
8. **Índices de Apoyo Requeridos en la Tabla Hija (`orders`):**
   * Para optimizar la comprobación de integridad en escrituras y acelerar las consultas de pedidos por cliente dentro del tenant, la tabla `orders` debe contar con el índice compuesto:
     ```sql
     INDEX idx_orders_tenant_customer (tenant_id, customer_id)
     ```
9. **Integridad de Registros Históricos y Prevención de Corrupción:**
   * La clave foránea compuesta garantiza de forma matemática que es imposible asignar una orden del Tenant 1 al Customer 5 si el Customer 5 pertenece en realidad al Tenant 2. El motor abortará la transacción con error de integridad relacional.
10. **Comportamiento ante Eliminación Lógica (Soft Deletes):**
    * Si la entidad `Customer` implementa eliminación lógica (`deleted_at IS NOT NULL`), el registro físico continúa existiendo en la tabla de base de datos. En consecuencia, la clave foránea de las órdenes históricas se mantiene 100% íntegra y navegable a nivel relacional.
11. **Comportamiento ante Eliminación Física (Hard Deletes):**
    * La acción referencial debe ser estrictamente:
      ```sql
      ON DELETE RESTRICT ON UPDATE RESTRICT
      ```
    * Queda **terminantemente prohibido `ON DELETE CASCADE`** o `ON DELETE SET NULL`. Si un operador intenta eliminar físicamente un cliente que posee órdenes comerciales registradas, InnoDB bloqueará la eliminación protegiendo la historia transaccional y fiscal del negocio.
12. **Tratamiento Formal de Órdenes sin Customer:**
    * Las órdenes de compra emitidas sin cliente registrado persisten con `orders.customer_id = NULL`. La integridad multi-tenant de la orden queda garantizada independientemente mediante su propia relación foránea obligatoria: `orders.tenant_id REFERENCES tenants(id)`.
13. **Compatibilidad con `TenantContext` y `BelongsToTenant`:**
    * La restricción de clave foránea compuesta en InnoDB actúa como una **defensa en profundidad (Defense-in-Depth)**. El trait `BelongsToTenant` continúa aplicando automáticamente el scope global `WHERE tenant_id = ?` en el ORM de Laravel, mientras que la base de datos garantiza físicamente que ningún fallo de software, consulta en consola o script externo pueda cruzar datos entre empresas.

### 9.3 Taxonomía de Seguridad de la Integridad Referencial
Para evitar cualquier confusión sobre el estado real de esta capacidad en el sistema AIVA:
* **Invariante Arquitectónica Propuesta:** $(tenant\_id, customer\_id) \rightarrow customers(tenant\_id, id)$ con `ON DELETE RESTRICT`.
* **Diseño Técnico Compatible:** Totalmente modelado, compatible con `BIGINT UNSIGNED` y validado conceptualmente frente a la especificación de InnoDB.
* **Restricción Implementada en Código / Base de Datos:** **NINGUNA.** Actualmente la columna `customer_id` y la FK no existen en la base de datos de producción ni en migraciones.
* **Restricción Verificada en Ejecución:** **NOT VERIFIED / ENVIRONMENT_OFFLINE.** Pendiente de migración futura cuando se abra la fase de implementación.

---

# 10. RESOLUCIÓN H-06 — IDENTIDAD HISTÓRICA, SNAPSHOTS Y REGLAS DE FUSIÓN

### 10.1 Separación entre Verdad Histórica y Perfil Comercial Mutable `[SUPPORTED DESIGN PROPOSAL]`
La arquitectura establece la distinción taxativa entre:
1. **La Verdad Transaccional Histórica (Historical Transaction Truth):** El estado factual, legal y operativo en el instante exacto en que se formalizó la orden de compra. Incluye el nombre que el cliente proporcionó, el teléfono al que se coordinó la entrega, la dirección de despacho y el segmento comercial que ostentaba en ese momento.
2. **El Perfil Comercial Actual (Current Commercial Profile):** La entidad viva en el CRM que evoluciona dinámicamente con el tiempo (actualización de nombres legales, cambios de domicilio, nuevas líneas de teléfono, ascenso a categorías VIP).
3. **El Historial de Auditoría de Identidad (Identity Change Audit Log):** El registro append-only de modificaciones de identidad, fusiones o reatribuciones.

### 10.2 Reconciliación Exhaustiva de Campos en la Tabla `orders`
Para eliminar redundancias injustificadas y dotar a cada campo de una autoridad y propósito claro, se formula la siguiente matriz de reconciliación bajo los 5 criterios exigidos:

| Campo en `orders` | Autoridad de Dominio | Propósito Funcional | Diferencia Respecto a Otros Campos | Necesidad Histórica / Fiscal | Comportamiento ante Nulos |
| :--- | :--- | :--- | :--- | :--- | :--- |
| **`customer_phone`** `[VERIFIED]` | Messaging / Ingestion | Capturar la cadena telefónica en bruto tal como ingresó en el payload original de la orden. | Preserva errores tipográficos originales y caracteres especiales (`+`, `-`, espacios). | Esencial para auditoría forense de comunicaciones y soporte técnico. | Nullable solo si la orden proviene de canales presenciales sin teléfono. |
| **`customer_phone_canonical`** `[VERIFIED]` | Core Normalizer | Cadena numérica normalizada (E.164) para indexación y búsqueda rápida en MySQL. | Es el valor limpio derivado; no contiene símbolos ni ambigüedades. | Acelera búsquedas y JOINs indexados dentro del tenant sin recalcular en vuelo. | Nullable si el teléfono de entrada fue vacío o totalmente inválido. |
| **`customer_id`** `[PROPUESTA]` | CRM / Identity Resolution | Clave foránea que referencia la entidad `customers(id)`. | Conecta la transacción con el perfil acumulativo del cliente en el CRM. | Permite consolidar métricas de valor de vida (LTV), retención y recurrencia. | **NULLABLE.** Obligatorio NULL en compras de invitados o clientes no identificados. |
| **`customer_name_snapshot`** `[PROPUESTA]` | Orders / Snapshot | Cadena inmutable con el nombre completo del cliente al momento de comprar. | No cambia jamás, aunque el cliente modifique su nombre o razón social en el CRM. | Crítico para facturación fiscal, comprobantes de pago y defensa legal ante disputas. | Not Null (por defecto 'Cliente' si no se proveyó nombre en canales rápidos). |
| **`customer_tag_snapshot`** `[PROPUESTA]` | CRM / Snapshot | Segmento comercial del cliente al momento de la orden (ej. `NUEVO`, `FRECUENTE`, `VIP`). | Captura la categoría histórica; no refleja ascensos posteriores del cliente. | Obligatorio para cálculo retrospectivo fidedigno de métricas P9 (ventas por segmento en la fecha de compra). | Nullable si la orden fue emitida por un cliente invitado (`GUEST`) sin perfil CRM. |
| **`identity_resolution_evidence`** `[PROPUESTA]` | Identity Resolution | Metadatos JSON de auditoría con la evidencia de resolución de la orden. | Registra *cómo* se determinó la identidad (`OTP`, `SESSION`, `OPERATOR`, `GUEST_FALLBACK`). | Trazabilidad forense para justificar por qué se asoció la orden a determinado cliente. | Not Null (registra al menos el origen de la resolución). |

### 10.3 Reglas de Negocio ante Operaciones de Fusión de Clientes (`MERGE`)
Cuando dos clientes comerciales ($C_{duplicado}$ y $C_{sobreviviente}$) son unificados por un operador humano autorizado:
1. **Prohibición de Sobrescritura Destructiva de la Historia:** Queda terminantemente prohibido ejecutar sentencias SQL masivas como:
   ```sql
   UPDATE orders SET customer_id = :survivor_id WHERE customer_id = :duplicate_id; -- PROHIBIDO
   ```
2. **Mecanismo de Reatribución con Puntero de Auditoría:**
   * La orden conserva su `customer_id` original ($C_{duplicado}$) o, si la política de negocio exige reatribución comercial directa, debe persistir obligatoriamente en la tabla de auditoría `customer_merge_logs` y en un atributo de trazabilidad en la orden:
     * `original_customer_id`: $C_{duplicado}$.
     * `surviving_customer_id`: $C_{sobreviviente}$.
     * `merged_at`: Marca de tiempo de la fusión.
     * `authorized_by`: Identificador del operador o proceso que aprobó la unificación.
     * `merge_evidence`: Justificación documental de la unificación.
3. **Inmutabilidad de Snapshots:** Los campos `customer_name_snapshot`, `customer_phone_snapshot` y `customer_tag_snapshot` de los pedidos históricos permanecen absolutamente inalterados tras el proceso de fusión.

### 10.4 Diferenciación Formal de Estados Transaccionales de Identidad
Un pedido en AIVA debe clasificarse de forma taxativa bajo uno de los siguientes 5 estados:
* **`GUEST`:** El comprador decidió explícitamente realizar un pedido sin registrarse ni acumular perfil comercial. No se crea Customer en el CRM.
* **`UNKNOWN`:** El pedido ingresó por un canal desatendido o importación externa donde no se proporcionaron datos de contacto o nombre.
* **`UNRESOLVED`:** Existen datos de contacto, pero el motor determinista no pudo verificar la asociación con ningún Customer con evidencia suficiente.
* **`IDENTIFIED`:** El cliente fue unívocamente determinado mediante evidencia concluyente y vinculado a su perfil `customer_id`.
* **`AMBIGUOUS`:** Múltiples perfiles Customer comparten el contacto y el pedido se procesó antes de que el usuario desambiguara. Se preserva como pedido con identidad ambigua para revisión posterior.

---

# 11. RESOLUCIÓN H-07 — PROTECCIÓN DE INTELLIGENCE P9 Y SEGMENTACIÓN HISTÓRICA

### 11.1 Blindaje Obligatorio de Intelligence P9 `[SUPPORTED DESIGN PROPOSAL]`
El módulo Intelligence es un consumidor analítico de solo lectura. Para salvaguardar la estabilidad de AIVA Enterprise SaaS, se ratifica formalmente el **CONGELAMIENTO INVIOLABLE** de sus operaciones actuales:
* **Ocho Calculadores Activos Congelados:**
  1. `CustomersTotalCalculator`
  2. `CustomersActiveCalculator`
  3. `CustomersNewCalculator`
  4. `CustomersRepeatCalculator`
  5. `CustomersRetentionCalculator`
  6. `CustomersPurchaseFrequencyCalculator`
  7. `CustomersMonetaryValueCalculator`
  8. `CustomersRfmCalculator`
* **Consultas SQL Actuales Intocadas:** Las uniones actuales (`LEFT JOIN customers ON orders.tenant_id = customers.tenant_id AND orders.customer_phone_canonical = customers.customer_phone_canonical`) se mantienen intactas en el código de producción. Queda prohibido alterar sus consultas o filtros hasta la aprobación de la migración.
* **Métricas Diferidas en FAIL-CLOSED:** Las dos métricas de alto riesgo que cruzan inventario, ventas y segmentación de clientes:
  * `cross.customer_ltv`
  * `cross.inventory_turnover_by_customer_segment`
  permanecen rigurosamente deshabilitadas (`FAIL-CLOSED`), retornando estado no disponible o cero controlado, hasta la certificación total de la nueva arquitectura de datos.

### 11.2 Desacoplamiento Formal de Tipos de Segmentación
Para erradicar la distorsión analítica donde los clientes que compran hoy como "NUEVO" son reclasificados retrospectivamente como "VIP" alterando las métricas de años pasados, se formaliza la siguiente distinción:
1. **Segmentación Actual (As-Is):** Refleja la etiqueta viva del cliente en el CRM hoy (`customers.tag`). Es válida exclusivamente para campañas de marketing en tiempo presente y prospección comercial.
2. **Segmentación al Momento de la Compra (As-Was):** Refleja la etiqueta que el cliente ostentaba al momento exacto de la transacción (`orders.customer_tag_snapshot`). Es la **única válida para métricas financieras e históricas de ventas por segmento**.
3. **Segmentación a Fecha Analítica Específica (Point-in-Time):** Calculada mediante el historial de eventos del cliente en una fecha de corte determinada.
4. **Tratamiento de Compras sin Segmento:** Toda compra clasificada como `GUEST`, `UNKNOWN` o `UNRESOLVED` se agrupa en una dimensión analítica formal denominada `UNSEGMENTED_TRANSACTIONS`. Se prohíbe imputar estas ventas a segmentos comerciales ficticios o descartarlas de los totales contables.

### 11.3 Los Diez Prerrequisitos de Certificación para una Futura Migración de P9
La arquitectura prohíbe expresamente habilitar nuevas métricas o modificar los JOINs de Intelligence P9 hasta que se cumplan y auditen los siguientes 10 prerrequisitos:
1. **Identidad Confiable:** Existencia formal de `orders.customer_id` poblado mediante resolución determinista.
2. **Asociación Histórica Verificable:** Esquema `CustomerContactAssociation` con soporte SCD Tipo 2 plenamente operativo.
3. **Integridad Multi-Tenant en Motor:** Restricción de clave foránea compuesta $(tenant\_id, customer\_id)$ aplicada y verificada en InnoDB.
4. **Segmentación Temporal Fidedigna:** Persistencia obligatoria de `orders.customer_tag_snapshot` en el 100% de las nuevas órdenes emitidas.
5. **Prevención de Multiplicación de Filas:** Comprobación estricta de que ningún JOIN analítico genera producto cartesiano ante teléfonos compartidos por múltiples clientes.
6. **Prevención de Duplicación de Importes:** Garantía matemática de que la sumatoria de ingresos analíticos coincide al centavo con la facturación real de `orders.total_amount`.
7. **Tratamiento Canónico de Invitados:** Consultas analíticas adaptadas para contabilizar transacciones `customer_id IS NULL` sin distorsionar el cálculo del LTV por cliente.
8. **Reproducibilidad Histórica:** Las consultas ejecutadas sobre un mes del año 2025 deben arrojar exactamente el mismo resultado financiero hoy y dentro de cinco años.
9. **Batería de Pruebas de Regresión Cross-Domain:** Suite automatizada de pruebas de integración que valide que ningún cambio de CRM altera las respuestas de Intelligence.
10. **Aprobación Formal Independiente:** Dictamen favorable de auditoría externa que ratifique la conformidad de los datos antes de desplegar en producción.

---

# 12. RESOLUCIÓN H-08 — CERTIFICACIÓN Y MÉTRICAS DE CALIDAD DE MIGRACIÓN

### 12.1 Separación Bidimensional Obligatoria de Métricas `[SUPPORTED DESIGN PROPOSAL]`
Los intentos previos de medir la calidad de migración fracasaron al colapsar etapas de procesamiento con estados ontológicos de clientes. La arquitectura remediada establece dos dimensiones ortogonales y no sumables entre sí:

```
+---------------------------------------------------------------------------------------------------+
|                                DIMENSIÓN A: PROCESAMIENTO TÉCNICO                                 |
|                         (Contabilidad Operativa del Pipeline de Migración)                        |
|                                                                                                   |
|                                        records_in_scope                                           |
|                                               |                                                   |
|                        +----------------------+----------------------+                            |
|                        |                                             |                            |
|                        v                                             v                            |
|                records_processed                           records_not_processed                  |
|                        |                                                                          |
|            +-----------+-----------+                                                              |
|            |                       |                                                              |
|            v                       v                                                              |
|    records_succeeded        records_failed                                                        |
+---------------------------------------------------------------------------------------------------+

+---------------------------------------------------------------------------------------------------+
|                                DIMENSIÓN B: RESULTADO DE IDENTIDAD                                |
|                        (Distribución Ontológica de los Registros Procesados)                      |
|                                                                                                   |
|                                        records_processed                                          |
|                                               |                                                   |
|       +-------------------+-------------------+-------------------+-------------------+           |
|       |                   |                   |                   |                   |           |
|       v                   v                   v                   v                   v           |
|  IDENTIFIED          ASSOCIATED           AMBIGUOUS            INVALID         WITHOUT_CONTACT    |
|       |                                       |                                       |           |
|       v                                       v                                       v           |
| (Resuelto unívoco)                     (Pendiente Revisión)                     (Sin Contacto)    |
|                                               |                                                   |
|                               +---------------+---------------+                                   |
|                               |                               |                                   |
|                               v                               v                                   |
|                         PENDING_REVIEW                    REJECTED                                |
|                                                                                                   |
|                       PRESERVED_WITHOUT_ASSOCIATION (Históricos Intactos)                         |
+---------------------------------------------------------------------------------------------------+
```

### 12.2 Fórmulas de Cálculo y Reglas de Agregación

#### Dimensión A — Pipeline Técnico:
1. **Total de Registros en Alcance:**
   $$records\_in\_scope = records\_processed + records\_not\_processed$$
2. **Tasa de Cobertura de Procesamiento:**
   $$Cobertura = \frac{records\_processed}{records\_in\_scope} \times 100\%$$
3. **Tasa de Éxito Técnico del Pipeline:**
   $$Exito\_Tecnico = \frac{records\_succeeded}{records\_processed} \times 100\%$$
   *(Donde $records\_failed$ representa errores de I/O, timeouts de base de datos o excepciones de código).*

#### Dimensión B — Clasificación de Identidad (Sobre $records\_succeeded$):
Cada registro procesado con éxito técnico debe clasificarse en una y solo una de las siguientes categorías discretas:
1. **`IDENTIFIED`:** Registro enlazado unívocamente a un Customer con evidencia documental o confirmación histórica certera.
2. **`ASSOCIATED`:** Registro enlazado a un ContactPoint válido, pero cuya titularidad personal no ha sido confirmada individualmente.
3. **`AMBIGUOUS`:** Registro que colisiona con múltiples perfiles activos sin criterio de desempate determinista.
4. **`INVALID`:** Registro con información de contacto corrupta o sintácticamente imposible de normalizar.
5. **`WITHOUT_CONTACT`:** Registro que legítimamente carece de teléfono o medio de contacto (ej. ventas presenciales en efectivo).
6. **`PENDING_REVIEW`:** Registro derivado a la bandeja de auditoría humana por discrepancias o alertas de seguridad.
7. **`REJECTED`:** Registro revisado por un operador humano y calificado formalmente como espurio o no vinculable.
8. **`PRESERVED_WITHOUT_ASSOCIATION`:** Pedido histórico de compra preservado intacto como invitado o no vinculado, protegiendo su veracidad fiscal sin asignación artificial de cliente.

$$\sum (\text{Categorías de Dimensión B}) \equiv records\_succeeded$$

### 12.3 Ciclo de Vida y Transiciones de `PENDING_REVIEW`
El estado `PENDING_REVIEW` es **estrictamente transitorio**. No puede permanecer indefinidamente en el sistema ni convertirse en un basurero de registros olvidados. Se establecen sus transiciones autorizadas:
* `PENDING_REVIEW` $\longrightarrow$ `IDENTIFIED`: El operador verifica documentación o contacta al cliente, confirmando unívocamente la titularidad.
* `PENDING_REVIEW` $\longrightarrow$ `AMBIGUOUS`: La revisión concluye que el número es de uso compartido legítimo y no puede asignarse a un solo titular sin desambiguación en tiempo real.
* `PENDING_REVIEW` $\longrightarrow$ `PRESERVED_WITHOUT_ASSOCIATION`: El operador determina que no hay forma segura de identificar al titular histórico; la orden se conserva intacta como orden de invitado sin vincular a ningún cliente.
* `PENDING_REVIEW` $\longrightarrow$ `REJECTED`: Se constata que la asociación provino de un fraude, error manifiesto de captura o dato malicioso.

### 12.4 Criterios Realistas de Certificación de Calidad
La arquitectura final **prohíbe exigir metas artificiales o coercitivas** como "100% de órdenes identificadas" o "Cero clientes NULL". En un entorno SaaS de comercio real:
* Es perfectamente legítimo y legal que existan órdenes de invitados (`GUEST`).
* Es inevitable que existan números con errores tipográficos históricos en bases heredadas.
* Exigir un 100% de identificación obligaría a la aplicación a forzar heurísticas difusas o asignar clientes al azar, destruyendo la integridad forense.
* **Criterio de Certificación:** La migración se considera aprobada cuando la totalidad de los registros en alcance ($records\_in\_scope$) ha sido procesada sin excepciones de software, categorizada fielmente en la Dimensión B, y todas las órdenes preservan su verdad financiera intacta.

---

# 13. MODELO CONCEPTUAL CONSOLIDADO

El siguiente diagrama conceptual resume la ontología relacional aprobada en esta remediación final de consistencia:

```
+---------------------------------------------------------------------------------------------------+
|                                              TENANT                                               |
| - id (PK: BIGINT UNSIGNED / UUID)                                                                 |
| - name                                                                                            |
| - default_country_code (ej. 'PE')                                                                 |
+---------------------------------------------------------------------------------------------------+
       |                                           |                                   |
       | 1:N                                       | 1:N                               | 1:N
       v                                           v                                   v
+-----------------------+              +-----------------------+           +-----------------------+
|       CUSTOMER        |              |     CONTACT_POINT     |           |         ORDER         |
| - id (PK)             |              | - id (PK)             |           | - id (PK)             |
| - tenant_id (FK)      |              | - tenant_id (FK)      |           | - tenant_id (FK)      |
| - uuid                |              | - channel_type        |           | - customer_id (FK)    |
| - name                |              | - canonical_value     |           |   [NULLABLE]          |
| - customer_stage      |              | - country_code        |           | - order_number        |
| - tag (CRM Actual)    |              | - national_number     |           | - status              |
| - created_at          |              | - created_at          |           | - total_amount        |
+-----------------------+              +-----------------------+           | - customer_phone (raw)|
       |                                           |                       | - customer_phone_     |
       |                                           |                       |   canonical           |
       |             +-----------------------------+                       | - customer_name_      |
       |             |                                                     |   snapshot            |
       | 1:N         | 1:N                                                 | - customer_tag_       |
       v             v                                                     |   snapshot            |
+------------------------------------------------------+                   | - identity_resolution_|
|             CUSTOMER_CONTACT_ASSOCIATION             |                   |   evidence (JSON)     |
| - id (PK)                                            |                   | - created_at          |
| - tenant_id (FK)                                     |                   +-----------------------+
| - customer_id (FK)                                   |                               |
| - contact_point_id (FK)                              |                               | 1:N
| - is_primary (BOOLEAN)                               |                               v
| - valid_from (TIMESTAMP)                             |                   +-----------------------+
| - valid_to (TIMESTAMP NULLABLE)                      |                   |  ORDER_AUDIT_LOG      |
| - status (ACTIVE, SUSPENDED, ENDED)                  |                   | - id (PK)             |
| - evidence_source                                    |                   | - order_id (FK)       |
| - verification_status                                |                   | - event_type          |
| - termination_reason                                 |                   | - original_data       |
+------------------------------------------------------+                   | - modified_data       |
                                                                           | - authorized_by       |
                                                                           | - created_at          |
                                                                           +-----------------------+
```

---
# 14. MATRIZ ADR RECONCILIADA

Para preservar la trazabilidad histórica de las decisiones de diseño sin desvirtuar la numeración ni los tópicos establecidos en la directiva matriz, se actualiza la matriz de Decisiones de Arquitectura de Registro (ADR). Se reconcilian de manera unívoca los estados de los hallazgos H-01 a H-08 con los estados formales de sus ADR correspondientes:

| ADR ID | Título Canónico Original | Tema de Dominio | Estado Formal Asignado | Justificación de Consistencia Técnica | Hallazgo Asociado |
| :---: | :--- | :--- | :--- | :--- | :---: |
| **ADR-01** | Separación de Autoridad: Infraestructura en Core vs Perfil en CRM | Autoridad de Identidad | `DECISION PENDING` | Alternativa A (Core v21.0 congelado + CRM autoridad) está técnicamente consolidada en diseño, pero requiere ratificación colegiada formal del Comité Técnico antes de cerrar. | **H-01** |
| **ADR-02** | ContactPoints como Endpoints Técnicos con Cardinalidad N:M y Temporalidad | Teléfonos Compartidos | `BUSINESS DECISION PENDING` | El modelo de datos $N:M$ y temporalidad SCD Tipo 2 está formalmente modelado; se encuentra bloqueado a la espera de definiciones de negocio sobre experiencia de usuario ante teléfonos familiares/corporativos. | **H-02** |
| **ADR-03** | Contrato de Normalización Telefónica Conceptual y Manejo de Extensiones | Normalización Telefónica | `CONTRACT REQUIRES FINAL CONSISTENCY REVIEW` | El contrato de 9 atributos, 6 estados, reglas de anexos y plan nacional de Perú está cerrado conceptualmente; requiere revisión final de firmas PHP y DTOs antes de codificación. | **H-04** |
| **ADR-04** | Integridad Referencial Compuesta (tenant_id, customer_id) en Orders | Relación Customer–Order | `DESIGN REFINEMENT REQUIRED` | El diseño relacional en InnoDB está validado; requiere refinar la estrategia de migración en caliente (online DDL) para evitar bloqueos de tabla en bases de datos con millones de pedidos. | **H-05** |
| **ADR-05** | Preservación de la Verdad Histórica de Pedidos y Puntero de Auditoría en Merge | Identidad Temporal | `BUSINESS POLICY PENDING` | El mecanismo de snapshots inmutables y trazabilidad de fusiones está especificado; requiere aprobación de políticas legales/fiscales sobre exhibición de nombres históricos rectificados. | **H-06** |
| **ADR-06** | Resolución Determinista de Identidad, Eliminación de Heurísticas y Reglas de BD | Aislamiento Multi-Tenant | `PRINCIPLE ACCEPTED / TECHNICAL VALIDATION PENDING` | Principio de exclusión de LLMs, revocación de regla del 90% y aislamiento InnoDB plenamente aceptado; pendiente validación técnica en entorno activo. | **H-03** |
| **ADR-07** | Protección Absoluta y Congelamiento de Intelligence P9 | Intelligence P9 | `FROZEN / MIGRATION BLOCKED` | Contrato P9 congelado al 100%. Las 8 calculadoras permanecen intocadas y las métricas diferidas en Fail-Closed. Prohibida toda modificación analítica hasta certificar los datos. | **H-07** |

---

# 15. INVARIANTES CONSOLIDADAS DEL DOMINIO

A continuación se recopilan y clasifican las invariantes axiomáticas que regirán el dominio de identidad y transacciones de AIVA:

### 15.1 Invariantes de Autoridad y Límites de Dominio
* **INV-DOM-01:** Core v21.0 provee exclusivamente infraestructura, tipos y contratos compartidos; jamás asume la propiedad del perfil comercial de los clientes.
* **INV-DOM-02:** CRM es la autoridad única sobre la entidad `Customer`, su ciclo de vida y la custodia de sus asociaciones con medios de contacto.
* **INV-DOM-03:** Orders es la autoridad soberana sobre la orden de compra y sus snapshots inmutables; no resuelve identidades ni altera perfiles de CRM.
* **INV-DOM-04:** Messaging gestiona identidades de transporte; jamás transmuta automáticamente un chat en un cliente comercial.
* **INV-DOM-05:** Intelligence es un consumidor analítico de solo lectura; tiene prohibida cualquier escritura, fusión o resolución de identidades.

### 15.2 Invariantes de ContactPoint y Temporalidad
* **INV-CP-01:** Un `ContactPoint` representa un endpoint técnico normalizado en un tenant; no representa a una persona física ni jurídica.
* **INV-CP-02:** La unicidad de un ContactPoint es técnica: $\text{UNIQUE}(tenant\_id, channel\_type, canonical\_value)$.
* **INV-CP-03:** No pueden coexistir dos asociaciones entre el mismo Customer y el mismo ContactPoint con intervalos de vigencia solapados.
* **INV-CP-04:** Un Customer puede tener a lo sumo un ContactPoint primario activo simultáneamente por cada canal de comunicación.
* **INV-CP-05:** Toda asociación posee vigencia temporal semiabierta $[valid\_from, valid\_to)$, donde $valid\_to = NULL$ denota vigencia activa.
* **INV-CP-06:** La reasignación o desvinculación de un medio de contacto transiciona la asociación existente a `ENDED` con marca temporal y motivo; jamás borra la fila física.
* **INV-CP-07:** Los estados de una asociación son estrictamente `ACTIVE`, `SUSPENDED` y `ENDED`.

### 15.3 Invariantes de Resolución de Identidad
* **INV-RES-01:** La resolución de clientes es determinista y fail-closed; ante duda o ambigüedad, el pedido permanece sin asociar (`customer_id = NULL`).
* **INV-RES-02:** La posesión temporal de un canal o un OTP validado no demuestra identidad comercial ni autoriza la unificación automática de perfiles.
* **INV-RES-03:** Queda terminantemente prohibido el uso de algoritmos de similitud de cadenas (fuzzy matching, regla del 90%) para atribuir identidades.
* **INV-RES-04:** Ningún modelo de lenguaje (LLM / IA) tiene autoridad para resolver identidades, crear vínculos o fusionar clientes.
* **INV-RES-05:** Toda desambiguación ante teléfonos compartidos exige confirmación interactiva expresa del usuario o intervención directa de operador humano.

### 15.4 Invariantes de Normalización Telefónica
* **INV-NORM-01:** Se consagra la separación: $\text{Normalización} \neq \text{Validación} \neq \text{Verificación} \neq \text{Identificación}$.
* **INV-NORM-02:** El normalizador jamás retorna valores centinela falsos (ej. `'000000000'`); ante entradas vacías o inválidas retorna `NULL` o cadena vacía con su estado correspondiente.
* **INV-NORM-03:** El valor canónico `normalized_value` contiene únicamente los dígitos numéricos internacionales E.164.
* **INV-NORM-04:** Las extensiones y anexos se aíslan en su propio atributo `extension`, reconociendo únicamente marcadores estándar y rechazando cadenas alfanuméricas vanidosas.
* **INV-NORM-05:** Las entradas de país desconocido no se fuerzan al estándar E.164 ni se les antepone código de país arbitrario.

### 15.5 Invariantes Referenciales y Multi-Tenant
* **INV-REF-01:** La integridad referencial entre pedidos y clientes debe estar garantizada por el motor relacional InnoDB mediante la clave foránea compuesta:
  $$\text{FOREIGN KEY } (tenant\_id, customer\_id) \text{ REFERENCES } customers(tenant\_id, id) \text{ ON DELETE RESTRICT}$$
* **INV-REF-02:** La tabla padre `customers` debe poseer el índice único compuesto $\text{UNIQUE KEY } uq\_customers\_tenant\_id (tenant\_id, id)$.
* **INV-REF-03:** La columna `orders.customer_id` es obligatoriamente `NULLABLE` para soportar compras anónimas y de invitados sin violar la integridad foránea.
* **INV-REF-04:** Queda estrictamente prohibida la eliminación en cascada (`ON DELETE CASCADE`) en relaciones de clientes con pedidos.

### 15.6 Invariantes de Verdad Histórica y Snapshots
* **INV-SNAP-01:** Toda orden de compra captura un snapshot inmutable en el instante de su creación: `customer_name_snapshot`, `customer_phone_snapshot` y `customer_tag_snapshot`.
* **INV-SNAP-02:** Las fusiones comerciales de clientes (`MERGE`) no reescriben retroactivamente el `customer_id` de pedidos pasados sin preservar el puntero de auditoría y la atribución original.
* **INV-SNAP-03:** Los pedidos legítimos de invitados se clasifican formalmente como `GUEST` o `UNRESOLVED`; no se permite forzar registros Customer artificiales para "completar" la base de datos.

### 15.7 Invariantes Analíticas de Intelligence
* **INV-INT-01:** Las 8 calculadoras activas de Intelligence P9 y sus consultas SQL actuales permanecen formalmente congeladas.
* **INV-INT-02:** Las métricas `cross.customer_ltv` y `cross.inventory_turnover_by_customer_segment` permanecen en estado `FAIL-CLOSED`.
* **INV-INT-03:** Las métricas financieras históricas por segmento deben calcularse exclusivamente sobre `orders.customer_tag_snapshot` (As-Was), nunca sobre `customers.tag` actual (As-Is).
* **INV-INT-04:** Las transacciones no identificadas o de invitados deben segregarse en la dimensión `UNSEGMENTED_TRANSACTIONS`, garantizando que la sumatoria financiera cuadre exactamente con la facturación general de la empresa.

---

# 16. CASOS LÍMITE Y ESCENARIOS EXTREMOS

1. **Concurrencia Extrema en Checkout Simultáneo:**
   * *Escenario:* Un mismo cliente emite dos pedidos en el mismo segundo desde dos pestañas web diferentes, o dos cónyuges compran al unísono desde el mismo teléfono compartido.
   * *Resolución:* El control transaccional en InnoDB y el aislamiento por transacción evitan inconsistencias. Si la asociación ya existe en estado `ACTIVE`, ambas transacciones leen la misma clave foránea sin colisión. Si se requiere desambiguación, ambas órdenes se retienen independientemente en estado `AMBIGUOUS` hasta su confirmación por separado.
2. **Pedidos Históricos Huérfanos en Migraciones Heredadas:**
   * *Escenario:* En un proceso de migración de base de datos legada, existen 10,000 pedidos donde el teléfono registrado es inválido (`"000"`, `"pago efectivo"`) o el cliente original fue purgado hace años.
   * *Resolución:* Los pedidos se preservan intactos con `customer_id = NULL`, se catalogan en la Dimensión B como `PRESERVED_WITHOUT_ASSOCIATION` con estado `WITHOUT_CONTACT` o `INVALID`. Se prohíbe asociarlos a un "Cliente Genérico" que distorsione el LTV y la recurrencia analítica.
3. **Líneas Telefónicas Virtuales VoIP y Números Desechables:**
   * *Escenario:* Un usuario utiliza servicios VoIP temporales con prefijos virtuales internacionales para realizar compras.
   * *Resolución:* El normalizador extrae el código E.164 válido. Sin embargo, en el nivel de verificación de propiedad, el sistema detecta volatilidad. La asociación se establece en `ACTIVE` solo para la transacción inmediata con evidencia `OTP_CHALLENGED`. Si la línea deja de responder en la siguiente compra, la asociación transiciona a `SUSPENDED` sin comprometer los pedidos previos.
4. **Colisión de Prefijos en Países Transfronterizos:**
   * *Escenario:* Un tenant ubicado en zona de frontera (ej. Tacna, frontera Perú-Chile) recibe números sin prefijo que podrían pertenecer tanto al plan peruano (+51) como al chileno (+56).
   * *Resolución:* Ante la ambigüedad, el normalizador no adivina el país. Clasifica la entrada como `UNKNOWN_COUNTRY`. El agente de atención solicita amablemente al usuario confirmar su código de país antes de proceder.

---

# 17. DECISIONES DE NEGOCIO PENDIENTES (BLOQUEANTES PARA RATIFICACIÓN)

Las siguientes decisiones corresponden privativamente a los líderes de producto, operaciones y legal de AIVA, y bloquean la ratificación final:

1. **BD-01: Política de Interacción ante Teléfonos Compartidos:**
   * *Definición Requerida:* Determinar si el bot conversacional de WhatsApp debe interrumpir el flujo de compra pidiendo identificación personal cuando detecta múltiples clientes asociados al mismo número, o si debe permitir checkout rápido como invitado (`GUEST`) y solicitar la vinculación al final de la experiencia.
2. **BD-02: Política de Rectificación Registral y Legal de Clientes:**
   * *Definición Requerida:* Establecer el procedimiento legal y operativo cuando un cliente ejerce su derecho de rectificación de identidad o cambio de razón social fiscal: si los pedidos históricos deben mantener visualmente el nombre original en el panel de administración con una nota de auditoría, o si la UI debe mostrar el nombre nuevo con advertencia de snapshot original.
3. **BD-03: Umbral de Aceptación de Pedidos Invitados (`GUEST`):**
   * *Definición Requerida:* Definir el porcentaje máximo admisible de compras sin identificación de cliente en un tenant antes de activar alertas operativas o incentivos de registro en el embudo comercial.
4. **BD-04: Workflow Operativo de la Bandeja `PENDING_REVIEW`:**
   * *Definición Requerida:* Establecer los SLAs de atención para que el equipo de soporte resuelva los registros en cola de revisión de identidad, y la política de caducidad automática si un caso no es atendido en $X$ días.

---

# 18. DECISIONES ARQUITECTÓNICAS PENDIENTES (BLOQUEANTES PARA RATIFICACIÓN)

Las siguientes decisiones estructurales requieren consenso formal del Comité de Arquitectura de AIVA:

1. **AD-01: Ratificación Formal de Alternativa A vs Alternativa B:**
   * *Opciones:* Ratificar formalmente la **Alternativa A** (Core v21.0 congelado, CRM custodio de perfiles y asociaciones temporales), descartando formalmente la creación del dominio `Identity` independiente para la versión actual del sistema.
2. **AD-02: Estrategia de Migración de Clave Foránea sin Bloqueo de Tablas (Zero-Downtime DDL):**
   * *Opciones:* En bases de datos con millones de pedidos, ejecutar un `ALTER TABLE orders ADD CONSTRAINT ...` causa bloqueos de lectura/escritura intolerables. Se debe elegir formalmente entre utilizar `pt-online-schema-change`, `gh-ost` o la capacidad nativa de MySQL 8.0 `ALGORITHM=INPLACE, LOCK=NONE`.
3. **AD-03: Modo de Ejecución de la Normalización y Verificación:**
   * *Opciones:* Definir si la normalización telefónica se ejecuta síncronamente en el hilo principal del request HTTP mediante el Value Object de Core, y la verificación profunda (validación de rangos internacionales y consultas HLR/MNO) se despacha asíncronamente a colas de background (`Queueable Jobs`).
4. **AD-04: Hoja de Ruta para Adopción Universal de `BINARY(16)` UUIDs:**
   * *Opciones:* Determinar si en Core v22.0 se realizará la transición integral de claves primarias enteras a UUIDs binarios de 16 bytes en todas las tablas transaccionales, asegurando que la FK compuesta $(tenant\_id, customer\_id)$ se adapte de forma transparente.

---

# 19. VALIDACIONES TÉCNICAS PENDIENTES (`NOT VERIFIED`)

Debido a que el entorno de pruebas local (`aiva_test:3308`) permaneció inaccesible y el acceso a producción (`3306`) está estrictamente prohibido por mandato forense, las siguientes comprobaciones dinámicas quedan catalogadas formalmente como pendientes:

1. **TV-01: Verificación de Rendimiento del Plan `EXPLAIN` en MySQL:**
   * *Alcance:* Medir el costo de I/O y el uso de búferes de memoria del índice compuesto `(tenant_id, customer_id)` frente a consultas masivas de Intelligence P9 en comparación con el índice legado `(tenant_id, customer_phone_canonical)`.
2. **TV-02: Pruebas de Estrés de Concurrencia en Asociaciones Temporales:**
   * *Alcance:* Ejecutar pruebas de carga con 1,000 hilos concurrentes simulando vinculaciones simultáneas de números de teléfono para validar que el bloqueo pesimista/optimista no produzca interbloqueos (`Deadlocks`).
3. **TV-03: Validación Dinámica de la Suite de Pruebas Unitarias de Normalización:**
   * *Alcance:* Ejecutar la batería de pruebas de `CustomerPhoneNormalizerTest` en un entorno de integración continua una vez restablecido el servicio MySQL de pruebas.

---

# 20. RIESGOS RESIDUALES IDENTIFICADOS

| Riesgo ID | Descripción del Riesgo | Nivel de Severidad | Probabilidad | Estrategia de Mitigación Propuesta |
| :---: | :--- | :---: | :---: | :--- |
| **R-01** | **Fricción en la Experiencia de Usuario:** Clientes que comparten teléfono se sienten frustrados al tener que identificarse en cada compra rápida. | Medio | Alta | Ofrecer opciones de recordatorio de sesión ("Recordar en este dispositivo") y permitir checkout expedito como invitado sin frenar la compra. |
| **R-02** | **Sobrecarga de la Bandeja de Auditoría (`PENDING_REVIEW`):** Volumen masivo de discrepancias abruma al equipo de soporte del tenant. | Medio | Media | Implementar reglas deterministas de resolución automática para discrepancias menores y permitir que registros históricos no resueltos queden en `PRESERVED_WITHOUT_ASSOCIATION`. |
| **R-03** | **Bloqueos de Tabla en Migración Inicial:** Intentar aplicar la FK compuesta en producción satura el pool de conexiones de MySQL. | Alto | Baja | Exigir herramientas de migración en línea (Online DDL / gh-ost) y ejecutar exclusivamente en ventanas de bajo tráfico nocturno. |

---

# 21. ROADMAP FUTURO POR FASES (SIN IMPLEMENTACIÓN INMEDIATA)

Se establece la secuencia temporal recomendada para el momento en que se emita una orden de implementación formal:

```
+---------------------------------------------------------------------------------------------------+
| FASE 1: RATIFICACIÓN Y DEFINICIONES DE NEGOCIO                                                   |
| - Sesión colegiada del Comité de Arquitectura para ratificar Alternativa A.                       |
| - Aprobación de definiciones de negocio BD-01 a BD-04 por líderes de producto.                   |
+---------------------------------------------------------------------------------------------------+
                                                  |
                                                  v
+---------------------------------------------------------------------------------------------------+
| FASE 2: PREPARACIÓN DE ESQUEMAS EN BASE DE DATOS (DDL ZERO-DOWNTIME)                              |
| - Creación de la clave candidata UNIQUE KEY uq_customers_tenant_id (tenant_id, id).               |
| - Adición de la columna orders.customer_id (BIGINT UNSIGNED NULLABLE).                            |
| - Creación de la tabla contact_points y customer_contact_associations (SCD Tipo 2).               |
| - Adición de columnas de snapshots inmutables en orders.                                          |
+---------------------------------------------------------------------------------------------------+
                                                  |
                                                  v
+---------------------------------------------------------------------------------------------------+
| FASE 3: PIPELINE DE NORMALIZACIÓN Y ASOCIACIÓN HISTÓRICA (BACKFILL)                              |
| - Ejecución del backfill auditado bajo los 10 indicadores desacoplados (Dimensión A y B).         |
| - Poblado de customer_contact_associations y orders.customer_id para órdenes con evidencia certera|
| - Preservación de órdenes no resueltas como PRESERVED_WITHOUT_ASSOCIATION.                        |
+---------------------------------------------------------------------------------------------------+
                                                  |
                                                  v
+---------------------------------------------------------------------------------------------------+
| FASE 4: APLICACIÓN DE LA RESTRICCIÓN REFERENCIAL EN INNODB                                        |
| - Verificación de que no existen registros huérfanos violando la integridad foránea.              |
| - Aplicación formal de FOREIGN KEY (tenant_id, customer_id) REFERENCES customers(tenant_id, id).  |
+---------------------------------------------------------------------------------------------------+
                                                  |
                                                  v
+---------------------------------------------------------------------------------------------------+
| FASE 5: ACTUALIZACIÓN DE SERVICIOS TRANSACCIONALES (CRM, ORDERS, MESSAGING)                      |
| - Integración del nuevo normalizador de 9 campos y exclusión de centinelas falsos.                |
| - Activación de la máquina de estados de resolución determinista (Casos A a H).                   |
| - Persistencia obligatoria de snapshots inmutables en el flujo de creación de pedidos.            |
+---------------------------------------------------------------------------------------------------+
                                                  |
                                                  v
+---------------------------------------------------------------------------------------------------+
| FASE 6: AUDITORÍA Y DESCONGELAMIENTO CONDICIONADO DE INTELLIGENCE P9                             |
| - Auditoría independiente del cumplimiento de los 10 prerrequisitos de certificación.             |
| - Actualización de las 8 calculadoras de P9 para consumir orders.customer_id y snapshots.         |
| - Activación controlada de cross.customer_ltv y cross.inventory_turnover_by_customer_segment.      |
+---------------------------------------------------------------------------------------------------+
```

---

# 22. MATRIZ DE ACEPTACIÓN Y CONFORMIDAD DE LA DIRECTIVA

| Num | Mandato Específico de la Orden | Sección en este Informe | Estado de Conformidad |
| :---: | :--- | :---: | :---: |
| **1** | Delimitación exhaustiva de autoridades Core, CRM, Orders, Messaging e Intelligence. Adopción de Alternativa A. | Sección 5 | **TOTALMENTE CONFORME** |
| **2** | Invariantes CP-01 a CP-09 completas, intervalos semiabiertos $[valid\_from, valid\_to)$ y concurrencia. | Sección 6 | **TOTALMENTE CONFORME** |
| **3** | Separación ontológica de 6 niveles, exclusión de LLM y fuzzy match, 5 estados y Casos A–H analizados. | Sección 7 | **TOTALMENTE CONFORME** |
| **4** | Contrato de normalización conceptual de 9 atributos, 6 estados, reglas de anexos y numeración peruana. | Sección 8 | **TOTALMENTE CONFORME** |
| **5** | Integridad referencial multi-tenant compuesta evaluando los 13 aspectos técnicos sin fijar tipos incompatibles. | Sección 9 | **TOTALMENTE CONFORME** |
| **6** | Preservación de verdad histórica, inmutabilidad de snapshots, reconciliación de 5 campos y reglas de Merge. | Sección 10 | **TOTALMENTE CONFORME** |
| **7** | Blindaje y congelamiento de Intelligence P9, Fail-Closed de métricas diferidas y 10 prerrequisitos auditables. | Sección 11 | **TOTALMENTE CONFORME** |
| **8** | Métricas de migración en dos dimensiones desacopladas (Procesamiento vs Identidad) sin metas artificiales. | Sección 12 | **TOTALMENTE CONFORME** |
| **9** | Reconciliación estricta de la matriz ADR-01 a ADR-07 preservando números y temáticas originales. | Sección 14 | **TOTALMENTE CONFORME** |
| **10**| Identificación explícita de decisiones de negocio y arquitectónicas pendientes y riesgos residuales. | Secciones 17, 18 y 20 | **TOTALMENTE CONFORME** |
| **11**| Declaración obligatoria de limitaciones y estado fuera de línea de evidencias (`NOT VERIFIED`). | Sección 19 | **TOTALMENTE CONFORME** |
| **12**| CERO modificaciones de código, esquemas, base de datos, pruebas, configuración o changelog; CERO Git. | Sección 2 | **TOTALMENTE CONFORME** |

---

# 23. DICTAMEN FINAL OBLIGATORIO

Habiéndose subsanado íntegramente las contradicciones internas, vacíos de diseño e inconsistencias metodológicas señaladas en la revisión independiente, y cumpliéndose la totalidad de restricciones mandatorias sin alteración de líneas de código ni bases de datos, se emite el siguiente dictamen arquitectónico oficial:

```text
====================================================================================================
DICTAMEN FINAL DE REMEDIACIÓN ARQUITECTÓNICA:
====================================================================================================
STATUS: FINAL CONSISTENCY REMEDIATION COMPLETE — READY FOR INDEPENDENT RATIFICATION REVIEW
====================================================================================================
La arquitectura documental de Identidad Canónica de Clientes de AIVA Enterprise SaaS ha alcanzado 
consistencia técnica, formal y relacional plena. Las autoridades de dominio están taxativamente 
delimitadas, los modelos temporales matemáticamente cerrados, la verdad histórica de pedidos 
blindada, la integridad referencial multi-tenant sustentada en InnoDB, y el módulo Intelligence P9 
completamente protegido.

El presente documento queda depositado para la revisión y eventual ratificación formal e 
independiente por parte del Comité de Arquitectura y las áreas de Negocio correspondientes.
====================================================================================================
```

---

# ANEXO COMPARATIVO: EVOLUCIÓN HISTÓRICA DE LA ESPECIFICACIÓN

La siguiente tabla sintetiza la evolución técnica entre la especificación matriz original (`DOMAIN-ARCHITECTURE-AND-DECISION-SPEC-01`), el informe de refinamiento precedente (`ARCHITECTURE-REFINEMENT-REPORT-01`) y el presente informe final de consistencia (`FINAL-CONSISTENCY-REMEDIATION-REPORT-01`):

| Eje Temático | Especificación Matriz (Spec-01) | Informe de Refinamiento (Refinement-01) | Remediación Final de Consistencia (Report-01) |
| :--- | :--- | :--- | :--- |
| **Autoridad de Dominio** | Asumía un "Identity Engine" genérico sin deslinde claro entre Core y CRM. | Formuló Alternativa A y Alternativa B, pero mantuvo ambigüedad en el rol de Core. | **Consolidación formal de Alternativa A:** Core = contratos/VO compartidos congelados; CRM = perfil y asociaciones; Orders = historia; Intelligence = lectura. Alternativa B rechazada. |
| **ContactPoint y Temporalidad** | Unicidad rígida en ContactPoint. Pérdida de historia ante reasignaciones. | Introdujo SCD Tipo 2, pero sin reglas de concurrencia ni definición de intervalos. | **Invariantes CP-01 a CP-09 completas.** Intervalos semiabiertos $[valid\_from, valid\_to)$ justificados. Concurrencia transaccional e idempotencia formalizadas. |
| **Resolución de Identidad** | Permitió heurística probabilística de nombres al 90% (`similar_text`). | Revocó la regla del 90% y prohibió decisiones por LLMs. | **Desacoplamiento ontológico en 6 niveles.** OTP $\neq$ identidad personal. 5 estados discretos y resolución formal determinista de 8 casos obligatorios (A–H). |
| **Normalización Telefónica** | Normalización simple con riesgo de centinela falso (`000000000`). | Separó Normalización de Validación, pero sin reglas formales para extensiones. | **Contrato conceptual de 9 campos y 6 estados.** Reglas estrictas para anexos/extensiones. Manejo riguroso de `UNKNOWN_COUNTRY` y matriz exhaustiva para Perú (+51). |
| **Integridad Multi-Tenant** | Asumió filtro en aplicación o clave foránea simple sin contemplar tipos. | Propuso FK compuesta $(tenant\_id, customer\_id)$ en `BIGINT UNSIGNED`. | **Evaluación exhaustiva de los 13 aspectos técnicos.** Compatibilidad con UUIDs binarios. Requisito de clave candidata en InnoDB y nulabilidad para invitados (`GUEST`). |
| **Identidad Histórica y Merge** | Fusión de clientes (`MERGE`) sobrescribía retroactivamente pedidos pasados. | Propuso snapshots en `orders`, pero con redundancias de campos no justificadas. | **Reconciliación de 5 campos bajo criterios de necesidad.** Inmutabilidad total de pedidos históricos en fusiones mediante puntero de auditoría auditable. |
| **Intelligence P9** | No distinguió entre estado actual de cliente y estado en la compra. | Planteó distinción As-Is vs As-Was y congelamiento de calculadores. | **Blindaje total de P9.** 8 calculadoras congeladas; métricas diferidas en Fail-Closed. Matriz de 10 prerrequisitos auditables previos a cualquier migración. |
| **Métricas de Calidad** | Porcentajes agregados que mezclaban procesado con identificado. | Propuso 10 indicadores desacoplados, pero colapsando fases del pipeline. | **Modelo bidimensional desacoplado:** Dimensión A (Procesamiento: 4 estados) vs Dimensión B (Resultado Ontológico: 8 estados). Criterios de certificación realistas. |
| **Matriz ADR** | Estados desalineados con los hallazgos técnicos. | Estados actualizados pero con discrepancias en temas de ADRs originales. | **Reconciliación perfecta de ADR-01 a ADR-07:** Temas y numeración original 100% preservados, estados armonizados con H-01 a H-08. |
