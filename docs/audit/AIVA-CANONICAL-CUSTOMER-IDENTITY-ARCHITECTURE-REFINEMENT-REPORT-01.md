# AIVA ENTERPRISE SAAS
# INFORME DE REFINAMIENTO ARQUITECTÓNICO Y CIERRE DE INVARIANTES
## Identidad Canónica de Clientes, Contact Points, Asociaciones y Consistencia Histórica

**Documento ID:** `AIVA-CANONICAL-CUSTOMER-IDENTITY-ARCHITECTURE-REFINEMENT-REPORT-01`  
**Orden de Trabajo:** `AIVA-CANONICAL-CUSTOMER-IDENTITY-ARCHITECTURE-REFINEMENT-AND-INVARIANT-CLOSURE-01`  
**Documento Base:** `AIVA-CANONICAL-CUSTOMER-IDENTITY-DOMAIN-ARCHITECTURE-AND-DECISION-SPEC-01`  
**Modalidad:** `ARCHITECTURE REFINEMENT ONLY`  
**Clasificación:** `READ-ONLY / NO IMPLEMENTATION / NO CODE MODIFICATIONS`  
**Estado:** `REFINEMENT COMPLETE — READY FOR ARCHITECTURAL RATIFICATION REVIEW`  
**Fecha de Emisión:** 17 de Noviembre de 2026, 08:30:00 UTC-5  
**Ambiente:** LOCAL ÚNICAMENTE (`C:\xampp\htdocs\AIVA`)  
**PHP Autorizado:** `C:\xampp\php\php.exe` (PHP 8.2.12 / Laravel 11.55.1)  

---

## CONVENCIONES TAXONÓMICAS OBLIGATORIAS

En estricta conformidad con la directiva, cada sección, afirmación y especificación de este documento se categoriza explícitamente mediante una de las siguientes etiquetas:

- `[VERIFIED FROM DOCUMENTARY EVIDENCE]`: Hecho, estructura de datos, línea de código o comportamiento sustentado directamente en las fuentes documentales y de código locales inspeccionadas.
- `[SUPPORTED DESIGN PROPOSAL]`: Propuesta de refinamiento arquitectónico formalmente justificada en las deficiencias identificadas, compatible con contratos congelados pero no implementada.
- `[INFERENCE]`: Deducción técnica fundamentada a partir de los patrones documentados y el análisis dimensional del sistema.
- `[BUSINESS DECISION REQUIRED]`: Definición funcional, comercial o de producto que requiere aprobación formal de las partes interesadas antes de cualquier avance técnico.
- `[ARCHITECTURAL DECISION REQUIRED]`: Decisión estructural sobre límites de dominio, titularidad de datos o contratos base que requiere la ratificación del comité de arquitectura.
- `[NOT VERIFIED]`: Aspecto técnico o dinámico que no puede certificarse documentalmente en este ciclo por inaccesibilidad del entorno dinámico (`aiva_test`).
- `[BLOCKED]`: Verificación impedida por restricciones de seguridad o del entorno operativo.

---

# 1. RESUMEN EJECUTIVO

### 1.1 Objetivo del Refinamiento `[SUPPORTED DESIGN PROPOSAL]`
El presente informe ejecuta el mandato de revisión y refinamiento crítico sobre la especificación `AIVA-CANONICAL-CUSTOMER-IDENTITY-DOMAIN-ARCHITECTURE-AND-DECISION-SPEC-01`, con el fin de corregir las debilidades metodológicas detectadas, eliminar asunciones probabilísticas no fundamentadas, establecer invariantes temporales deterministas y blindar la integridad referencial multi-tenant sin alterar los contratos congelados de Core v21.0 ni Commerce v21.1.

### 1.2 Principales Correcciones y Refinamientos Introducidos `[SUPPORTED DESIGN PROPOSAL]`
1. **Eliminación del Criterio de Coincidencia de Nombres al 90% (H-03):** Se descarta y prohíbe de forma absoluta cualquier heurística probabilística o porcentaje de similitud para resolver o fusionar identidades. Se establece un modelo determinista fail-closed donde la ambigüedad solo se resuelve mediante confirmación explícita del cliente o revisión humana autorizada.
2. **Delimitación de Autoridad entre Core y CRM (H-01):** Se analiza y compara formalmente la Alternativa A (Core como infraestructura compartida, CRM como dueño del perfil) frente a la Alternativa B (Dominio Identity independiente). Se establece una matriz de autoridad sin ratificación automática prematura (`REQUIRES ARCHITECTURAL DECISION`).
3. **Formalización de ContactPoint y CustomerContactAssociation (H-02):** Se desacopla la unicidad del medio de contacto de la identidad del cliente. Se especifican invariantes temporales SCD Tipo 2 (`valid_from`, `valid_to`, `termination_reason`, `verification_source`) para modelar teléfonos compartidos, reasignaciones de líneas móviles y reciclaje de números por operadoras.
4. **Contrato Conceptual de Normalización Telefónica (H-04):** Se redefine el contrato distinguiendo estrictamente cuatro conceptos independientes: **Normalización $\neq$ Validación $\neq$ Verificación de Propiedad $\neq$ Identificación de Persona**. Se prohíbe el uso de identidades artificiales (`'000000000'`) y se especifican 6 estados canónicos.
5. **Integridad Referencial Multi-Tenant a Nivel DB (H-05):** Se formula la restricción referencial compuesta `FOREIGN KEY (tenant_id, customer_id) REFERENCES customers(tenant_id, id)` en la tabla `orders`, garantizando matemáticamente en el motor InnoDB la imposibilidad de contaminación cross-tenant, superando la fragilidad de depender exclusivamente de filtros en la aplicación.
6. **Separación de Identidad Actual vs Snapshots Históricos (H-06):** Se define formalmente la inmutabilidad de los datos de contacto y del segmento capturados en la cabecera de la orden al momento de la venta, impidiendo que cambios posteriores en el perfil del cliente reescriban la historia comercial.
7. **Congelamiento de Intelligence P9 y Fail-Closed en Métricas Diferidas (H-07):** Se ratifica que las 8 métricas P9 y sus JOINs permanecen estrictamente congelados. Las dos métricas diferidas (`cross.customer_ltv` y `cross.inventory_turnover_by_customer_segment`) permanecen en estado `FAIL-CLOSED`.
8. **Matriz de Certificación y Separación de Métricas de Migración (H-08):** Se definen 10 indicadores independientes para auditoría de migración, evitando la falacia de asumir que un registro procesado o normalizado equivale a una identidad verificada.
9. **Sinceramiento de Estados ADR:** Se actualizan los estados de las 7 Decisiones Arquitectónicas (ADR-01 a ADR-07) a estados rigurosos y honestos conforme a la directiva.

---

# 2. ALCANCE Y RESTRICCIONES CUMPLIDAS

`[VERIFIED FROM DOCUMENTARY EVIDENCE]`  
Durante la ejecución pericial se cumplieron estrictamente las restricciones no negociables:

- **CERO Comandos Git / CERO GitHub:** No se ejecutó `git status`, `git diff`, `git log` ni ninguna invocación de Git.
- **CERO Modificaciones de Código:** Ningún archivo PHP, migración, seeder ni configuración fue editado.
- **CERO Modificaciones de Base de Datos:** No se realizaron conexiones de escritura, ni sentencias DDL/DML, ni se intentó acceder al puerto de producción 3306.
- **CERO Ejecución de Pruebas:** Se mantuvo la prohibición de ejecutar PHPUnit o pruebas dinámicas.
- **Invarianza de Archivos Base:**  
  - `docs/audit/LOCAL_CHANGELOG.md` se mantuvo congelado e intacto (`49,561 bytes`, SHA-256 `bc545805...`).
  - La especificación original `docs/audit/AIVA-CANONICAL-CUSTOMER-IDENTITY-DOMAIN-ARCHITECTURE-AND-DECISION-SPEC-01.md` permaneció inalterada (`51,879 bytes`, SHA-256 `ec1f2c2c...`).

---

# 3. FUENTES DOCUMENTALES INSPECCIONADAS

`[VERIFIED FROM DOCUMENTARY EVIDENCE]`  
Se verificaron física y criptográficamente las fuentes documentales autorizadas en el repositorio local:

| Documento Fuente | Ubicación Relativa en Proyecto | Tamaño (Bytes) | Hash SHA-256 Verificado |
|---|---|---|---|
| **Doc-1: Spec Arquitectónica Original** | `docs/audit/AIVA-CANONICAL-CUSTOMER-IDENTITY-DOMAIN-ARCHITECTURE-AND-DECISION-SPEC-01.md` | 51,879 | `EC1F2C2CB48DAD4736B8B0679894EBE303D3C66B7F118308E74DDA6E1F4A2431` |
| **Doc-2: Verificación de Contradicciones** | `docs/audit/AIVA-CANONICAL-IDENTITY-CONTRADICTIONS-AND-EVIDENCE-VERIFICATION-REPORT-01.md` | 40,549 | `40C2BA3FC5D4D4E6F072720BB38DFD1D2D26D11F16C18D117CA9C69DB285050E` |
| **Doc-3: Auditoría Forense de Identidad** | `docs/audit/AIVA-CANONICAL-CUSTOMER-IDENTITY-AND-PHONE-INTEGRITY-AUDIT-REPORT-01.md` | 42,507 | `686417B6FB15593061F5CC571C5BBF154A3590A371189C7CCE37A0FCA32C17FE` |
| **Doc-4: Auditoría Cross-Domain P9** | `docs/audit/AIVA-CROSS-DOMAIN-INTEGRITY-INDEPENDENT-AUDIT-REPORT-01.md` | 27,524 | `85411ED555C4CC6187E85FAFBEC8FC89C307F265F9D1104D4428BFF5614F4196` |
| **Doc-5: Verificación de Hallazgos P9** | `docs/audit/AIVA-CROSS-DOMAIN-FINDINGS-VERIFICATION-REPORT-01.md` | 41,134 | `83C1F2712251196BD0A67C835A4C1EB594F67D2C097835BDCEDDBBA46696F5A7` |
| **Doc-6: Changelog Local Congelado** | `docs/audit/LOCAL_CHANGELOG.md` | 49,561 | `BC54580528DAC8D6C45498D3F51D91554402BFB7C32A8146E635330AD3883819` |

---

# 4. MATRIZ H-01 A H-08: TRATAMIENTO DE DEFICIENCIAS ARQUITECTÓNICAS

A continuación se resume el estado de tratamiento de los ocho problemas específicos señalados en la orden:

| ID | Área / Problema | Diagnóstico Crítico | Solución Refinada | Estado del Tratamiento |
|---|---|---|---|---|
| **H-01** | Autoridad de Identidad | Falta de delimitación entre Core v21.0 (congelado) y CRM. | Matriz comparativa Alternativa A vs B. Core provee contratos; CRM administra perfiles. | `TREATED — PENDING ARCHITECTURAL DECISION` |
| **H-02** | Contact Point y Unicidad | Unicidad técnica confundida con unicidad de cliente/persona. | Desacoplamiento de ContactPoint (`N:M`). Invariantes temporales SCD Tipo 2 para reasignaciones. | `TREATED — INVARIANTS DEFINED` |
| **H-03** | Resolución y Coincidencia | Criterio del 90% arbitrario y no calibrado. | Eliminación total del 90%. Política determinista fail-closed con intervención humana o explícita. | `TREATED — 90% RULE ELIMINATED` |
| **H-04** | Normalización Telefónica | Confusión entre normalizar, validar, verificar e identificar. | Contrato conceptual desacoplado con 6 estados y prohibición de `'000000000'`. | `TREATED — CONTRACT REFINED` |
| **H-05** | Integridad Multi-Tenant | Filtros de tenant confiados únicamente a la aplicación. | Especificación de FK compuesta `(tenant_id, customer_id)` garantizada por motor de BD. | `TREATED — COMPOSITE FK SPECIFIED` |
| **H-06** | Historial y Snapshots | Falta de autoridad definida para datos históricos de orden. | Inmutabilidad de snapshots en `orders`. Separación estricta de identidad actual vs histórica. | `TREATED — SNAPSHOT AUTHORITY DEFINED` |
| **H-07** | Intelligence P9 | Riesgo de atribuir ventas a segmentos incorrectos. | Separación entre segmento actual y segmento de compra. P9 permanece congelado y fail-closed. | `TREATED — P9 FROZEN AND PROTECTED` |
| **H-08** | Criterios de Certificación | Criterios anteriores confundían procesamiento con identificación. | 10 indicadores desacoplados y reglas de certificación por categoría y tenant. | `TREATED — 10 METRICS ESTABLISHED` |

---

# 5. H-01 — AUTORIDAD DE IDENTIDAD: CORE, CRM Y DOMINIOS

### 5.1 Planteamiento del Problema `[VERIFIED FROM DOCUMENTARY EVIDENCE]`
El contrato de Core v21.0 se encuentra en estado **congelado** (`FROZEN`). La existencia en `app/Modules/Core/Identity/PhoneNormalizer.php` de funciones de limpieza y formateo de cadenas telefónicas no confiere a Core la titularidad sobre el ciclo de vida de los clientes comerciales. Por otro lado, delegar completamente la identidad técnica al módulo CRM genera fricción cuando otros módulos transaccionales (Messaging, Orders) necesitan resolver contactos sin cargar la sobrecarga de un CRM completo.

### 5.2 Comparación Exhaustiva de Alternativas Arquitectónicas

```mermaid
flowchart TD
    subgraph Alternativa A: Core como Infraestructura Compartida
        CA_Core["Core v21.0 (Congelado)<br>• PhoneNormalizationContract<br>• NormalizedPhone ValueObject<br>• TenantContext & BelongsToTenant"]
        CA_CRM["CRM Domain<br>• Customer Profile (LTV, Tags)<br>• CustomerContactAssociation<br>• ContactPoint LifeCycle"]
        CA_Orders["Orders Domain<br>• Order Snapshot (Contacto Histórico)<br>• customer_id FK"]
        CA_Core --> CA_CRM
        CA_Core --> CA_Orders
    end

    subgraph Alternativa B: Dominio Identity Explícito Separado
        CB_Core["Core v21.0 -> v22.0<br>(Requiere RFC y Descongelamiento)"]
        CB_Id["Nuevo Dominio: Identity<br>• ContactPoints<br>• PhoneAuthority<br>• IdentityResolutionEngine"]
        CB_CRM["CRM Domain<br>• Solo Perfil Comercial"]
        CB_Orders["Orders Domain"]
        CB_Core --> CB_Id
        CB_Id --> CB_CRM
        CB_Id --> CB_Orders
    end
```

#### Alternativa A — Core como Infraestructura Compartida `[SUPPORTED DESIGN PROPOSAL]`
- **Descripción:** Core v21.0 permanece congelado. Core se limita a suministrar infraestructura técnica pura, contratos e interfaces abstractas, tipos de datos inmutables (Value Objects) y utilidades estáticas de normalización sintáctica. CRM conserva la autoridad total sobre el modelo de clientes, los perfiles comerciales, la gobernanza de las etiquetas y la administración de las asociaciones entre clientes y medios de contacto.
- **Ventajas:**  
  1. Cero impacto en el contrato congelado Core v21.0. No requiere proceso formal de descongelamiento ni versionado mayor.  
  2. Respeta la cohesión de CRM como dueño natural de la relación con el cliente.
- **Riesgos:** Requiere que CRM exponga servicios internos altamente eficientes y resilientes para que Orders y Messaging puedan consultar identidades sin acoplamiento excesivo.

#### Alternativa B — Dominio Identity Explícito `[SUPPORTED DESIGN PROPOSAL]`
- **Descripción:** Creación de un nuevo bounded context independiente denominado `Identity`, desacoplado de CRM y Core. Este módulo poseería las tablas `contact_points`, `identities`, `channels` y gobernaría la resolución de identidad de toda la plataforma.
- **Ventajas:** Separación conceptual perfecta entre "identidad técnica de contacto" y "perfil comercial de ventas".
- **Riesgos y Barreras:**  
  1. **Impacto en Contratos Congelados:** Exige modificar el contrato fundacional Core v21.0 para definir el nuevo módulo y registrar sus contratos en el contenedor central, requiriendo un procedimiento formal de descongelamiento y migración a Core v22.0.  
  2. Sobrecarga arquitectónica para el tamaño actual del sistema (mayor dispersión de dependencias).
- **Procedimiento Formal Requerido para Alternativa B:**  
  Si se eligiera la Alternativa B, se requeriría: (a) Publicación de RFC formal de arquitectura; (b) Aprobación unánime del comité técnico; (c) Descongelamiento controlado de Core v21.0; (d) Creación de suite de pruebas de compatibilidad hacia atrás; (e) Emisión de Core v22.0.

### 5.3 Matriz de Autoridad Refinada

| Entidad / Concepto | Propietario del Dato | Propietario de las Reglas | Consumidores Autorizados | Operaciones Permitidas | Operaciones Prohibidas | Dependencias |
|---|---|---|---|---|---|---|
| **Formato Canónico Telefónico** | Core Identity | Core Identity | CRM, Orders, Messaging | Normalizar sintácticamente, formatear E.164, validar longitud. | Crear clientes, alterar perfiles, inferir personas. | Ninguna |
| **Punto de Contacto (`ContactPoint`)** | CRM Domain | CRM Domain | Orders, Messaging, Core | Registrar medio de contacto, verificar token/OTP, marcar estado. | Asociar automáticamente clientes sin verificación. | Core (Normalizador) |
| **Perfil Comercial (`Customer`)** | CRM Domain | CRM Domain | Orders, Intelligence, AI | Crear perfil, actualizar tags, acumular LTV, desactivar perfil. | Fusionar sin aprobación humana, compartir entre tenants. | CRM |
| **Vínculo Contacto-Cliente (`Association`)** | CRM Domain | CRM Domain | Orders, Messaging | Vincular, desvincular, finalizar vigencia (`valid_to`), cambiar primary. | Sobrescribir asociaciones históricas cerradas. | CRM, ContactPoint |
| **Orden y Snapshot de Contacto** | Orders Domain | Orders Domain | Intelligence, Payments, Delivery | Crear orden, fijar snapshots de teléfono y tag, enlazar `customer_id`. | Modificar teléfono histórico tras emitirse la orden. | Orders, Customer (FK) |
| **Identidad Técnica de Canal** | Messaging | Messaging | CRM, Core | Recibir payload de canal, extraer ID técnico, mapear remitente. | Declarar identidad de persona, alterar estados de pedidos. | Messaging Providers |

**Dictamen H-01:** `REQUIRES ARCHITECTURAL DECISION`. Ambas alternativas quedan documentadas formalmente. Se recomienda la **Alternativa A** por preservar intacto el Core v21.0 congelado.

---

# 6. H-02 — CONTACT POINT Y UNICIDAD TEMPORAL

### 6.1 Definición Ontológica de Entidades `[SUPPORTED DESIGN PROPOSAL]`
1. **`ContactPoint`:** Representa un punto final de comunicación unívoco y normalizado (un número de teléfono específico bajo el estándar E.164 o una dirección de email) dentro del contexto de un tenant. No representa a una persona ni a una empresa.
2. **`CustomerContactAssociation`:** Representa la relación jurídica, comercial o fáctica entre un perfil de cliente (`Customer`) y un medio de comunicación (`ContactPoint`).

### 6.2 Respuestas a las Preguntas Fundamentales de Diseño
1. **¿Puede un mismo teléfono pertenecer a varios Customers?**  
   **SÍ.** En entornos comerciales reales (hogares, familias, líneas corporativas compartidas), múltiples clientes interactúan desde el mismo número. Forzar unicidad `1:1` corrompe los perfiles de usuario.
2. **¿Puede una asociación estar simultáneamente activa para varios Customers?**  
   **SÍ.** Un teléfono familiar puede estar vinculado activamente (`valid_to IS NULL`) tanto al perfil de "Juan" como al de "María". Cada uno conserva su historial y preferencias independientes.
3. **¿Cómo se representa una asociación histórica?**  
   Mediante marcas temporales UTC: `valid_from` (inicio) y `valid_to` (fin). Una asociación histórica cerrada (`valid_to IS NOT NULL`) es **inmutable**.
4. **¿Cómo se registra una reasignación de línea?**  
   Cuando un operador telefónico recicla una línea y ésta pasa a un nuevo titular:
   - Se localizan todas las asociaciones activas previas vinculadas a ese `ContactPoint` y se finalizan seteando `valid_to = now()` y `termination_reason = 'CARRIER_REASSIGNMENT'`.
   - Se crea una nueva asociación para el nuevo cliente con `valid_from = now()`, `valid_to = NULL`.
5. **¿Qué sucede con los pedidos emitidos durante la titularidad anterior?**  
   Las órdenes históricas conservan su `customer_id` original del titular previo. La reasignación de la línea telefónica **no altera ni transfiere los pedidos pasados**.

### 6.3 Modelo de Estados de la Asociación

```mermaid
stateDiagram-v2
    [*] --> PENDING_VERIFICATION : Creación / Detección
    PENDING_VERIFICATION --> ACTIVE : Verificación Exitosa / OTP / Inbound Autenticado
    PENDING_VERIFICATION --> REJECTED : Datos Inválidos / Rechazo Explícito
    ACTIVE --> SUSPENDED : Sospecha de Fraude / Conflicto
    SUSPENDED --> ACTIVE : Conflicto Aclarado
    ACTIVE --> TERMINATED : Reasignación / Baja / Desvinculación Voluntaria
    SUSPENDED --> TERMINATED : Fraude Confirmado / Pérdida de Línea
    TERMINATED --> [*]
```

### 6.4 Invariantes Temporales y Reglas de Integridad `[SUPPORTED DESIGN PROPOSAL]`
- **Invariante CP-01 (Unicidad Técnica del Medio):**  
  En la tabla `contact_points`, la unicidad reside exclusivamente en el valor canónico por tenant:  
  `UNIQUE KEY uq_contact_tenant_canonical (tenant_id, canonical_value)`.  
  Esto garantiza que el string canónico no se duplique en el catálogo técnico.
- **Invariante CP-02 (No Superposición de Asociaciones Primarias):**  
  Un `Customer` solo puede tener **un único** `ContactPoint` marcado como `is_primary = true` con `valid_to IS NULL` en cualquier instante de tiempo.
- **Invariante CP-03 (Consistencia Cronológica):**  
  Para toda fila de asociación: $\text{valid\_from} < \text{valid\_to}$ (cuando `valid_to` no es nulo).
- **Invariante CP-04 (Trazabilidad de Terminación):**  
  Si `valid_to` no es nulo, la columna `termination_reason` es **obligatoria** (Enum: `'USER_REQUEST'`, `'CARRIER_REASSIGNMENT'`, `'FRAUD_SUSPICION'`, `'ADMIN_MERGE'`).

---

# 7. H-03 — POLÍTICA DE RESOLUCIÓN DE IDENTIDAD (ELIMINACIÓN DEL CRITERIO 90%)

### 7.1 Directiva Obligatoria: Eliminación de Heurísticas Probabilísticas `[SUPPORTED DESIGN PROPOSAL]`
Se revoca y prohíbe de forma terminante la propuesta del informe original de utilizar un "90% de coincidencia de nombres" como criterio automático de resolución o fusión de identidades.
- **Racional Técnico:** En países hispanohablantes, nombres idénticos o extremadamente similares (ej. "Juan Perez", "Juan Perez S.", "Juan Carlos Perez") representan habitualmente a personas distintas (padres e hijos, homónimos). Un algoritmo probabilístico o un LLM asignando identidades sobre similitud fonética o de caracteres introduce errores irreversibles de atribución financiera y legal.
- **Principio:** **Un LLM propone y asiste en el diálogo; las reglas deterministas de Core/CRM deciden; la base de datos garantiza.**

### 7.2 Estados Formales del Motor de Resolución

| Código de Estado | Definición Formal | Criterio de Activación | Acción Permitida en Orders | Acción Permitida en CRM |
|---|---|---|---|---|
| `RESOLVED_EXPLICITLY` | Identidad unívocamente confirmada. | ContactPoint asociado a exactamente 1 Customer activo, o desempate verificado por el usuario. | Asigna `orders.customer_id`. | Acumula métricas de LTV y órdenes. |
| `AMBIGUOUS_MULTIPLE` | Teléfono compartido por varios clientes sin desempate. | ContactPoint vinculado a $\ge 2$ Customers activos. No hay confirmación del remitente. | Registra orden con `customer_id = NULL` (GUEST). Guarda teléfono de contacto. | **Prohibido** acumular métricas a cualquiera de los perfiles. |
| `UNRESOLVED` | Contacto nuevo sin historial en el tenant. | ContactPoint no existe en el tenant. | Registra orden como GUEST o inicia diálogo de registro según política del tenant. | Crea ContactPoint en estado `UNLINKED`. |
| `PENDING_VERIFICATION` | Identidad reclamada pero no certificada. | Usuario declara ser un cliente existente pero contacta desde una línea no vinculada previamente. | Procesa orden con advertencia o retiene confirmación según política. | Genera solicitud de verificación (OTP/SMS). |
| `INVALID_IDENTITY_EVIDENCE` | Datos contradictorios o sospechosos. | Remitente aporta información que contradice registros previos de seguridad. | Bloquea la transacción o deriva a revisión humana obligatoria. | Marca el contacto como `SUSPENDED`. |

### 7.3 Mecanismos Autorizados de Desempate ante Teléfonos Compartidos
Ante el estado `AMBIGUOUS_MULTIPLE`, los **únicos mecanismos autorizados** para asociar una orden a un cliente específico son:
1. **Confirmación Interactiva del Cliente:** El bot presenta opciones cerradas (botones de WhatsApp): *"Detectamos que este número es compartido. ¿Quién realiza el pedido? [1. Juan] [2. María] [3. Otra persona]"*.
2. **Selección Manual por Operador:** Un agente humano en el panel de control selecciona el perfil tras hablar con el cliente.
3. **Verificación Independiente de Identidad:** Validación mediante DNI/RUC ingresado y contrastado con el perfil.
4. **Fallback Seguro (Fail-Closed):** Si no hay respuesta o el usuario es una tercera persona, la orden se emite formalmente como **Pedido de Invitado (`orders.customer_id = NULL`)**, conservando los datos de entrega y teléfono sin alterar ningún perfil de cliente existente.

---

# 8. H-04 — CONTRATO DE NORMALIZACIÓN TELEFÓNICA CONCEPTUAL

### 8.1 Axioma Fundamental de Separación `[SUPPORTED DESIGN PROPOSAL]`
Toda arquitectura de identidad en AIVA debe distinguir taxativamente cuatro conceptos que previamente se trataban como sinónimos:
$$\mathbf{Normalización \neq Validación \neq Verificación\ de\ Propiedad \neq Identificación\ de\ Persona}$$

1. **Normalización:** Transformación sintáctica determinista de una cadena a una representación estándar.
2. **Validación:** Comprobación de que la longitud y estructura cumplen con el plan nacional de numeración correspondiente.
3. **Verificación de Propiedad:** Comprobación criptográfica o interactiva de que el usuario tiene posesión física de la línea (OTP, webhook autenticado).
4. **Identificación de Persona:** Determinación fáctica de qué ser humano físico está operando el dispositivo.

### 8.2 Estados del Contrato de Normalización

| Estado de Normalización | Significado Técnico | Comportamiento del Sistema |
|---|---|---|
| `VALID` | Cumple estrictamente el formato ITU E.164 y el plan de numeración interpretado. | Se genera `canonical_value` y se habilita para búsqueda y almacenamiento. |
| `INVALID` | Contiene caracteres alfanuméricos insalvables o longitudes imposibles (< 7 o > 15 dígitos). | Se rechaza el procesamiento canónico; se preserva la entrada cruda para auditoría. |
| `INCOMPLETE` | Número truncado (ej. 5 o 6 dígitos). | Se solicita corrección al usuario. No se intenta "adivinar" dígitos faltantes. |
| `UNKNOWN_COUNTRY` | Cadena numérica que no inicia con código ITU reconocido ni coincide con el país del tenant. | Se almacena como formato genérico internacional sin presunción de reglas locales. |
| `UNSUPPORTED_FORMAT` | Números de emergencia (911, 105), números cortos corporativos o extensiones privadas. | No apto para identificación de cliente WhatsApp/SMS. Se clasifica como no normalizable. |
| `EMPTY` | Valor nulo, cadena vacía o espacios en blanco. | Retorna `canonical = null`, valid=false. **Se prohíbe terminantemente retornar `'000000000'`**. |

### 8.3 Matriz de Casos de Prueba y Resultados Esperados

| Caso de Entrada | Entrada Cruda (`raw`) | País Default | Estado Resultante | Código País | Número Nacional | Valor Canónico (`canonical`) | Valor E.164 | Racional de Diseño |
|---|---|---|---|---|---|---|---|---|
| **Nulo** | `null` | PE | `EMPTY` | `null` | `null` | `null` | `null` | Fail-closed en nulos. Cero identidades artificiales. |
| **Vacío** | `""` | PE | `EMPTY` | `null` | `null` | `null` | `null` | Cero sustitutos numéricos. |
| **Espacios** | `"   "` | PE | `EMPTY` | `null` | `null` | `null` | `null` | Espacios no constituyen dato. |
| **Alfanumérico** | `"pedidos_lima"` | PE | `INVALID` | `null` | `null` | `null` | `null` | Textos arbitrarios son inválidos. |
| **Móvil PE estándar** | `"987654321"` | PE | `VALID` | `51` | `987654321` | `"51987654321"` | `"+51987654321"` | Caso nominal móvil peruano (9 dígitos iniciando en 9). |
| **Móvil PE con +51** | `"+51987654321"` | PE | `VALID` | `51` | `987654321` | `"51987654321"` | `"+51987654321"` | Manejo estándar E.164. |
| **Móvil PE con 0051** | `"0051987654321"`| PE | `VALID` | `51` | `987654321` | `"51987654321"` | `"+51987654321"` | Remueve prefijo internacional 00. |
| **Fijo PE (Lima)** | `"014234567"` | PE | `VALID` | `51` | `14234567` | `"5114234567"` | `"+5114234567"` | Remueve cero inicial de área local (Lima 01). |
| **Fijo PE (Cusco)** | `"084223344"` | PE | `VALID` | `51` | `84223344` | `"5184223344"` | `"+5184223344"` | Remueve cero inicial regional (Cusco 084). |
| **Extranjero (USA)** | `"+14155552671"` | PE | `VALID` | `1` | `4155552671` | `"14155552671"` | `"+14155552671"` | Preserva prefijo norteamericano 1. |
| **Extranjero (ES 00)**| `"0034600112233"`| PE | `VALID` | `34` | `600112233` | `"34600112233"` | `"+34600112233"` | Remueve 00 y reconoce prefijo España 34. |
| **Incompleto** | `"98765"` | PE | `INCOMPLETE` | `51` | `null` | `null` | `null` | 5 dígitos no cumplen móvil ni fijo. Rechazo. |
| **Extensión** | `"5114234567 ext 12"` | PE | `VALID` | `51` | `14234567` | `"5114234567"` | `"+5114234567"` | Extrae número base; guarda extensión por separado. |

---

# 9. H-05 — INTEGRIDAD REFERENCIAL MULTI-TENANT A NIVEL MOTOR DE BD

### 9.1 Vulnerabilidad de los Filtros de Aplicación `[VERIFIED FROM DOCUMENTARY EVIDENCE]`
Actualmente, el aislamiento multi-tenant en AIVA depende de que el desarrollador no olvide incluir `where('tenant_id', $tenantId)` en cada query de Eloquent o Query Builder. Si un bug de software, un error en un job de background o una inyección accidental omite este filtro, el sistema puede asociar una orden del Tenant 100 con un cliente del Tenant 200.

### 9.2 Solución Refinada: Integridad Referencial Compuesta en InnoDB `[SUPPORTED DESIGN PROPOSAL]`
Para garantizar matemáticamente a nivel de motor de base de datos que la relación jamás pueda cruzar tenants, se especifica una restricción de clave foránea compuesta:

```mermaid
erDiagram
    CUSTOMERS {
        bigint id PK
        bigint tenant_id PK,FK
        string customer_number
    }
    ORDERS {
        bigint id PK
        bigint tenant_id FK
        bigint customer_id FK "Nullable"
    }
    CUSTOMERS ||--o{ ORDERS : "enforces (tenant_id, customer_id)"
```

#### Requisitos Técnicos en MySQL/MariaDB:
1. **En la tabla `customers`:**
   MySQL exige que para que una clave foránea compuesta pueda apuntar a `(tenant_id, id)`, debe existir un índice único o clave primaria sobre exactamente esas dos columnas.
   ```sql
   -- Clave candidata compuesta requerida en customers
   ALTER TABLE customers ADD UNIQUE KEY uq_customers_tenant_id (tenant_id, id);
   ```
2. **En la tabla `orders`:**
   ```sql
   -- Clave foránea compuesta en orders
   ALTER TABLE orders ADD CONSTRAINT fk_orders_customer_tenant
       FOREIGN KEY (tenant_id, customer_id)
       REFERENCES customers (tenant_id, id)
       ON DELETE RESTRICT
       ON UPDATE RESTRICT;
   ```
3. **Manejo de Nulos (Pedidos de Invitados / Walk-In):**  
   En SQL estándar y MySQL InnoDB: si `customer_id` es `NULL`, la restricción compuesta `FOREIGN KEY (tenant_id, customer_id)` **se satisface automáticamente** (los nulos no violan la FK). Esto permite compras anónimas o sin cliente identificado sin romper la integridad referencial.
4. **Imposibilidad Matemática de Contaminación Cruzada:**  
   Si la orden tiene `tenant_id = 100` y por un error de aplicación se intenta insertar `customer_id = 999` (perteneciente al Tenant 200), InnoDB aborta la transacción inmediatamente con error:  
   `SQLSTATE[23000]: Integrity constraint violation: 1452 Cannot add or update a child row: a foreign key constraint fails`.

---

# 10. H-06 — HISTORIAL, SNAPSHOTS Y FUENTE DE VERDAD

### 10.1 Separación Conceptual de Estados en el Tiempo `[SUPPORTED DESIGN PROPOSAL]`

```mermaid
flowchart LR
    subgraph Tiempo T0: Momento de la Compra
        O["Order #101"]
        O --> OS_Name["customer_name_snapshot: 'Carlos (Oficina)'"]
        O --> OS_Phone["customer_phone_snapshot: '+51 987-654-321'"]
        O --> OS_Canon["customer_phone_canonical: '51987654321'"]
        O --> OS_Tag["customer_tag_snapshot: 'NUEVO'"]
        O --> FK["customer_id: 45"]
    end

    subgraph Tiempo T1: 12 Meses Después
        C["Customer #45"]
        C --> C_Name["display_name: 'Carlos Alberto Perez'"]
        C --> C_Tag["current_tag: 'VIP'"]
        C --> C_Phone["current_primary_phone: '51911112222'"]
    end

    O -.->|"orders.customer_id preserva vínculo,<br>pero snapshots de T0 son INMUTABLES"| C
```

### 10.2 Matriz de Conservación y Justificación de Campos en `orders`

| Campo en `orders` | Tipo de Dato | Nulabilidad | Autoridad / Fuente de Verdad | Propósito Comercial y de Auditoría | Justificación de No-Redundancia |
|---|---|---|---|---|---|
| `customer_id` | `BIGINT UNSIGNED` | `NULLABLE` | CRM Domain | Enlace relacional directo al perfil de cliente. | Permite agregaciones rápidas por cliente sin subqueries de texto. |
| `customer_name_snapshot` | `VARCHAR(150)` | `NOT NULL` | Orders Intake | Nombre comercial suministrado para el despacho de este pedido específico. | Inmutable. Si el cliente cambia su nombre en el CRM, el comprobante y guía de entrega pasados no se alteran. |
| `customer_phone_snapshot` | `VARCHAR(50)` | `NOT NULL` | Orders Intake | Cadena cruda suministrada para coordinar la entrega de este pedido. | Evidencia fáctica del número al que se llamó o notificó en la fecha de la venta. |
| `customer_phone_canonical`| `VARCHAR(50)` | `NULLABLE` | Core Identity | Representación canónica indexada del teléfono al momento de la venta. | Permite auditorías y búsquedas indexadas de pedidos por teléfono sin recalcular normalización. |
| `customer_tag_snapshot` | `VARCHAR(50)` | `NULLABLE` | CRM Domain (T0) | Etiqueta de segmentación (`VIP`, `FRECUENTE`, `NUEVO`) en la fecha de la orden. | Permite análisis cohortales retrospectivos reales (As-Was) sin distorsión por promociones futuras. |
| `identity_resolution_evidence` | `JSON` | `NULLABLE` | Identity Engine | Log de resolución: método utilizado, ID de contacto, confianza y operador. | Respaldo probatorio ante auditorías de seguridad, controversias de entrega o reclamos de privacidad. |

### 10.3 Reglas de Negocio ante Eventos del Ciclo de Vida del Cliente
1. **Cambio de Número de Contacto:** El cliente actualiza su número en CRM. Las órdenes emitidas en el pasado conservan sus snapshots intactos.
2. **Cliente Invitado (`GUEST`):** Orden emitida en mostrador sin teléfono o web checkout express. `customer_id = NULL`. Válido y admitido por el sistema.
3. **Fusión de Clientes (`MERGE`):** Dos perfiles duplicados se unifican bajo autorización humana. Se actualiza `orders.customer_id` al perfil sobreviviente mediante un evento de dominio auditable en `order_events`, pero los snapshots de contacto del pedido **permanecen inalterados**.
4. **Eliminación / Desactivación de Cliente:** La política de la base de datos es `ON DELETE RESTRICT`. Está terminantemente prohibido ejecutar un `HARD DELETE` físico de un cliente que posea órdenes de compra históricas. El cliente solo puede desactivarse lógicamente (`status = 'DEACTIVATED'`).

---

# 11. H-07 — INTELLIGENCE P9 Y SEGMENTACIÓN HISTÓRICA

### 11.1 El Conflicto Entre Segmentación As-Is y As-Was `[INFERENCE]`
En analítica de negocios existen dos preguntas radicalmente distintas:
- **Enfoque As-Is (Segmentación Actual):** *"¿Cuánto han comprado históricamente aquellos clientes que HOY son VIP?"* (Útil para evaluar el LTV acumulado de la cartera fiel).
- **Enfoque As-Was (Segmentación Histórica / Cohortal):** *"¿Cuánto vendimos en enero a clientes que en Enero eran NUEVOS?"* (Útil para medir la efectividad de campañas de adquisición).
- **Diagnóstico:** Los calculadores actuales de P9 aplican As-Is de forma involuntaria porque la tabla `orders` no capturaba `customer_tag_snapshot`. Si un cliente 'NUEVO' en enero se convierte en 'VIP' en junio, sus compras de enero se reportan hoy como compras 'VIP'.

### 11.2 Condiciones Previas de Migración para Calculadores P9 `[SUPPORTED DESIGN PROPOSAL]`
Para evitar regresiones en las 8 métricas congeladas de P9, se establecen las siguientes **condiciones obligatorias de bloqueo**:

1. **Condición de No Sustitución Prematura:**  
   Los tres calculadores P9 (`CrossSalesByCustomerSegmentCalculator`, `CrossOrdersByCustomerSegmentCalculator`, `CrossCancellationRateByCustomerSegmentCalculator`) **permanecen estrictamente sin cambios** en esta fase. No se modifican sus sentencias SQL ni sus contratos.
2. **Métricas Diferidas Protegidas:**  
   Las métricas `cross.customer_ltv` y `cross.inventory_turnover_by_customer_segment` permanecen en estado **`FAIL-CLOSED`** (arrojando `InvalidArgumentException` en `MetricRegistry`).
3. **Criterios para una Futura Migración Analítica (Fase F):**
   - La migración de JOIN no podrá autorizarse mientras existan órdenes comerciales no reconciliadas.
   - El calculador deberá distinguir formalmente entre compras de invitados (`GUEST`), compras no identificadas (`UNIDENTIFIED`) y compras de clientes registrados (`CUSTOMER`), evitando agrupar indistintamente a todos en `'UNKNOWN'`.

---

# 12. H-08 — CRITERIOS DE MIGRACIÓN, BACKFILL Y CERTIFICACIÓN

### 12.1 Los Diez Indicadores Desacoplados de Auditoría `[SUPPORTED DESIGN PROPOSAL]`
Se rechaza el uso de porcentajes universales simplistas (como "100% identificados"). Toda migración de datos y reconciliación histórica deberá reportar la siguiente matriz de diez métricas independientes:

```mermaid
flowchart TD
    RP["1. records_processed (100% Universo)"] --> RN["2. records_normalized (Sintácticamente válidos)"]
    RP --> RI["6. records_invalid (Sintaxis no recuperable)"]
    RP --> RWC["7. records_without_contact (Walk-in / Sin teléfono)"]
    
    RN --> RID["3. records_identified (Customer unívoco resuelto)"]
    RN --> RA["5. records_ambiguous (Múltiples clientes / Compartido)"]
    RN --> RPR["8. records_pending_review (Conflicto / Inconsistencias)"]
    
    RID --> RAssoc["4. records_associated (customer_id formalmente enlazado)"]
    RA --> RPWA["10. records_preserved_without_association (Preservados como GUEST)"]
    RI --> RPWA
    RWC --> RPWA
    RPR --> RR["9. records_rejected (Descartados por corrupción comprobada)"]
```

### 12.2 Definición Formal y Fórmulas de Cálculo

1. **`records_processed` (Denominador Universal):**  
   Total de registros de órdenes o clientes evaluados en el lote.  
   $$\text{records\_processed} = \sum \text{filas evaluadas}$$
2. **`records_normalized`:**  
   Registros cuyo número telefónico fue procesado y produjo un `canonical_value` sintácticamente válido (`isValid = true`).  
   $$\% \text{ Normalización} = \frac{\text{records\_normalized}}{\text{records\_processed} - \text{records\_without\_contact}} \times 100$$
3. **`records_identified`:**  
   Registros donde el punto de contacto coincidió con **exactamente un perfil de cliente unívoco** en ese tenant.
4. **`records_associated`:**  
   Registros donde la clave foránea `orders.customer_id` fue efectivamente vinculada.
5. **`records_ambiguous`:**  
   Registros donde el teléfono normalizado está asociado a dos o más perfiles activos de cliente y no existe desempate determinista.
6. **`records_invalid`:**  
   Registros donde el campo de contacto contiene datos corruptos, textos imposibles o longitudes inválidas.
7. **`records_without_contact`:**  
   Registros legítimos de venta que fueron emitidos sin número de contacto (ej. ventas presenciales o mostrador).
8. **`records_pending_review`:**  
   Registros con inconsistencias graves (ej. nombre de orden diverge radicalmente del nombre del cliente único asociado).
9. **`records_rejected`:**  
   Registros que no pudieron procesarse debido a violaciones de integridad física en la base de datos.
10. **`records_preserved_without_association`:**  
    Registros que se conservan de forma segura con `customer_id = NULL`, manteniendo intactos los datos de facturación e importes comerciales sin forzar una asociación falsa.

---

# 13. MATRIZ ADR ACTUALIZADA

Conforme a la directiva técnica, se actualiza el estado de las siete Decisiones Arquitectónicas con sinceridad metodológica:

| ADR | Título / Dominio | Estado Oficial Asignado | Justificación del Estado |
|---|---|---|---|
| **ADR-01** | Autoridad de Identidad | `REQUIRES ARCHITECTURAL DECISION` | Requiere que el comité técnico elija formalmente entre la Alternativa A (CRM dueño del perfil, Core congelado) y la Alternativa B (Descongelamiento de Core v21.0 hacia v22.0 con módulo Identity independiente). |
| **ADR-02** | Teléfonos Compartidos | `BUSINESS DECISION PENDING` | Requiere que el liderazgo de negocio y producto ratifique la política comercial ante teléfonos familiares y corporativos (modelo N:M con desempate conversacional vs subperfiles). |
| **ADR-03** | Normalización Telefónica | `CONTRACT INCOMPLETE` | El contrato conceptual ha sido refinado con 6 estados y casos límite, pero su especificación detallada de código e integración técnica con Messaging permanece incompleta y pendiente de diseño. |
| **ADR-04** | Relación Customer–Order | `DESIGN REFINEMENT REQUIRED` | Se ha definido el modelo conceptual de snapshots y FK compuesta, pero requiere refinamiento técnico del script de migración DDL sobre bases de datos de alto volumen sin bloqueo de tablas. |
| **ADR-05** | Identidad Temporal | `BUSINESS POLICY PENDING` | Requiere definición comercial y de cumplimiento legal (Ley 29733 de Protección de Datos en Perú) sobre el plazo de caducidad para la reasignación de líneas telefónicas inactivas (ej. 12 meses). |
| **ADR-06** | Aislamiento Multi-Tenant | `PRINCIPLE ACCEPTED / TECHNICAL VALIDATION PENDING` | El principio de partición estricta está aprobado conceptualmente, pero la viabilidad de la FK compuesta `(tenant_id, customer_id)` requiere validación técnica en un staging con MariaDB/MySQL real. |
| **ADR-07** | Inteligencia P9 | `FROZEN / MIGRATION BLOCKED` | Los calculadores de P9 permanecen congelados y la migración de sus JOINs analíticos está expresamente bloqueada hasta que se cumplan las 5 condiciones previas de certificación. |

---

# 14. ROADMAP REVISADO POR ETAPAS (SIN IMPLEMENTACIÓN)

```mermaid
flowchart TD
    EA["Etapa A: Cierre de Autoridad y Límites (ADR-01)"] --> EB["Etapa B: Contrato de Normalización (ADR-03)"]
    EB --> EC["Etapa C: Modelo ContactPoint y Asociaciones (ADR-02, ADR-05)"]
    EC --> ED["Etapa D: Integridad Multi-Tenant en BD (ADR-06)"]
    ED --> EE["Etapa E: Snapshots e Inmutabilidad Histórica (ADR-04)"]
    EE --> EF["Etapa F: Reconciliación Histórica y Backfill (H-08)"]
    EF --> EG["Etapa G: Precondiciones Intelligence P9 (ADR-07)"]
```

### Etapa A: Cierre de Autoridad y Límites de Dominio `[ARCHITECTURAL DECISION REQUIRED]`
- **Objetivo:** Ratificar formalmente si se adopta la Alternativa A (Core infraestructura, CRM perfiles) o Alternativa B (Módulo Identity nuevo).
- **Dependencias:** Comité de arquitectura y producto.
- **Entregables:** Documento de decisión firmado ratificando la Alternativa A o B.
- **Condición de Bloqueo:** No se puede iniciar el diseño de esquemas (Etapa C) sin definir el módulo propietario.

### Etapa B: Cierre del Contrato de Normalización `[SUPPORTED DESIGN PROPOSAL]`
- **Objetivo:** Detallar el contrato técnico en Core para reemplazar `CustomerPhoneNormalizer`.
- **Dependencias:** Etapa A.
- **Entregables:** Especificación técnica de la clase `NormalizedPhone` y catálogo de prefijos telefónicos soportados.

### Etapa C: Cierre del Modelo ContactPoint y Asociaciones Temporales `[BUSINESS DECISION REQUIRED]`
- **Objetivo:** Especificar el esquema de base de datos para `contact_points` y `customer_contact_associations`.
- **Dependencias:** Aprobación de ADR-02 y ADR-05 por el área de negocio.
- **Entregables:** Diseño de esquemas DDL con índices y reglas de concurrencia.

### Etapa D: Cierre de Integridad Multi-Tenant `[SUPPORTED DESIGN PROPOSAL]`
- **Objetivo:** Validar en entorno de pruebas la FK compuesta `(tenant_id, customer_id)`.
- **Dependencias:** Etapa C.
- **Entregables:** Script de validación de compatibilidad con motores InnoDB de MariaDB y MySQL.

### Etapa E: Cierre de Snapshots e Identidad Histórica `[SUPPORTED DESIGN PROPOSAL]`
- **Objetivo:** Definir los campos de snapshot inmutables en la entidad `Order`.
- **Dependencias:** Etapa D.
- **Entregables:** Especificación de cambios al modelo `Order` y sus rutas de creación operacional.

### Etapa F: Criterios de Migración y Backfill `[SUPPORTED DESIGN PROPOSAL]`
- **Objetivo:** Diseñar el plan de conciliación histórica con base en los 10 indicadores de auditoría.
- **Dependencias:** Etapa E.
- **Entregables:** Especificación del comando de migración de datos con chunking y modo de simulación (`--dry-run`).

### Etapa G: Precondiciones de Migración de Intelligence P9 `[SUPPORTED DESIGN PROPOSAL]`
- **Objetivo:** Verificar el cumplimiento de las 5 condiciones obligatorias para la transición analítica de P9.
- **Dependencias:** Culminación exitosa de la Etapa F al 100%.
- **Entregables:** Protocolo de certificación analítica comparando reportes en shadow-mode.

---

# 15. DECISIONES PENDIENTES Y RIESGOS RESIDUALES

### 15.1 Decisiones Arquitectónicas Pendientes (`ADR Required`)
1. **Titularidad de Identidad:** Ratificación de la Alternativa A (Core v21.0 congelado intacto, CRM propietario) frente a la Alternativa B (Descongelamiento formal hacia Core v22.0).
2. **Estrategia de Indexación Compuesta:** Aprobación del índice `customers(tenant_id, id)` necesario para soportar la clave foránea compuesta en `orders`.

### 15.2 Decisiones de Negocio Pendientes (`Business Decision Required`)
1. **Tratamiento Operativo de Teléfonos Familiares/Compartidos:** Elección de la experiencia de usuario conversacional (diálogo interactivo de selección de perfil vs checkout de invitado por defecto).
2. **Plazo de Caducidad de Inactividad de Líneas:** Fijación de la ventana temporal tras la cual un teléfono sin uso comercial se desvincula de un cliente para prevenir incidentes de privacidad por reciclaje de líneas.

### 15.3 Riesgos Residuales Identificados
1. **Riesgo de Inconsistencias en Esquemas CRM Previos:** La división entre la migración `2026_08_06_000031` y `2026_08_19_000090` requerirá una consolidación cuidadosa en ambientes que hayan corrido migraciones intermedias.
2. **Riesgo de Datos Históricos con Teléfonos Inválidos:** Órdenes pasadas que contengan cadenas como `"000000000"`, `"sin_telefono"` o `"999999999"` requerirán tratamiento especial en el backfill para que no colisionen en identidades artificiales compartidas.

---

# 16. EVIDENCIA Y LIMITACIONES

`[VERIFIED FROM DOCUMENTARY EVIDENCE]`
1. **Integridad de Fuentes Documentales:**  
   Se certifica que los 6 documentos clave listados en la Sección 3 existen en disco y sus hashes SHA-256 corresponden exactamente a los calculados en esta sesión.
2. **Limitación de Entorno Dinámico (`NOT VERIFIED`):**  
   El servicio MySQL en el puerto TCP 3308 (`aiva_test`) no estuvo activo durante la sesión. En cumplimiento de las directivas de seguridad, se mantuvo la prohibición estricta de iniciar procesos locales o tocar la base de producción (puerto 3306). Las consultas dinámicas a tablas reales permanecen como **`NOT VERIFIED / ENVIRONMENT_OFFLINE`**.
3. **Ausencia de Pruebas de Carga en InnoDb:**  
   El impacto de la FK compuesta `(tenant_id, customer_id)` sobre tablas de órdenes con millones de registros no fue evaluado bajo estrés dinámico y requerirá pruebas específicas en la Etapa D.

---

# 17. DICTAMEN FINAL OBLIGATORIO

Habiéndose completado el análisis estático, la resolución exhaustiva de los ocho puntos de refinamiento (H-01 a H-08), el sinceramiento de la matriz ADR, la formalización de las invariantes temporales y multi-tenant, y la protección estricta de los contratos congelados y calculadores de Intelligence P9, se emite el siguiente dictamen final:

$$\mathbf{REFINEMENT\_COMPLETE\ —\ READY\ FOR\ ARCHITECTURAL\ RATIFICATION\ REVIEW}$$

---
*Informe de refinamiento arquitectónico elaborado por el Agente de Arquitectura de Sistemas para AIVA Enterprise SaaS.*  
*Fin del Documento.*
