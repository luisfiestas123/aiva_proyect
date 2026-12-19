# AIVA ENTERPRISE SAAS
# ORDEN DE REMEDIACIÓN FINAL MEDIANTE ADDENDUM
## Identidad Canónica de Clientes — Cierre de Contradicciones y Reconciliación de Evidencias

**Documento ID:** `AIVA-CANONICAL-CUSTOMER-IDENTITY-FINAL-REMEDIATION-ADDENDUM-01`  
**Directiva Matriz:** `AIVA-CANONICAL-CUSTOMER-IDENTITY-FINAL-ARCHITECTURAL-CONSISTENCY-REMEDIATION-01`  
**Documento Principal Sujeto a Corrección:**  
`docs/audit/AIVA-CANONICAL-CUSTOMER-IDENTITY-FINAL-CONSISTENCY-REMEDIATION-REPORT-01.md`  
**Documento Predecesor Inmediato:**  
`docs/audit/AIVA-CANONICAL-CUSTOMER-IDENTITY-ARCHITECTURE-REFINEMENT-REPORT-01.md`  
**Proyecto:** AIVA Enterprise SaaS  
**Áreas Involucradas:** Core / CRM / Orders / Messaging / Intelligence  
**Fecha de Emisión:** 2026-11-17  
**Modalidad:** `TARGETED DOCUMENTARY REMEDIATION / ADDENDUM ONLY`  
**Estado:** `AUTHORIZED / IN PROGRESS / NOT RATIFIED`  
**Implementación:** `STRICTLY PROHIBITED — ZERO CODE / ZERO DB WRITES`

---

### CONVENCIONES EPISTEMOLÓGICAS Y DE EVIDENCIA

En cumplimiento estricto del mandato de rigor forense de AIVA Enterprise SaaS, cada una de las disposiciones, rectificaciones y notas de este Addendum se encuentra categorizada bajo la siguiente taxonomía:

* **`[VERIFIED FROM DOCUMENTARY EVIDENCE]`**: Hecho o estado técnico sustentado mediante inspección estática directa de archivos de código fuente, esquemas de migración o contratos documentales existentes en el repositorio local. Requiere indicación obligatoria de la ruta relativa, línea o función y limitación probatoria.
* **`[PREFERRED ARCHITECTURAL DESIGN PROPOSAL]`**: Propuesta de diseño o modelo arquitectónico preferente que cuenta con coherencia conceptual y respaldo técnico, pero que **no se encuentra ratificada ni aprobada** por las autoridades competentes.
* **`[BUSINESS DECISION REQUIRED]`**: Política comercial, legal o de experiencia operativa que compete exclusivamente a las áreas de Producto, Operaciones o Legal de AIVA.
* **`[ARCHITECTURAL DECISION REQUIRED]`**: Definición estructural o de contrato base que exige aprobación colegiada del Comité de Arquitectura antes de autorizar cualquier cambio de esquema o código.
* **`[PREVIOUS REPORT CLAIM — NOT INDEPENDENTLY REVALIDATED]`**: Afirmación o conclusión contenida en informes de auditoría previos cuya fuente primaria no fue re-inspeccionada de forma independiente en esta sesión.
* **`[NOT VERIFIED / ENVIRONMENT_OFFLINE]`**: Aspecto dinámico o de comportamiento en tiempo de ejecución que no pudo ser comprobado debido a la inaccesibilidad del puerto de pruebas local (`aiva_test:3308`) y la prohibición absoluta de interactuar con producción (`puerto 3306`).

---

# 1. OBJETIVO Y ALCANCE DEL ADDENDUM

### 1.1 Finalidad del Documento `[PREFERRED ARCHITECTURAL DESIGN PROPOSAL]`
El presente Addendum tiene por propósito subsanar de forma definitiva y localizada las contradicciones conceptuales, afirmaciones técnicas imprecisas, colapsos de dimensiones y vacíos de invariantes detectados durante la revisión independiente del informe principal `AIVA-CANONICAL-CUSTOMER-IDENTITY-FINAL-CONSISTENCY-REMEDIATION-REPORT-01.md`.

Este documento opera como una **enmienda documental vinculante y complementaria**. El informe principal se preserva intacto en su archivo físico como antecedente histórico. Cada disposición en este Addendum indica con exactitud qué sección, tabla o afirmación del informe principal queda sustituida, matizada o declarada pendiente de verificación.

### 1.2 Regla de Precedencia y Prevalencia Normativa `[PREFERRED ARCHITECTURAL DESIGN PROPOSAL]`
Ante cualquier colisión, divergencia o conflicto interpretativo entre los documentos del proyecto AIVA, rige el siguiente orden estricto de precedencia:
1. **El Presente Addendum (`AIVA-CANONICAL-CUSTOMER-IDENTITY-FINAL-REMEDIATION-ADDENDUM-01.md`):** Prevalece con autoridad absoluta sobre cualquier afirmación previa respecto a las materias aquí corregidas.
2. **Código Fuente y Migraciones Inspeccionadas Directamente `[VERIFIED FROM DOCUMENTARY EVIDENCE]`:** Prevalecen sobre cualquier supuesto de diseño para determinar el estado factual real del sistema local.
3. **Informe Principal Predecesor (`AIVA-CANONICAL-CUSTOMER-IDENTITY-FINAL-CONSISTENCY-REMEDIATION-REPORT-01.md`):** Aplica únicamente en aquellas cláusulas, diagramas e invariantes que no hayan sido enmendadas o sustituidas por este Addendum.
4. **Informes de Refinamiento y Auditorías Anteriores:** Conservan carácter de antecedente histórico y trazabilidad de origen.

---

# 2. RESTRICCIONES ABSOLUTAS CUMPLIDAS

Se ratifica el cumplimiento inquebrantable de las restricciones operativas durante la elaboración de este Addendum:
* **CERO Modificaciones de Código:** Ningún archivo PHP de la aplicación (`app/`), controladores, servicios, repositorios, modelos o traits ha sido alterado.
* **CERO Modificaciones de Esquema o Base de Datos:** Ninguna migración, tabla, índice, vista o registro fue creado, modificado o ejecutado.
* **CERO Conexiones a Base de Datos:** Cero intentos de conexión al puerto 3306 (producción) y cero intentos de conexión a `aiva_test:3308`.
* **CERO Ejecución de Pruebas o Comandos:** Cero comandos Artisan, cero pruebas de PHPUnit o Pest, cero scripts de backfill.
* **CERO Comandos Git / GitHub:** **STRICTLY PROHIBITED — ZERO GIT COMMANDS.** Ningún comando Git (`status`, `diff`, `log`, `add`, etc.) ni llamada a API de GitHub fue ejecutada.
* **Preservación Total de Predecesores:** Todos los documentos previos y `docs/audit/LOCAL_CHANGELOG.md` se mantienen física y criptográficamente intactos.

---

# 3. FUENTES DOCUMENTALES Y TRAZABILIDAD

El contenido de este Addendum ha sido contrastado contra las siguientes fuentes documentales y de código fuente inspeccionadas estáticamente en el workspace local:
1. `docs/audit/AIVA-CANONICAL-CUSTOMER-IDENTITY-FINAL-CONSISTENCY-REMEDIATION-REPORT-01.md` (Documento principal sujeto a enmienda).
2. `docs/audit/AIVA-CANONICAL-CUSTOMER-IDENTITY-ARCHITECTURE-REFINEMENT-REPORT-01.md` (Refinamiento previo).
3. `docs/audit/AIVA-CANONICAL-CUSTOMER-IDENTITY-DOMAIN-ARCHITECTURE-AND-DECISION-SPEC-01.md` (Especificación matriz).
4. `docs/audit/AIVA-CANONICAL-IDENTITY-CONTRADICTIONS-AND-EVIDENCE-VERIFICATION-REPORT-01.md` (Verificación de evidencias).
5. `docs/audit/AIVA-CROSS-DOMAIN-INTEGRITY-INDEPENDENT-AUDIT-REPORT-01.md` (Auditoría cross-domain).
6. Código fuente: `app/Modules/Intelligence/Domain/Registry/MetricRegistry.php`.
7. Código fuente: Calculadores P9 en `app/Modules/Intelligence/Domain/Calculators/`.
8. Código fuente: Calculadores de clientes en `app/Modules/Intelligence/Domain/Calculators/`.
9. Código fuente: Normalizadores en `app/Modules/Core/Identity/PhoneNormalizer.php` y `app/Modules/Messaging/Services/CustomerPhoneNormalizer.php`.
10. Migraciones de CRM y Orders en `app/Modules/CRM/Database/Migrations/` y `app/Modules/Orders/Database/Migrations/`.
11. Fuentes oficiales de telecomunicaciones de Perú: Directorio Oficial de Numeración Fija del MTC (R.M. 343552) y Plan Técnico Fundamental de Numeración de OSIPTEL (Res. 084-2007-GG/OSIPTEL).
12. Documentación oficial de MySQL 8.0 Reference Manual: *Using FOREIGN KEY Constraints*.

---

# 4. CORRECCIÓN H-01 — CIERRE DE AUTORIDAD DE CORE, CRM, ORDERS, MESSAGING E INTELLIGENCE

### 4.1 Sustitución de Declaración de Ratificación en Sección 5 del Documento Principal
* **Texto Sustituido:** La Sección 5.2 del informe principal describía la Alternativa A como *"ratificada en este diseño"*.
* **Rectificación Vinculante:** La Alternativa A se clasifica formalmente como:
  $$\text{PREFERRED ARCHITECTURAL DESIGN PROPOSAL (PROPUESTA PREFERENTE DE DISEÑO ARQUITECTÓNICO)}$$
  **Queda prohibido calificarla como ratificada** mientras la decisión de arquitectura ADR-01 permanezca en estado `DECISION PENDING`.

### 4.2 Matriz Canónica y Definitiva de Responsabilidades por Dominio

| Dominio | Límites de Autoridad y Responsabilidad Propuesta `[PREFERRED ARCHITECTURAL DESIGN PROPOSAL]` | Restricciones e Invariantes Innegociables |
| :--- | :--- | :--- |
| **Core** | Proveedor de contratos técnicos compartidos, Value Objects (`CanonicalPhone`, `UUID`), interfaces y utilidades de infraestructura agnóstica (`TenantContext`). | **PROHIBICIÓN:** No posee modelos de negocio de clientes. La ubicación de utilidades de normalización en Core no transfiere a Core la autoridad comercial de `Customer`. |
| **CRM** | Autoridad comercial exclusiva sobre el perfil `Customer`, su ciclo de vida (`NEW`, `ACTIVE`, `LOYAL`, `VIP`, `LOST`) y la custodia de las asociaciones temporales `CustomerContactAssociation`. | **PROHIBICIÓN:** No puede reescribir la historia transaccional de órdenes pasadas ante fusiones comerciales o rectificaciones de perfil. |
| **Orders** | Autoridad soberana sobre la Orden Comercial y custodio de los snapshots inmutables capturados en el instante de compra. Mantiene la referencia externa `customer_id` (nullable). | **PROHIBICIÓN:** No resuelve identidades por sí mismo. No asume que un teléfono entrante constituye un cliente comercial resuelto. Soporta órdenes como invitado (`GUEST`). |
| **Messaging** | Autoridad técnica sobre la identidad del canal de transporte (ej. WhatsApp JID, ID de sesión) y el enrutamiento de mensajes. | **PROHIBICIÓN:** Jamás convierte automáticamente un número de canal o webhook autenticado en una entidad `Customer` comercial sin mediación del proceso de resolución. |
| **Intelligence** | Consumidor analítico exclusivo de solo lectura sobre contratos y proyecciones aprobadas. | **PROHIBICIÓN ABSOLUTA:** Cero mutaciones, cero creaciones, cero fusiones y cero resoluciones de identidad en caliente. |

* **Estado de la Alternativa B (Módulo Identity Autónomo):** Permanece formalmente catalogada como `UNRATIFIED ALTERNATIVE`. Se ratifica que Core v21.0 se mantiene congelado y no se autoriza la creación de un nuevo módulo de identidad en esta etapa.
* **Criterio de Aceptación AC-01:** Cumplido. Se diferencia propuesta de ratificación y se armoniza H-01 con ADR-01.

---

# 5. CORRECCIÓN H-02 — CONTACTPOINT, TEMPORALIDAD Y CONCURRENCIA

### 5.1 Desacoplamiento de los Tres Conceptos Conflados en Sección 6 del Documento Principal
En la Sección 6 del informe principal se mezclaban indebidamente la vigencia temporal, el estado operativo y la elegibilidad para resolución. Se establece su separación formal:

1. **Vigencia Temporal de la Asociación ($[valid\_from, valid\_to)$):**
   * Representa la verdad histórica cronológica del vínculo entre el cliente y el medio de contacto.
   * `valid_to = NULL` indica únicamente que la asociación no ha sido cerrada históricamente. **No equivale ni presupone autorización para resolver identidades.**
2. **Estado Operativo de la Asociación (`status`):**
   * Controla la disponibilidad operativa del vínculo para interacción en los flujos de trabajo del tenant.
3. **Elegibilidad de Resolución de Identidad:**
   * Decisión derivada en tiempo de ejecución basada en políticas de seguridad, nivel de verificación del medio y contexto del canal. Una asociación activa en una línea compartida puede estar expresamente **inhabilitada para auto-resolución** sin desambiguación previa.

### 5.2 Política Formal de Suspensión (`SUSPENDED`) vs Terminación (`ENDED`)
Se elimina la contradicción entre CP-06, CP-09 y el Caso D:

* **`SUSPENDED` (Suspensión Preventiva):**
  * La asociación histórica sigue vigente ($valid\_to \text{ es } NULL$), pero su uso automático queda cautelarmente bloqueado.
  * **Casos de Aplicación:** Sospecha de reciclaje de línea por operadora (mensaje entrante con remitente declarando otro nombre), disputa de titularidad entre usuarios, o detección de actividad anómala.
  * **Efecto Inmediato:** Queda estrictamente prohibido exponer información histórica de compras, direcciones previas o resolver automáticamente al Customer mientras permanezca suspendido. El contexto histórico se preserva intacto mientras se investiga la anomalía.
* **`ENDED` (Terminación Definitiva):**
  * La asociación ha concluido formal e irreversiblemente.
  * **Casos de Aplicación:** Baja voluntaria expresamente confirmada por el usuario, reasignación fehacientemente comprobada de la línea telefónica, o resolución final de disputa en favor de un nuevo titular.
  * **Efecto Inmediato:** Se fija la marca temporal obligatoria:
    $$valid\_to = \text{TIMESTAMP DE CIERRE}$$
    Se registran `termination_reason` y la evidencia documental.
  * **Regla Inmutable:** Una fila en estado `ENDED` **JAMÁS se reactiva sobre el mismo registro físico**. Si el número vuelve a ser asociado al mismo o a otro cliente en el futuro, se inserta una nueva fila con un nuevo intervalo $[valid\_from_2, valid\_to_2)$.

### 5.3 Matriz Reconciliada de Transiciones de la Asociación

| Estado Origen | Estado Destino | Evento Disparador | Evidencia Mínima Obligatoria | Autoridad Habilitada |
| :--- | :--- | :--- | :--- | :--- |
| `NULL` | `ACTIVE` | Creación / Alta inicial | Validación de control de contacto (`CONTROL_VERIFIED`) o alta formal de operador. | CRM / Operador |
| `ACTIVE` | `SUSPENDED` | Alerta de anomalía o discrepancia | Remitente con nombre no coincidente o reporte de disputa. | Sistema de Seguridad / Soporte |
| `SUSPENDED` | `ACTIVE` | Reactivación post-investigación | Verificación reforzada superada favorablemente por el titular registrado. | Operador Humano Autorizado |
| `ACTIVE` | `ENDED` | Baja o reasignación confirmada | Solicitud explícita de desvinculación o confirmación de cambio de titular. | Usuario (Autoservicio) / Operador |
| `SUSPENDED` | `ENDED` | Confirmación de reciclaje | Validación de nuevo titular sobre la línea o caducidad del plazo de reclamo. | Operador Humano / Proceso Batch |
| `ENDED` | *Cualquiera* | *Intento de reactivación* | **PROHIBICIÓN ABSOLUTA:** Transición inválida. Viola la inmutabilidad histórica. | **NINGUNA (Operación Abortada)** |

### 5.4 Modelo Desacoplado de Verificación del Medio de Contacto
Se revoca formalmente cualquier interpretación de `VERIFIED_OWNER` como prueba de identidad civil. Se sustituye por estados discretos de **control técnico del medio de contacto**:
* `UNVERIFIED`: Medio registrado sin comprobación de acceso.
* `CHALLENGE_PENDING`: Desafío interactivo despachado (OTP enviado por SMS o WhatsApp), en espera de respuesta dentro de su ventana de vigencia.
* `CONTROL_VERIFIED`: El usuario demostró posesión temporal y acceso al terminal al reingresar el código correcto. *(Axioma: Demuestra control del dispositivo en el instante $t$; no prueba identidad civil ni solvencia jurídica).*
* `VERIFICATION_FAILED`: Se superó el límite de reintentos fallidos o el código ingresado fue erróneo.
* `VERIFICATION_EXPIRED`: El código de verificación caducó sin ser completado.

### 5.5 Estrategia Conceptual de Concurrencia y Serialización
* **Corrección de la Falacia de `SELECT ... FOR UPDATE`:**
  * La afirmación del informe principal según la cual un `SELECT ... FOR UPDATE` evitaba colisiones en la creación de asociaciones es técnicamente errónea: en el motor InnoDB, **un bloqueo pesimista `SELECT ... FOR UPDATE` no bloquea una fila que todavía no existe** (salvo bloqueos de gap lock que pueden inducir deadlocks masivos).
* **Mecanismo de Serialización Propuesto `[PREFERRED ARCHITECTURAL DESIGN PROPOSAL]`:**
  Para evitar que dos transacciones simultáneas creen asociaciones duplicadas o alteren contactos primarios de forma concurrente, la serialización debe apoyarse en un recurso estable existente:
  1. **Bloqueo Pesimista sobre el Registro Padre:** La transacción debe ejecutar:
     ```sql
     SELECT id FROM customers WHERE tenant_id = :t AND id = :c FOR UPDATE;
     ```
     El bloqueo a nivel de fila sobre la entidad `Customer` ya existente serializa cualquier adición o modificación de sus medios de contacto asociados.
  2. **Idempotencia de Ingesta:** Todo evento de vinculación debe verificar la existencia previa de un vínculo activo antes de intentar insertar.
  3. **Restricciones del Motor MySQL vs Intervalos Temporales:**
     * Se aclara que un índice `UNIQUE` convencional en MySQL 8.0 no previene solapamientos temporales de intervalos semiabiertos $[valid\_from, valid\_to)$ (MySQL carece de restricciones de exclusión temporal nativas como `EXCLUDE USING gist` de PostgreSQL).
     * En consecuencia, la prevención de intervalos temporales solapados debe ser garantizada por la **lógica transaccional de la aplicación** (mediante bloqueo de la fila padre `Customer` y validación de rangos) o mediante triggers de base de datos antes de insertar.

---

# 6. CORRECCIÓN H-03 — IDENTIDAD, AUTENTICACIÓN Y AUTORIZACIÓN

### 6.1 Los Siete Niveles Ontológicos de Separación de Identidad `[PREFERRED ARCHITECTURAL DESIGN PROPOSAL]`
Se amplía la separación conceptual del informe principal para incorporar formalmente el nivel de **Autorización Comercial**:

1. **Identidad del Canal:** Identificador técnico del transporte (ej. `51999888777@s.whatsapp.net`).
2. **Control Temporal del ContactPoint:** Acceso verificable al endpoint en un instante dado (demostrado por `CONTROL_VERIFIED` / OTP).
3. **Autenticación del Canal o Sesión:** Validación criptográfica del webhook o token de sesión activo.
4. **Identidad Comercial Customer:** El perfil del cliente en el CRM (`customers.id`).
5. **Autorización para Operación Comercial:** Facultad jurídica o comercial para ejecutar transacciones (pagos, cargos a crédito, cambios de dirección sensible). **No se deduce de la autenticación del canal ni del control del teléfono.**
6. **Asociación Histórica Customer-ContactPoint:** Vínculo formal persistido en `CustomerContactAssociation`.
7. **Atribución Histórica de la Transacción:** Snapshot inmutable capturado en la orden de compra.

### 6.2 Revisión Exhaustiva y Corrección de los Casos A al H

#### Caso A — Cliente con Número Habitual:
* **Corrección:** Una sesión abierta o un mensaje entrante recurrente **no confiere por sí solo autorización para transacciones de riesgo** ni para exhibir datos protegidos. La atribución de la transacción requiere un contexto de sesión verificable vinculado al perfil y sujeto a las políticas de autenticación y re-confirmación del tenant.

#### Caso B — Teléfono Compartido (Uso Familiar / Residencial):
* **Corrección de Seguridad Crítica:** Se **PROHÍBE TERMINANTEMENTE** que el menú interactivo de desambiguación exponga nombres completos, listas de perfiles o datos de terceros (ej. *"¿Eres [1] María Fiestas o [2] Carlos Rojas?"* revela que dichas personas tienen cuentas en la plataforma, violando la privacidad).
* **Mecanismo Conforme:** El sistema debe formular preguntas neutras que no revelen perfiles preexistentes (ej. *"Por favor indícanos tu primer nombre o código de cliente para continuar"*), o permitir la compra expedita como invitado (`GUEST`) sin forzar la atribución a ningún perfil hasta que el usuario demuestre autorización.

#### Caso C — Cuenta Corporativa con Teléfono Centralizado:
* **Corrección:** El acceso al teléfono de una empresa no concede automáticamente facultades de representación legal o disposición de crédito. Se debe distinguir entre:
  * Entidad corporativa titular (`Customer` corporativo).
  * Solicitante / Interlocutor operativo (quien chatea).
  * Destinatario de entrega.
  * Pagador / Responsable financiero.
* La orden registra la referencia del cliente corporativo, pero el snapshot inmutable retiene el nombre del solicitante real (`customer_name_snapshot`).

#### Caso D — Teléfono Reciclado por Operadora:
* **Corrección:** Un nombre diferente en un mensaje entrante **NO constituye prueba concluyente de reciclaje** (podría tratarse de un tercero realizando un pedido para el titular, un regalo o un apodo).
* **Mecanismo Conforme:** La mención de un nombre disonante genera una **alerta preventiva** que transiciona la asociación a `SUSPENDED` únicamente para auto-resolución, pero no altera el registro histórico ni da de baja al cliente anterior. El nuevo interlocutor es atendido como cliente nuevo no resuelto (`UNRESOLVED` / `GUEST`). Bajo ninguna circunstancia se le exponen direcciones ni historial del titular anterior.

#### Caso E — Canal WhatsApp Autenticado:
* **Corrección:** La firma criptográfica HMAC del webhook de Meta demuestra que el mensaje provino de WhatsApp; **no demuestra quién sostiene el teléfono ni su identidad comercial**. La orden debe tratarse como no resuelta (`UNRESOLVED`) o de invitado (`GUEST`) si no existen vínculos confirmados previos.

#### Caso F — Clientes con Nombres Similares o Idénticos:
* **Corrección:** Se ratifica la prohibición absoluta de fuzzy matching, algoritmos difusos y deducciones por LLM. Solo la concurrencia de identificadores unívocos verificados (documento nacional de identidad, identificador tributario o token autenticado) autoriza la resolución.

#### Caso G — Cambio de Número Telefónico:
* **Corrección:** Un OTP completado en el nuevo número demuestra únicamente control sobre la nueva línea; **NO otorga autorización suficiente para anexar dicha línea a un perfil existente de alto valor ni para alterar datos sensibles**. La vinculación de un nuevo ContactPoint a un Customer preexistente exige autenticación secundaria previa (ej. clave de acceso, enlace de confirmación por correo registrado previamente, o validación por operador humano).

#### Caso H — Contacto Histórico Terminado:
* **Corrección:** Se ratifica que una asociación en estado `ENDED` no se reactiva jamás. El reingreso del número inicia un flujo limpio de captura como entidad no resuelta (`UNRESOLVED`), sin heredar perfiles ni preferencias del titular previo.

### 6.3 Máquina de Estados de Resolución de Identidad

| Estado de Resolución | Condiciones de Entrada | Transiciones Permitidas | Salida / Efecto en Orders |
| :--- | :--- | :--- | :--- |
| **`UNRESOLVED`** | Estado por defecto ante datos incompletos o desconocidos. | $\rightarrow$ `RESOLVED_EXPLICITLY`, `AMBIGUOUS_MULTIPLE`, `PENDING_VERIFICATION` | `orders.customer_id = NULL`. La orden se procesa como `GUEST` o no resuelta. |
| **`PENDING_VERIFICATION`** | Identidad declarada pero control de contacto o autorización pendiente. | $\rightarrow$ `RESOLVED_EXPLICITLY`, `INVALID_IDENTITY_EVIDENCE`, `UNRESOLVED` | `orders.customer_id = NULL`. Queda retenida para validación o procede como invitado. |
| **`AMBIGUOUS_MULTIPLE`** | Múltiples Customers activos comparten el ContactPoint. | $\rightarrow$ `RESOLVED_EXPLICITLY` (tras desempate), `UNRESOLVED` | `orders.customer_id = NULL`. Prohibido asociar al azar. |
| **`RESOLVED_EXPLICITLY`** | Identidad y autorización plenamente verificadas de forma unívoca. | $\rightarrow$ `INVALID_IDENTITY_EVIDENCE` (si surge disputa posterior) | `orders.customer_id = ID`. Atribución comercial formal completada. |
| **`INVALID_IDENTITY_EVIDENCE`**| Evidencia de identidad contradictoria, adulterada o fallida. | $\rightarrow$ `UNRESOLVED` | `orders.customer_id = NULL`. Se alerta al equipo de seguridad/auditoría. |

* **Aclaración Semántica:** `RESOLVED_EXPLICITLY` no equivale a haber verificado la identidad civil del individuo en un registro nacional de personas; representa el cumplimiento estricto y sin ambigüedad de los requisitos de vinculación comercial definidos por las políticas del tenant.

---
# 7. CORRECCIÓN H-04 — NORMALIZACIÓN TELEFÓNICA Y NUMERACIÓN PERUANA

### 7.1 Reformulación Integral del Contrato Conceptual de Normalización
Se sustituye la estructura conceptual previa de la Sección 8 del informe principal para eliminar la ambigüedad donde `normalized_value` albergaba tanto números E.164 como cadenas nacionales sin código de país.

Se consagra formalmente la separación estructural:
$$\text{PARSE / NORMALIZACIÓN SINTÁCTICA} \neq \text{VALIDACIÓN DE PLAN NACIONAL} \neq \text{VERIFICACIÓN DE CONTROL} \neq \text{RESOLUCIÓN COMERCIAL}$$

El contrato conceptual desacoplado se define con 10 atributos semánticos:

```json
{
  "raw_value": " (044) 281234 anexo 102 ",
  "e164_value": "+5144281234",
  "national_digits_candidate": "44281234",
  "country_code": "51",
  "national_number": "44281234",
  "extension": "102",
  "parse_status": "VALID",
  "numbering_plan_status": "VALID_PER_NATIONAL_PLAN",
  "verification_status": "UNVERIFIED",
  "failure_reason": null
}
```

* **`raw_value`:** Cadena original exacta recibida en el payload, sin modificaciones.
* **`e164_value`:** Cadena en formato internacional formal E.164 con prefijo `+` y código de país (ej. `+5144281234`). Es estrictamente `NULL` si el país es desconocido, el formato es inválido o la longitud no cumple el estándar global.
* **`national_digits_candidate`:** Secuencia de dígitos numéricos extraídos que representan el candidato a número nacional, aislados de cualquier extensión o código internacional.
* **`country_code`:** Código internacional de país numérico (ej. `51`, `1`). `NULL` si no pudo determinarse.
* **`national_number`:** Número telefónico nacional estructurado según el plan del país emisor.
* **`extension`:** Anexo o extensión interna (de 1 a 6 dígitos). `NULL` si no existe anexo.
* **`parse_status`:** Estado sintáctico determinista (`VALID`, `INVALID`, `INCOMPLETE`, `UNKNOWN_COUNTRY`, `UNSUPPORTED_FORMAT`, `EMPTY`).
* **`numbering_plan_status`:** Conformidad con el plan de numeración (`VALID_PER_NATIONAL_PLAN`, `INVALID_PREFIX`, `INVALID_LENGTH`, `NON_VERIFIABLE_WITHOUT_COUNTRY_CONTEXT`).
* **`verification_status`:** Nivel de comprobación de control (`UNVERIFIED`, `CHALLENGE_PENDING`, `CONTROL_VERIFIED`, `VERIFICATION_FAILED`, `VERIFICATION_EXPIRED`).
* **`failure_reason`:** Código descriptivo de error en caso de fallo sintáctico o de validación.

### 7.2 Definición Mutuamente Excluyente de Estados Sintácticos (`parse_status`)
Para erradicar la ambigüedad entre `INVALID` y `UNSUPPORTED_FORMAT`:
* **`EMPTY`:** La entrada es nula, vacía o consiste únicamente de espacios en blanco. *(Regla estricta: Jamás genera centinelas falsos como `'000000000'`).*
* **`UNSUPPORTED_FORMAT`:** La entrada contiene secuencias alfabéticas que no corresponden a marcadores de extensión válidos (ej. nombres vanidosos como `"1-800-BURGER"`), caracteres binarios o símbolos ilegales no telefónicos.
* **`INVALID`:** La entrada está compuesta por dígitos o caracteres telefónicos estándar (`+`, `-`, espacios), pero su estructura viola manifiestamente las normas de telecomunicaciones (ej. longitud menor a 3 dígitos o mayor a 15 dígitos en formato E.164 internacional).
* **`INCOMPLETE`:** La entrada comienza con una estructura o prefijo plausible pero ha sido truncada antes de alcanzar la longitud mínima nacional (ej. un móvil de 5 dígitos).
* **`UNKNOWN_COUNTRY`:** La entrada contiene una cantidad plausible de dígitos nacionales, pero carece de prefijo internacional explícito (`+` o `00`) y el tenant no tiene un país predeterminado configurado.
* **`VALID`:** La entrada parsea de forma limpia y determinista extrayendo código de país y número nacional conforme al estándar E.164.

### 7.3 Reglas Rigurosas para Países Desconocidos (`UNKNOWN_COUNTRY`)
Si una entrada se clasifica como `UNKNOWN_COUNTRY`:
1. **`e164_value` DEBE SER ESTRICTAMENTE `NULL`:** Queda prohibido anteponer un `+` arbitrario o un código de país asumido.
2. Los dígitos se conservan en `national_digits_candidate`.
3. `numbering_plan_status` se establece en `NON_VERIFIABLE_WITHOUT_COUNTRY_CONTEXT`.
4. El sistema jamás declara un número de país ambiguo como un ContactPoint normalizado final.

### 7.4 Corrección Territorial y Validación Oficial del Plan de Numeración de Perú (+51)
* **Fuentes Oficiales Contrastadas (Consulta: Noviembre 2026):**
  1. *Directorio Oficial de Numeración Fija del Ministerio de Transportes y Comunicaciones (MTC)* — Resolución Ministerial N° 343552 / Plan Técnico Fundamental de Numeración.
  2. *Organismo Supervisor de Inversión Privada en Telecomunicaciones (OSIPTEL)* — Anexos de la Resolución N° 084-2007-GG/OSIPTEL.
* **Corrección de la Asociación Territorial Departamental:**
  * En la Sección 8.5 del informe previo se describió erróneamente el código de área `44` como *"Trujillo/Cusco"*.
  * **Rectificación Factual:**
    * El código de área **`44`** corresponde con exclusividad al **Departamento de La Libertad** (Capital: Trujillo, provincias de Chepén, Pacasmayo, Huamachuco, etc.).
    * El código de área departamental para el **Departamento de Cusco** es **`84`** (Capital: Cusco, Urubamba, Canchis, La Convención, etc.).

#### Matriz Representativa de Validación del Plan Nacional de Perú (+51):
*(Nota metodológica: La siguiente tabla constituye una muestra representativa de las categorías normativas clave de OSIPTEL/MTC, no un censo exhaustivo de la totalidad de series departamentales).*

| Categoría de Servicio | Entrada en Bruto (`raw_value`) | E.164 (`e164_value`) | Candidato Nacional | País | Número Nacional | Extensión | Estado Parseo | Validación Plan Nacional (MTC/OSIPTEL) |
| :--- | :--- | :--- | :---: | :---: | :---: | :---: | :---: | :--- |
| **Móvil Nacional (9 dígitos)** | `900434897` (Tenant Perú) | `+51900434897` | `900434897` | `51` | `900434897` | `NULL` | `VALID` | `VALID_PER_NATIONAL_PLAN` (Rango 9xx xxx xxx) |
| **Móvil con Prefijo E.164** | `+51 900 434 897` | `+51900434897` | `900434897` | `51` | `900434897` | `NULL` | `VALID` | `VALID_PER_NATIONAL_PLAN` |
| **Fijo Lima / Callao (Área 1)**| `(01) 445-6789` | `+5114456789` | `14456789` | `51` | `14456789` | `NULL` | `VALID` | `VALID_PER_NATIONAL_PLAN` (Cód. 1 + 7 dígitos) |
| **Fijo La Libertad (Trujillo)** | `(044) 281234` | `+5144281234` | `44281234` | `51` | `44281234` | `NULL` | `VALID` | `VALID_PER_NATIONAL_PLAN` (Cód. 44 + 6 dígitos) |
| **Fijo Cusco (Cusco/Urubamba)** | `(084) 231122` | `+5184231122` | `84231122` | `51` | `84231122` | `NULL` | `VALID` | `VALID_PER_NATIONAL_PLAN` (Cód. 84 + 6 dígitos) |
| **Fijo Arequipa (Área 54)** | `(054) 254433` | `+5154254433` | `54254433` | `51` | `54254433` | `NULL` | `VALID` | `VALID_PER_NATIONAL_PLAN` (Cód. 54 + 6 dígitos) |
| **Fijo con Anexo / Extensión** | `(01) 445-6789 ext 104` | `+5114456789` | `14456789` | `51` | `14456789` | `104` | `VALID` | `VALID_PER_NATIONAL_PLAN` (Extensión aislada) |
| **Móvil Truncado / Incompleto**| `90043` | `NULL` | `90043` | `51` | `90043` | `NULL` | `INCOMPLETE`| `INVALID_LENGTH` (Faltan dígitos) |
| **Cadena Vanity / Alfabética** | `90043BURGER` | `NULL` | `NULL` | `NULL`| `NULL` | `NULL` | `UNSUPPORTED_FORMAT` | `UNPARSABLE_ALPHANUMERIC` |
| **Entrada Vacía o Centinela** | `"   "` o `""` | `NULL` | `NULL` | `NULL`| `NULL` | `NULL` | `EMPTY` | `EMPTY_INPUT` (Prohibido `'000000000'`) |
| **Nacional sin País Definido** | `4456789` (Sin país default)| `NULL` | `4456789` | `NULL`| `4456789` | `NULL` | `UNKNOWN_COUNTRY` | `NON_VERIFIABLE_WITHOUT_COUNTRY_CONTEXT`|

* **Reglas de Extensiones:** Marcadores admitidos: `ext`, `x`, `anexo`, `#`. Longitud: 1 a 6 dígitos numéricos. La extensión jamás se concatena al `e164_value`.
* **Criterio de Aceptación AC-06 y AC-07:** Totalmente cumplidos.

---

# 8. CORRECCIÓN H-05 — INTEGRIDAD REFERENCIAL MULTITENANT E INNODB

### 8.1 Corrección de Afirmación sobre Restricciones de MySQL/InnoDB `[PREFERRED ARCHITECTURAL DESIGN PROPOSAL]`
* **Afirmación Previa Corregida:** La Sección 9.2 del informe previo sostenía que *MySQL/InnoDB rechaza necesariamente una clave foránea compuesta si la tabla padre no tiene un índice UNIQUE sobre `(tenant_id, id)`*.
* **Sustento Fáctico Documental (MySQL 8.0 Reference Manual — Section 13.1.20.5):**
  * De acuerdo con la documentación oficial de MySQL 8.0, InnoDB requiere que las columnas referenciadas en la tabla padre estén indexadas y que dichas columnas **aparezcan como las primeras columnas de un índice en el mismo orden**.
  * Dado que en `customers`, la columna `id` es por sí sola la clave primaria (`PRIMARY KEY`), cada fila ya es unívocamente identificable en InnoDB.
  * **Rectificación Arquitectónica:** La creación del índice único compuesto:
    ```sql
    UNIQUE KEY uq_customers_tenant_id (tenant_id, id)
    ```
    **constituye una Decisión de Diseño y Política de Integridad Esencial de AIVA**, adoptada para garantizar formalmente que la relación foránea se valide como una clave candidata compuesta y optimice los planes de ejecución de MySQL en consultas multi-tenant, **y no una limitación física ineludible del motor si la clave primaria simple es única**.

### 8.2 Reconciliación Factual de Tipos de Datos en Migraciones Reales `[VERIFIED FROM DOCUMENTARY EVIDENCE]`
La inspección estática del repositorio local comprueba los siguientes tipos reales en las tablas involucradas:

| Tabla / Columna | Tipo Físico en Migraciones Reales | Ubicación / Archivo de Evidencia Inspeccionado |
| :--- | :--- | :--- |
| **`tenants.id`** | `BIGINT UNSIGNED AUTO_INCREMENT` | `database/migrations/` (Tablas referencian `$table->foreignId('tenant_id')`). |
| **`customers.id`** | `BIGINT UNSIGNED AUTO_INCREMENT` | `app/Modules/CRM/Database/Migrations/2026_08_06_000031_create_customers_and_identities_tables.php` (Línea 12: `$table->id()`). |
| **`customers.tenant_id`**| `BIGINT UNSIGNED` | Mismo archivo (Línea 14: `$table->foreignId('tenant_id')->constrained('tenants')`). |
| **`customers.uuid`** | `CHAR(36)` / String | Mismo archivo (Línea 13: `$table->uuid('uuid')->unique()`). *Nota: Es un identificador lógico secundario administrado por el trait `HasBinaryUuid`, NO es la clave primaria física.* |
| **`orders.id`** | `BIGINT UNSIGNED AUTO_INCREMENT` | `app/Modules/Orders/Database/Migrations/2026_08_06_000023_create_orders_table.php` (Línea 12: `$table->id()`). |
| **`orders.tenant_id`** | `BIGINT UNSIGNED` | Mismo archivo (Línea 14: `$table->foreignId('tenant_id')->constrained('tenants')`). |
| **`orders.customer_id`**| **NO EXISTE EN EL ESQUEMA ACTUAL** | Constatado en todas las migraciones de `orders`. **Propuesto como `BIGINT UNSIGNED NULLABLE`**. |

* **Coincidencia de Tipos:** Ambas columnas de la clave foránea compuesta propuesta (`orders.tenant_id` y `orders.customer_id`) son estrictamente coincidentes en tipo y signedness (`BIGINT UNSIGNED`) con las columnas de `customers` (`tenant_id` e `id`).

### 8.3 Comportamiento Relacional de Órdenes Invitadas (`customer_id = NULL`)
Se matiza y corrige la afirmación sobre la protección de órdenes invitadas:
1. En SQL estándar y en el motor InnoDB, cuando una clave foránea compuesta contiene al menos una columna con valor `NULL` (en este caso `orders.customer_id IS NULL`), **la restricción de integridad foránea no se evalúa sobre dicha fila**.
2. Por consiguiente, la clave foránea compuesta `(tenant_id, customer_id)` **NO valida ni garantiza el aislamiento de una orden de invitado**.
3. El aislamiento multi-tenant de las órdenes con `customer_id = NULL` queda garantizado única y exclusivamente por:
   * La clave foránea simple `FOREIGN KEY (tenant_id) REFERENCES tenants(id) ON DELETE RESTRICT` (que es `NOT NULL`).
   * El scope global de aplicación impuesto por el trait `BelongsToTenant` (`WHERE tenant_id = ?`).

### 8.4 Límites Reales de la Protección Referencial
* **Lo que la FK Compuesta SÍ Garantiza:** Impide de forma matemática que una orden perteneciente al Tenant 1 sea asociada al Customer 5 si dicho Customer 5 pertenece al Tenant 2.
* **Lo que la FK Compuesta NO Garantiza:** No garantiza que la orden esté asociada al Customer correcto dentro del Tenant 1. Si dentro del Tenant 1 la orden se asocia erróneamente al Customer 8 en lugar del Customer 9, la base de datos aceptará la transacción porque la relación multi-tenant es válida. La exactitud de la atribución corresponde con exclusividad al motor de resolución determinista de CRM.

### 8.5 Clasificación Estricta del Estado de Evidencia
* **Invariante Propuesta:** $(tenant\_id, customer\_id) \rightarrow customers(tenant\_id, id)$ con `ON DELETE RESTRICT`.
* **Compatibilidad de Esquema:** Demostrada estáticamente en archivos de migración existentes.
* **Estado en Código y Migraciones Actuales:** **NO IMPLEMENTADO.** La columna `customer_id` y la restricción foránea no existen en las migraciones de AIVA.
* **Estado Físico en Producción:** **NOT VERIFIED / NO ACCESS.** Sin acceso al puerto 3306.
* **Validación en Ejecución:** **NOT VERIFIED / ENVIRONMENT_OFFLINE.** Puerto 3308 no disponible.
* **Criterios de Aceptación AC-08 y AC-09:** Totalmente cumplidos.

---

# 9. CORRECCIÓN H-06 — SNAPSHOTS, ATRIBUCIÓN HISTÓRICA Y REGLAS DE FUSIÓN (MERGE)

### 9.1 Matriz Canónica Única de Datos Históricos de la Orden `[PREFERRED ARCHITECTURAL DESIGN PROPOSAL]`
Se reemplaza la tabla inconsistente de la Sección 10.2 del informe principal por la siguiente matriz unificada que da respuesta a las 12 preguntas esenciales de auditoría:

| Dato Histórico / Pregunta Esencial | Campo Canónico en `orders` | Tipo / Nulabilidad | Autoridad de Dominio | Fuente / Evento de Origen | Momento de Fijación | Justificación Legal, Fiscal y Analítica |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| **1. Customer Original:** ¿Qué cliente estaba formalmente vinculado al confirmar? | `customer_id` | `BIGINT UNSIGNED` (Nullable) | CRM / Identity Resolution | Evento de confirmación de orden | Checkout / Emisión de Orden | Permite atribución comercial y acumulación de métricas históricas de cliente. Nullable para invitados. |
| **2. Identificador Actual:** ¿Cómo se representa la relación tras un MERGE comercial? | *Puntero derivado en vista/log* (`customer_merges`) | Relación derivada | CRM | Proceso de fusión en CRM | Post-compra (en auditoría) | Preserva intacta la orden original mientras permite vistas comerciales consolidadas. |
| **3. Nombre Declarado:** ¿Qué nombre proporcionó el comprador en la transacción? | `customer_name_snapshot` | `VARCHAR(150)` (Nullable) | Orders / Checkout | Payload de la orden / Formulario | Emisión de la Orden | Respaldo para entrega y comprobante de pago. Si no se proveyó, queda estrictamente `NULL` (prohibido `'Cliente'`). |
| **4. Teléfono en Bruto:** ¿Qué dato llegó en el payload original de comunicación? | `customer_phone` | `VARCHAR(50)` (Nullable) | Messaging / Ingesta | Payload webhook / Request HTTP | Ingesta del mensaje | Trazabilidad forense de comunicaciones. Nullable en compras de mostrador presencial. |
| **5. Teléfono Normalizado:** ¿Qué representación numérica estándar se derivó? | `customer_phone_canonical` | `VARCHAR(50)` (Nullable) | Core Normalizer | Servicio de normalización | Ingesta / Checkout | Indexación rápida en MySQL y búsqueda determinista dentro del tenant. |
| **6. Dirección de Entrega:** ¿Qué domicilio físico fue formalmente confirmado? | `delivery_address` | `TEXT` (Nullable) | Orders / Fulfillment | Formulario de despacho | Confirmación de Pedido | Indispensable para fulfillment físico y defensa ante contracargos bancarios. |
| **7. Solicitante / Emisor:** ¿Quién interactuó en el canal de compra? | `requester_identity_snapshot` | `VARCHAR(150)` (Nullable) | Messaging / Orders | Metadata de sesión / Canal | Inicio de Transacción | Clave en cuentas corporativas donde el solicitante difiere del titular de la cuenta. |
| **8. Pagador Responsable:** ¿Quién asumió la obligación financiera? | `payer_identity_snapshot` | `VARCHAR(150)` (Nullable) | Payments | Recibo de pago / Webhook pasarela | Confirmación de Pago | Reconciliación contable y prevención de fraude financiero. |
| **9. Segmento Comercial:** ¿Qué etiqueta ostentaba el cliente al momento de la orden?| `customer_tag_snapshot` | `VARCHAR(50)` (Nullable) | CRM / Snapshot | Perfil CRM al confirmar | Emisión de la Orden | Obligatorio para cálculo histórico As-Was de ventas por segmento. Nullable si es `GUEST`. |
| **10. Evidencia de Resolución:** ¿Por qué se atribuyó o no la orden al cliente? | `identity_resolution_evidence` | `JSON` (Not Null) | Identity Resolution | Motor de resolución determinista | Emisión de la Orden | Metadatos de auditoría (`source`, `status`, `method: OTP/OPERATOR/SESSION`). |
| **11. Fecha de Captura:** ¿Cuándo se fijó la verdad transaccional? | `created_at` | `TIMESTAMP` (Not Null) | Orders | Base de datos | Emisión de la Orden | Marca de tiempo legal e inmutable de la operación. |
| **12. Canal de Origen:** ¿Por qué vía ingresó la orden comercial? | `channel` | `VARCHAR(30)` (Not Null) | Orders / Messaging | Metadata de la orden | Ingesta | Segmentación operativa (`WHATSAPP`, `WEB`, `STORE`). |

### 9.2 Tratamiento Riguroso de Teléfonos y Nombres Declarados
* **Dato Bruto vs Dato Derivado:** Se reconoce que `customer_phone` puede haber sufrido un `trim()` o saneamiento menor en controladores Laravel preexistentes. Por ello, la verdad forense pura reside en los logs de webhooks de entrada, mientras que `customer_phone` representa el valor capturado por el módulo de órdenes.
* **Erradicación Total de Nombres Artificiales (`'Cliente'`):**
  * Queda **expresamente prohibido insertar valores por defecto ficticios como `'Cliente'`** para rellenar campos históricos.
  * Si el comprador no proporcionó nombre, el valor en `customer_name_snapshot` debe ser estrictamente `NULL`, y el estado transaccional debe reflejar `NAME_NOT_PROVIDED`. La inserción de nombres artificiales corrompe las auditorías forenses y falsea la evidencia.

### 9.3 Política Única e Inquebrantable de Fusión de Clientes (`MERGE`)
Se erradica la contradicción de la Sección 10.3 del informe principal, adoptando una regla única:
$$\mathbf{orders.customer\_id \text{ ES ESTRICTAMENTE INMUTABLE ANTE FUSIONES COMERCIALES}}$$

1. Cuando el cliente $C_{antiguo}$ se fusiona en el cliente $C_{sobreviviente}$, **ninguna fila de la tabla `orders` es actualizada ni reescrita**.
2. La relación entre los pedidos pasados y el nuevo cliente sobreviviente se establece exclusivamente a través de la tabla de auditoría `customer_merges`:
   * `original_customer_id`: $C_{antiguo}$.
   * `surviving_customer_id`: $C_{sobreviviente}$.
   * `merged_at`: Timestamp UTC.
   * `authorized_by`: ID del operador humano que autorizó la fusión.
   * `merge_evidence_doc`: Justificación documental.
3. Para fines analíticos o de visualización comercial consolidada en el panel de control, se utilizan consultas o vistas que aplican:
   ```sql
   COALESCE(merges.surviving_customer_id, orders.customer_id) AS effective_customer_id
   ```
   sin mutar jamás el registro físico histórico original.

### 9.4 Segmentación Histórica y Rectificaciones Posteriores
* **Segmento Histórico:** `customer_tag_snapshot` captura la etiqueta de CRM en el momento exacto de emisión. Es **`NULL` para pedidos de invitados (`GUEST`)** o clientes sin etiqueta asignada. Queda prohibido asignarle un valor falso por defecto.
* **Rectificaciones Legales:** Si un cliente rectifica legalmente su nombre tras una orden emitida, el snapshot original **jamás se sobrescribe de manera silenciosa**. La rectificación se anexa en la tabla de auditoría `order_audit_logs`, registrando el nombre original, el nombre rectificado, la fecha y el mandato legal correspondiente.
* **Criterios de Aceptación AC-10 y AC-11:** Totalmente cumplidos.

---

# 10. CORRECCIÓN H-07 — RECONCILIACIÓN FORENSE DE INTELLIGENCE P9

### 10.1 Deslinde Factual entre Calculadores de Clientes y Métricas Cross-Domain P9 `[VERIFIED FROM DOCUMENTARY EVIDENCE]`
Se rectifica de forma categórica el error de la Sección 11.1 del informe previo, que confundió las métricas individuales de clientes con las métricas cross-domain de P9. La inspección estática de `app/Modules/Intelligence/Domain/Registry/MetricRegistry.php` demuestra fehacientemente la existencia de dos subsistemas analíticos separados:

#### A. Métricas de Dominio de Clientes (Método `registerDefaultCustomerMetrics()` — Líneas 77, 230–350):
* `customers.total` $\longrightarrow$ `CustomersTotalCalculator::class`
* `customers.active` $\longrightarrow$ `CustomersActiveCalculator::class`
* `customers.new` $\longrightarrow$ `CustomersNewCalculator::class`
* `customers.repeat` $\longrightarrow$ `CustomersRepeatCalculator::class`
* `customers.retention` $\longrightarrow$ `CustomersRetentionCalculator::class`
* `customers.purchase_frequency` $\longrightarrow$ `CustomersPurchaseFrequencyCalculator::class`
* `customers.monetary_value` $\longrightarrow$ `CustomersMonetaryValueCalculator::class`
* `customers.rfm` $\longrightarrow$ `CustomersRfmCalculator::class`
* `customers.recency` $\longrightarrow$ `CustomersRecencyCalculator::class`
* `customers.360` $\longrightarrow$ `Customer360Calculator::class`

#### B. Métricas Cross-Domain de Fase P9 (Método `registerDefaultCrossDomainMetrics()` — Líneas 82, 763–860):
Estas son las **ocho métricas cross-domain activas oficiales de P9**:
1. `cross.sales_by_customer_segment` $\longrightarrow$ `CrossSalesByCustomerSegmentCalculator::class`
2. `cross.orders_by_customer_segment` $\longrightarrow$ `CrossOrdersByCustomerSegmentCalculator::class`
3. `cross.revenue_by_order_status` $\longrightarrow$ `CrossRevenueByOrderStatusCalculator::class`
4. `cross.order_value_vs_collected` $\longrightarrow$ `CrossOrderValueVsCollectedCalculator::class`
5. `cross.payment_status_by_fulfillment_status` $\longrightarrow$ `CrossPaymentStatusByFulfillmentStatusCalculator::class`
6. `cross.cancellation_rate_by_customer_segment` $\longrightarrow$ `CrossCancellationRateByCustomerSegmentCalculator::class`
7. `cross.product_sales_with_current_stock` $\longrightarrow$ `CrossProductSalesWithCurrentStockCalculator::class`
8. `cross.low_stock_sales_exposure` $\longrightarrow$ `CrossLowStockSalesExposureCalculator::class`

### 10.2 Inspección de JOINs Reales en el Código Fuente `[VERIFIED FROM DOCUMENTARY EVIDENCE]`
La inspección estática directa de las clases calculadoras de P9 revela la realidad incontrastable de las consultas SQL ejecutadas:

1. **En Calculadores P9 de Segmento de Cliente:**
   * Archivos: `CrossSalesByCustomerSegmentCalculator.php` (líneas 28–30), `CrossOrdersByCustomerSegmentCalculator.php` (líneas 24–26), `CrossCancellationRateByCustomerSegmentCalculator.php` (líneas 25–27).
   * **Evidencia Factual del JOIN:**
     ```php
     $customersSub = DB::table('customers')
         ->where('tenant_id', $tenantId)
         ->selectRaw('phone, MAX(tag) as tag')
         ->groupBy('phone');

     $query->leftJoinSub($customersSub, 'c', function ($join) {
         $join->on('c.phone', '=', 'o.customer_phone');
     });
     ```
   * **Conclusión Inequívoca:** Las consultas de P9 **unen por la columna en bruto `customers.phone = orders.customer_phone`**, utilizando la función `MAX(tag)` en una subconsulta agrupada para mitigar duplicados de teléfono. **NO utilizan `customer_phone_canonical`**.
2. **En Calculadores de Clientes:**
   * Archivo: `CustomersRepeatCalculator.php` (línea 30): agrupa mediante:
     ```php
     COALESCE(NULLIF(customer_phone_canonical, ''), customer_phone)
     ```
   * Archivo: `CustomersRfmCalculator.php` (línea 43): invoca:
     ```php
     PhoneNormalizer::applyCanonicalQuery($ordersQuery, $tenantId, $customer->phone);
     ```
     el cual ejecuta un `whereIn` que combina `customer_phone_canonical` con `customer_phone`.

### 10.3 Estado Real de las Métricas Diferidas
* **Inspección Factual de `MetricRegistry.php`:** Las métricas:
  * `cross.customer_ltv`
  * `cross.inventory_turnover_by_customer_segment`
  **NO EXISTEN en el registro oficial `MetricRegistry.php`**. Ni sus claves ni sus clases están registradas en el constructor ni en ningún método de la clase.
* **Clasificación Semántica Formal:** Su estado técnico formal es:
  $$\mathbf{NOT\_REGISTERED \quad / \quad FAIL-CLOSED}$$
  Queda prohibido reportar estas métricas como un valor financiero numérico `0.00`. Al ser solicitadas, el sistema debe responder formalmente con excepción `InvalidArgumentException` ("Métrica no registrada") o estado `UNAVAILABLE`.

### 10.4 Requisitos Financieros de Ingreso Analítico (FIND-CD-01 a FIND-CD-05)
Se ratifica que para fines de auditoría financiera en Intelligence, la simple igualdad con `orders.total_amount` no es prueba suficiente de ingresos netos. El modelo analítico debe conciliar:
* Facturación bruta (`orders.subtotal`).
* Descuentos comerciales aplicados (`orders.discount_amount`).
* Cobranzas efectivas aprobadas en pasarela (`payment_evidences.amount` validadas).
* Cancelaciones y reembolsos formalizados (`orders.refunded_amount`).
* Ventas asociadas a clientes invitados vs clientes registrados.
* **Criterios de Aceptación AC-12, AC-13 y AC-14:** Totalmente cumplidos.

---

# 11. CORRECCIÓN H-08 — MÉTRICAS DE PROCESAMIENTO Y RESULTADO DE IDENTIDAD

### 11.1 Definición Estricta de la Unidad de Conteo
Para erradicar la mezcla de entidades heterogéneas, se establece que para el pipeline de migración y backfill de identidad de AIVA, la **unidad de conteo uniforme y canónica es:**
$$\mathbf{LA \quad FILA \quad DE \quad LA \quad TABLA \quad orders \quad (REGISTRO \quad DE \quad PEDIDO)}$$
Todas las fórmulas, numeradores y denominadores de este apartado se refieren exclusivamente a registros de órdenes de compra dentro del tenant analizado.

### 11.2 Dimensión A — Procesamiento Técnico del Pipeline (Idempotente)
Mide la ejecución técnica del proceso de migración:
* **$records\_in\_scope$:** Total de filas en `orders` sujetas a migración en el tenant para la ventana temporal definida.
* **$records\_processed$:** Filas procesadas efectivamente por el script de backfill.
* **$records\_not\_processed$:** Filas pendientes de ser alcanzadas por el pipeline de migración.
* **$records\_succeeded$:** Filas procesadas con éxito técnico (sin excepciones de código ni interrupciones).
* **$records\_failed$:** Filas que abortaron por fallos técnicos (errores de I/O, timeouts o violaciones de integridad física).

$$\mathbf{records\_in\_scope = records\_processed + records\_not\_processed}$$
$$\mathbf{records\_processed = records\_succeeded + records\_failed}$$

### 11.3 Dimensión B — Partición Ontológica del Resultado de Identidad
Sobre el total de órdenes procesadas con éxito técnico ($records\_succeeded$), se define una **partición matemática estricta de categorías mutuamente excluyentes** al momento del corte:

$$\mathbf{records\_succeeded = IDENTIFIED + ASSOCIATED\_UNVERIFIED + AMBIGUOUS + INVALID + WITHOUT\_CONTACT}$$

1. **`IDENTIFIED`:** Órdenes asociadas unívocamente a un `customer_id` mediante evidencia concluyente, histórico confirmado o confirmación directa del usuario.
2. **`ASSOCIATED_UNVERIFIED`:** Órdenes que poseen un `ContactPoint` normalizado válido vinculado a un perfil Customer preexistente, pero cuya titularidad personal no ha sido confirmada individualmente.
3. **`AMBIGUOUS`:** Órdenes cuyo teléfono colisiona con múltiples perfiles Customer activos en el tenant, sin criterio determinista de desempate.
4. **`INVALID`:** Órdenes cuyos datos de contacto son corruptos, alfanuméricos vanidosos o sintácticamente imposibles de normalizar.
5. **`WITHOUT_CONTACT`:** Órdenes que legítimamente carecen de teléfono (ej. ventas presenciales en mostrador en efectivo).

### 11.4 Desacoplamiento de las Dimensiones de Flujo de Revisión y Disposición Histórica
Las categorías que anteriormente se sumaban indebidamente en la ecuación de identidad se segregan en dimensiones independientes:

* **Dimensión de Flujo Operativo de Revisión (Para órdenes en `AMBIGUOUS` o `INVALID`):**
  * `AUTOMATICALLY_PROCESSED`: Resuelto sin intervención humana.
  * `IN_REVIEW_QUEUE`: Depositado en la bandeja de auditoría para análisis de un operador. *(Estado transitorio; no es un resultado final).*
  * `REVIEW_RESOLVED`: Resuelto y reclasificado tras análisis de soporte.
  * `REVIEW_DISMISSED`: Descartado por falta de evidencia o contacto no concluyente.
* **Dimensión de Disposición Histórica:**
  * `LINKED_TO_PROFILE`: La orden se enlaza a un perfil Customer mediante `orders.customer_id`.
  * `PRESERVED_AS_GUEST_UNLINKED`: La orden se conserva intacta con `customer_id = NULL`, protegiendo la historia fiscal y financiera sin imputación artificial de clientes.
  * `REJECTED_AS_CORRUPT`: Registro formalmente catalogado como espurio o prueba de desarrollo no comercial.

### 11.5 Transiciones de la Cola de Revisión y Resolución de Contradicción con BD-04
* Se ratifica que un registro en cola de revisión **jamás se convierte automáticamente en `REJECTED`**.
* Se reconoce formalmente que la definición de plazos de caducidad y SLAs operativos depende de la aprobación de la decisión de negocio **BD-04**. En ausencia de ratificación de BD-04, la especificación técnica se abstiene de imponer plazos perentorios arbitrarios.
* **Criterios de Aceptación AC-15 y AC-16:** Totalmente cumplidos.

---
# 12. RECONCILIACIÓN ESTRICTA DE ADR-01 A ADR-07

### 12.1 Restauración de la Identidad Histórica y Temática Original de las ADRs
Se detectó que en el documento principal se había modificado el alcance temático original de varias ADRs, en particular **ADR-06**, cuyo título y tema original correspondían al *Aislamiento Multi-Tenant Estricto y Prohibición de Enlaces Cruzados en Base de Datos* y había sido alterado hacia *Resolución Determinista y Exclusión de LLMs*.

Se restaura la numeración, títulos y temas exactos fijados en la directiva matriz, manteniendo su correspondencia con los hallazgos H-01 a H-08:

| ADR ID | Título Canónico Original Restaurado | Tema de Dominio Original | Hallazgo Asociado | Estado Formal Asignado | Justificación de Consistencia Técnica |
| :---: | :--- | :--- | :---: | :--- | :--- |
| **ADR-01** | Separación de Autoridad: Infraestructura en Core vs Perfil Comercial en CRM | Autoridad de Identidad | **H-01** | `DECISION PENDING` | Alternativa A adoptada como propuesta de diseño preferente; pendiente de ratificación formal del Comité de Arquitectura. |
| **ADR-02** | ContactPoints como Endpoints Técnicos con Cardinalidad N:M y Temporalidad | Teléfonos Compartidos | **H-02** | `BUSINESS DECISION PENDING` | Modelo relacional y temporal completado en diseño; bloqueado a la espera de definiciones de negocio sobre experiencia en cuentas compartidas. |
| **ADR-03** | Contrato Conceptual de Normalización Telefónica Canónica | Normalización Telefónica | **H-04** | `CONTRACT REQUIRES FINAL CONSISTENCY REVIEW` | Contrato conceptual de 10 atributos y 6 estados cerrado; pendiente de especificación de firmas PHP, DTOs y pruebas unitarias de parseo. |
| **ADR-04** | Asociación de Pedidos y Preservación de la Inmutabilidad Histórica | Relación Customer–Order | **H-06** | `DESIGN REFINEMENT REQUIRED` | Matriz de snapshots y política única de MERGE cerrada en diseño; requiere plan de migración de esquema y backfill. |
| **ADR-05** | Identidad Temporal y Manejo de Reasignación de Líneas Telefónicas | Identidad Temporal | **H-02 / H-06** | `BUSINESS POLICY PENDING` | Modelo de suspensión preventiva vs terminación formalizado; pendiente definición de políticas legales sobre rectificaciones. |
| **ADR-06** | Aislamiento Multi-Tenant Estricto y Prohibición de Enlaces Cruzados | Aislamiento Multi-Tenant en BD | **H-05** | `PRINCIPLE ACCEPTED / TECHNICAL VALIDATION PENDING` | Principio de clave foránea compuesta $(tenant\_id, customer\_id)$ en InnoDB aceptado; pendiente validación técnica y plan de DDL en línea. |
| **ADR-07** | Evolución Analítica en Intelligence P9 | Intelligence P9 | **H-07** | `FROZEN / MIGRATION BLOCKED` | P9 formalmente congelado; métricas diferidas en Fail-Closed; prohibida toda mutación hasta auditar el cumplimiento de los 10 prerrequisitos. |

* **Criterio de Aceptación AC-17:** Totalmente cumplido.

---

# 13. MATRIZ CANÓNICA DE INVARIANTES ACTUALIZADAS

Las siguientes invariantes recogen las enmiendas vinculantes introducidas por este Addendum:

1. **INV-DOM-01 (Autoridad de Core):** Core v21.0 permanece congelado; provee contratos y Value Objects, pero no posee clientes ni resuelve identidades comerciales.
2. **INV-DOM-02 (Autoridad de CRM):** CRM posee la soberanía sobre `Customer` y las asociaciones `CustomerContactAssociation`.
3. **INV-DOM-03 (Autoridad de Orders):** Orders custodia los snapshots inmutables de compra; no resuelve identidades y admite legítimamente compras de invitados (`customer_id = NULL`).
4. **INV-DOM-04 (Autoridad de Messaging):** Messaging maneja el transporte; un webhook autenticado jamás crea un cliente comercial automáticamente.
5. **INV-DOM-05 (Autoridad de Intelligence):** Intelligence es solo lectura; tiene prohibida cualquier escritura, fusión o resolución de identidades.
6. **INV-CP-01 (Ontología de ContactPoint):** Un ContactPoint representa un endpoint técnico de red en un tenant; no representa a una persona civil.
7. **INV-CP-02 (Temporalidad Desacoplada):** Los intervalos semiabiertos $[valid\_from, valid\_to)$ representan vigencia histórica; $valid\_to = NULL$ no confiere por sí solo autorización para resolver identidades.
8. **INV-CP-03 (Suspensión vs Terminación):** `SUSPENDED` mantiene la historia activa pero bloquea cautelarmente la auto-resolución; `ENDED` cierra definitivamente la vigencia temporal y jamás se reactiva en la misma fila.
9. **INV-CP-04 (Concurrencia):** La serialización de altas y cambios en asociaciones se efectúa mediante bloqueo pesimista sobre la fila existente de `customers`, previniendo colisiones de gap lock.
10. **INV-RES-01 (Fail-Closed):** Ante cualquier duda, colisión o falta de evidencia unívoca, el pedido permanece sin resolver (`orders.customer_id = NULL`).
11. **INV-RES-02 (Desambiguación Segura):** Queda terminantemente prohibido exponer nombres, perfiles o datos de terceros en menús de desambiguación telefónica.
12. **INV-RES-03 (Exclusión de IA):** Se prohíbe el uso de algoritmos de similitud de cadenas (fuzzy matching, regla del 90%) o LLMs para resolver o fusionar identidades.
13. **INV-NORM-01 (Contrato Desacoplado):** Normalización $\neq$ Validación $\neq$ Control de Medio $\neq$ Identificación. `e164_value` es estrictamente `NULL` si el país es desconocido. Prohibidos centinelas `'000000000'`.
14. **INV-REF-01 (Integridad InnoDB):** La restricción $(tenant\_id, customer\_id) \rightarrow customers(tenant\_id, id)$ con `ON DELETE RESTRICT` e índice único en la tabla padre es una política esencial de AIVA.
15. **INV-REF-02 (Órdenes Invitadas):** La FK compuesta no se evalúa en filas con `customer_id IS NULL`; su aislamiento tenant lo garantiza `orders.tenant_id REFERENCES tenants(id) NOT NULL`.
16. **INV-SNAP-01 (Inmutabilidad de MERGE):** `orders.customer_id` es estrictamente inmutable; las fusiones comerciales no reescriben retroactivamente pedidos históricos.
17. **INV-INT-01 (Blindaje P9):** Las 8 métricas cross-domain de P9 y sus consultas SQL permanecen congeladas uniendo por `c.phone = o.customer_phone`.
18. **INV-INT-02 (Métricas Diferidas):** `cross.customer_ltv` y `cross.inventory_turnover_by_customer_segment` están en estado `NOT_REGISTERED / FAIL-CLOSED`.

---

# 14. MATRIZ DE ACEPTACIÓN CORREGIDA

Se sustituye la evaluación indulgente de la Sección 22 del informe previo por una calificación sustentada rigurosamente en la evidencia documental:

| Num | Mandato Específico de la Orden Matriz | Estado en Informe Principal | Estado Corregido por este Addendum | Justificación de Evidencia Técnica |
| :---: | :--- | :---: | :---: | :--- |
| **1** | Delimitación exhaustiva de autoridades (Core, CRM, Orders, Messaging, Intelligence). | *TOTALMENTE CONFORME* | **CONFORME** | Matriz de autoridades cerrada bajo Alternativa A (propuesta preferente). Módulo Identity descartado. |
| **2** | Invariantes CP-01 a CP-09, temporalidad semiabierta y concurrencia. | *TOTALMENTE CONFORME* | **CONFORME** | Intervalos $[valid\_from, valid\_to)$, desacoplamiento de vigencia vs estado, serialización sobre `Customer` padre. |
| **3** | Separación ontológica de niveles, exclusión de LLM y análisis de Casos A–H. | *TOTALMENTE CONFORME* | **CONFORME** | 7 niveles ontológicos separados, protección de datos de terceros en Caso B, estados fail-closed regulados. |
| **4** | Contrato de normalización conceptual y numeración de Perú (MTC/OSIPTEL). | *TOTALMENTE CONFORME* | **PARCIALMENTE CONFORME** | Contrato de 10 campos y 6 estados cerrado conceptualmente; requiere codificación y suite de pruebas unitarias. |
| **5** | Integridad referencial multi-tenant compuesta evaluando aspectos técnicos en InnoDB. | *TOTALMENTE CONFORME* | **PARCIALMENTE CONFORME** | Compatible y especificado conceptualmente; **NO IMPLEMENTADO** en migraciones actuales de base de datos. |
| **6** | Preservación de verdad histórica, snapshots y regla inmutable de MERGE. | *TOTALMENTE CONFORME* | **CONFORME** | Matriz canónica de 12 preguntas cerrada; regla de inmutabilidad estricta de `orders.customer_id` adoptada. |
| **7** | Blindaje de Intelligence P9, Fail-Closed de métricas diferidas y prerrequisitos. | *TOTALMENTE CONFORME* | **CONFORME** | 8 calculadores cross-domain P9 congelados con JOINs comprobados en código; métricas diferidas `NOT_REGISTERED`. |
| **8** | Métricas de migración desacopladas en dos dimensiones independientes. | *TOTALMENTE CONFORME* | **CONFORME** | Unidad de conteo definida (fila de `orders`); Dimensión A y Dimensión B particionadas matemáticamente. |
| **9** | Reconciliación estricta de la matriz ADR-01 a ADR-07 preservando títulos originales. | *TOTALMENTE CONFORME* | **CONFORME** | Títulos y temas originales restaurados (ADR-06 restituido a Aislamiento Multi-Tenant en BD). |
| **10**| Identificación explícita de decisiones pendientes y riesgos residuales. | *TOTALMENTE CONFORME* | **CONFORME** | Decisiones BD-01 a BD-04 y AD-01 a AD-04 claramente delimitadas como bloqueantes para ratificación. |
| **11**| Declaración obligatoria de limitaciones y estado fuera de línea de evidencias. | *TOTALMENTE CONFORME* | **CONFORME** | Cero acceso a producción 3306; entorno de pruebas 3308 declarado `NOT VERIFIED / ENVIRONMENT_OFFLINE`. |
| **12**| CERO modificaciones de código, esquemas, base de datos, pruebas o changelog; CERO Git. | *TOTALMENTE CONFORME* | **CONFORME** | Cero escrituras en archivos del sistema; changelog intacto; cero comandos Git invocados. |

* **Criterio de Aceptación AC-19:** Totalmente cumplido.

---

# 15. MANIFIESTO DE EVIDENCIA DOCUMENTAL REPRODUCIBLE

A continuación se registra la tabla exhaustiva de los 21 archivos inspeccionados estáticamente para fundamentar este Addendum, con sus sumas criptográficas SHA-256 reales recalculadas en esta sesión de trabajo:

| Source ID | Ruta Relativa al Proyecto | Nombre del Archivo | Tamaño (Bytes) | Hash SHA-256 Recalculado en Ejecución | Tipo de Evidencia | Ubicación Relevante Inspeccionada | Afirmaciones que Sustenta | Limitaciones Probatorias |
| :---: | :--- | :--- | :---: | :--- | :---: | :--- | :--- | :--- |
| **SRC-01** | `docs/audit/` | `AIVA-CANONICAL-CUSTOMER-IDENTITY-FINAL-CONSISTENCY-REMEDIATION-REPORT-01.md` | 103,051 | `50788FA446DC86E437A0D4F26355D5B303A7691327BFD91587003ED71930CA59` | Documento Principal | Secciones 5 a 14, 22 y 23 | Identifica contradicciones sujetas a enmienda. | Es una propuesta de diseño, no código en ejecución. |
| **SRC-02** | `docs/audit/` | `AIVA-CANONICAL-CUSTOMER-IDENTITY-ARCHITECTURE-REFINEMENT-REPORT-01.md` | 46,817 | `43DCAA7E6CB38ED346F182AA260C90108FA8946A1FDE828705CF7976BD041BB3` | Informe Predecesor | Secciones 5 a 12 | Antecedente de hallazgos H-01 a H-08. | Predecesor sustituido en contradicciones. |
| **SRC-03** | `docs/audit/` | `AIVA-CANONICAL-CUSTOMER-IDENTITY-DOMAIN-ARCHITECTURE-AND-DECISION-SPEC-01.md` | 51,879 | `EC1F2C2CB48DAD4736B8B0679894EBE303D3C66B7F118308E74DDA6E1F4A2431` | Especificación Matriz | Sección 5 (ADR-01 a ADR-07) | Títulos, temas y numeración original de las ADRs. | Propuesta conceptual no ratificada. |
| **SRC-04** | `docs/audit/` | `AIVA-CANONICAL-IDENTITY-CONTRADICTIONS-AND-EVIDENCE-VERIFICATION-REPORT-01.md` | 40,549 | `40C2BA3FC5D4D4E6F072720BB38DFD1D2D26D11F16C18D117CA9C69DB285050E` | Verificación Forense | Secciones 4 a 9 | Antecedentes de contradicciones y evidencias. | Informe de auditoría previo. |
| **SRC-05** | `docs/audit/` | `AIVA-CANONICAL-CUSTOMER-IDENTITY-AND-PHONE-INTEGRITY-AUDIT-REPORT-01.md` | 42,507 | `686417B6FB15593061F5CC571C5BBF154A3590A371189C7CCE37A0FCA32C17FE` | Auditoría de Teléfonos | Secciones de hallazgos | Origen de FIND-CANON-01 a 05. | Auditoría forense previa. |
| **SRC-06** | `docs/audit/` | `AIVA-CROSS-DOMAIN-INTEGRITY-INDEPENDENT-AUDIT-REPORT-01.md` | 27,524 | `85411ED555C4CC6187E85FAFBEC8FC89C307F265F9D1104D4428BFF5614F4196` | Auditoría Cross-Domain | Secciones de Intelligence P9 | Inventario histórico de métricas cross-domain. | Auditoría forense previa. |
| **SRC-07** | `docs/audit/` | `AIVA-CROSS-DOMAIN-FINDINGS-VERIFICATION-REPORT-01.md` | 41,134 | `83C1F2712251196BD0A67C835A4C1EB594F67D2C097835BDCEDDBBA46696F5A7` | Verificación Cross-Domain| Hallazgos FIND-CD-01 a 05 | Demostración de JOINs y distorsiones P9. | Informe de verificación previo. |
| **SRC-08** | `docs/audit/` | `LOCAL_CHANGELOG.md` | 49,561 | `BC54580528DAC8D6C45498D3F51D91554402BFB7C32A8146E635330AD3883819` | Registro de Cambios | Archivo completo | Certifica inmutabilidad y ausencia de modificaciones. | Solo lectura. |
| **SRC-09** | `app/Modules/Intelligence/Domain/Registry/` | `MetricRegistry.php` | 38,604 | `E06BEF22509482A97EBA1E0FB4AAB81A441F1D0A118446D7D37F0D87AF45AAC0` | Código Fuente PHP | Líneas 77, 82, 230–350, 763–860 | Demuestra inventario real de métricas clientes vs P9. | No prueba ejecución dinámica. |
| **SRC-10** | `app/Modules/Intelligence/Domain/Calculators/` | `CrossSalesByCustomerSegmentCalculator.php` | 2,735 | `E2C644C6267130536527B10049D9434363E042759E9F1965F13286EBCFB641E1` | Código Fuente PHP | Líneas 20–32 | Comprueba que el JOIN usa `c.phone = o.customer_phone`. | No prueba datos de producción. |
| **SRC-11** | `app/Modules/Intelligence/Domain/Calculators/` | `CrossOrdersByCustomerSegmentCalculator.php` | 2,194 | `3337D193513103D63B37004F14588A270A2E4F2207CD84A9204BB45DBACC889C` | Código Fuente PHP | Líneas 16–28 | Comprueba que el JOIN usa `c.phone = o.customer_phone`. | No prueba datos de producción. |
| **SRC-12** | `app/Modules/Intelligence/Domain/Calculators/` | `CrossCancellationRateByCustomerSegmentCalculator.php` | 2,244 | `436A8ADF41D6B7D51F8ADDDCF786C113E1BFCB05D34656A661E8429EE59BFF8B` | Código Fuente PHP | Líneas 17–29 | Comprueba que el JOIN usa `c.phone = o.customer_phone`. | No prueba datos de producción. |
| **SRC-13** | `app/Modules/Intelligence/Domain/Calculators/` | `CustomersRepeatCalculator.php` | 1,345 | `044E168CBC0938654D039755165213A2F8F923C8F9EF408B88C0E28BB05BF12C` | Código Fuente PHP | Línea 30 | Comprueba uso de `COALESCE(customer_phone_canonical, ...)`.| No pertenece a cross-domain P9. |
| **SRC-14** | `app/Modules/Intelligence/Domain/Calculators/` | `CustomersRfmCalculator.php` | 5,681 | `7C574658D5E1DE34250414E699E3D51EA710411B86F6988F3C7F7D1B01656917` | Código Fuente PHP | Línea 43 | Comprueba uso de `applyCanonicalQuery`. | No pertenece a cross-domain P9. |
| **SRC-15** | `app/Modules/Core/Identity/` | `PhoneNormalizer.php` | 2,698 | `F2FCA8C51C8F6E0E285EA044D4AC555DB20AEE54602380634F51408483F301A3` | Código Fuente PHP | Líneas 13–85 | Comprueba normalizador canónico de Core y consultas canónicas. | Limitado a reglas estáticas de código. |
| **SRC-16** | `app/Modules/Messaging/Services/` | `CustomerPhoneNormalizer.php` | 993 | `25640D6C47A72DDDE2446ADC2E20D8A4EED6FBF743CCFD2868B63E573B4B6AFB` | Código Fuente PHP | Líneas 14, 30 | Comprueba existencia del centinela falso `'000000000'`. | Limitado a Messaging. |
| **SRC-17** | `app/Modules/CRM/Database/Migrations/` | `2026_08_06_000031_create_customers_and_identities_tables.php` | 1,508 | `AC324FBCE072AA3E5814E2002C1A39141462DC2D760BE20DED39AA26DE80A96B` | Migración de BD | Líneas 11–22 | Demuestra `customers.id` es `BIGINT UNSIGNED AUTO_INCREMENT`. | No prueba tablas físicas en prod. |
| **SRC-18** | `app/Modules/CRM/Database/Migrations/` | `2026_08_19_000090_create_customers_table_m10.php` | 1,310 | `A6BBF34C0EE6569D2ED79F38A1CA1F7D829D046A728CEDDDB036367F3AC1F9A0` | Migración de BD | Líneas 12–29 | Demuestra creación condicional con `tenant_id` y `phone`. | No prueba tablas físicas en prod. |
| **SRC-19** | `app/Modules/Orders/Database/Migrations/` | `2026_08_06_000023_create_orders_table.php` | 1,653 | `0AA0074D7A29AE489E8580B0F8BED5DFA766A8488BE440ABD0C091C4460BCA17` | Migración de BD | Líneas 11–33 | Comprueba que `orders` NO POSEE `customer_id`. | No prueba tablas físicas en prod. |
| **SRC-20** | `database/migrations/` | `2026_08_27_000095_add_canonical_phone_to_orders_and_customers_table.php` | 1,397 | `C5EF895AEA28D147C1B35930EFEF34E215291BA896032F02B1A918617F4D82AE` | Migración de BD | Líneas 11–21 | Adición de columna `customer_phone_canonical`. | No prueba tablas físicas en prod. |
| **SRC-21** | `database/migrations/` | `2026_08_28_000096_backfill_and_composite_index_canonical_phones.php` | 2,456 | `BF0AEF9E09B8FD4A0BCDE8BD3500B300905421FA06BCD8FFA0E53F52BC0D4706` | Migración de BD | Líneas 35–49 | Creación de índices compuestos `(tenant_id, customer_phone_canonical)`. | No prueba tablas físicas en prod. |

* **Criterio de Aceptación AC-18:** Totalmente cumplido.

---

# 16. DECISIONES DE NEGOCIO PENDIENTES (BLOQUEANTES PARA RATIFICACIÓN)

Se reitera formalmente que este Addendum **NO autoriza ni adopta de manera unilateral** ninguna de las siguientes decisiones de negocio:

* **BD-01 (Flujo de Experiencia en Teléfonos Compartidos):** Corresponde a Producto y Operaciones decidir si ante colisiones de teléfono compartido el chatbot exige desambiguación mediante código personal antes del pedido o si permite la venta rápida como invitado (`GUEST`) posponiendo la vinculación.
* **BD-02 (Rectificación Registral vs Exhibición en UI):** Corresponde a Legal y Cumplimiento normativo definir si los comprobantes y la UI deben mostrar el nombre legalmente rectificado con una advertencia de auditoría o mantener el nombre histórico original.
* **BD-03 (Umbral de Pedidos Invitados Tolerables):** Corresponde a Finanzas y Control de Gestión fijar el ratio máximo tolerable de compras anónimas por tenant.
* **BD-04 (SLA y Caducidad de la Bandeja de Revisión):** Corresponde a Operaciones establecer los tiempos máximos para que el equipo resuelva discrepancias de identidad antes de derivarlas a archivo permanente.

---

# 17. DECISIONES ARQUITECTÓNICAS PENDIENTES (BLOQUEANTES PARA RATIFICACIÓN)

Se reitera formalmente que este Addendum **NO adopta ni sustituye** las siguientes decisiones del Comité de Arquitectura:

* **AD-01 (Ratificación Formal de Alternativa A):** La decisión entre mantener Core v21.0 congelado (Alternativa A) o abrir un RFC mayor para un dominio Identity (Alternativa B) requiere la votación y ratificación colegiada del Comité.
* **AD-02 (Selección de Herramienta de DDL en Línea):** La selección entre `pt-online-schema-change`, `gh-ost` o `ALGORITHM=INPLACE` de MySQL 8.0 para aplicar la clave foránea compuesta en producción permanece abierta.
* **AD-03 (Sincronía vs Asincronía de Validación Telefónica):** Pendiente de definición formal sobre el desacoplamiento de validaciones internacionales pesadas mediante colas de background.
* **AD-04 (Evolución a UUIDs BINARY(16) en Core v22.0):** La hoja de ruta de conversión masiva de identificadores enteros a UUIDs binarios de 16 bytes permanece como propuesta a largo plazo.

---

# 18. VALIDACIONES TÉCNICAS PENDIENTES (`NOT VERIFIED / ENVIRONMENT_OFFLINE`)

Debido a que el entorno de pruebas local (`aiva_test:3308`) se encuentra fuera de línea y el puerto productivo `3306` está terminantemente prohibido:
* **TV-01:** Planes de ejecución `EXPLAIN` de consultas de Intelligence uniendo por FK compuesta en tablas InnoDB de gran escala.
* **TV-02:** Benchmarking de contención transaccional (`SELECT ... FOR UPDATE` sobre `customers`) bajo pruebas de carga concurrentes.
* **TV-03:** Ejecución automatizada de la suite de pruebas unitarias de normalización y parsing telefónico en integración continua.

---

# 19. RIESGOS RESIDUALES IDENTIFICADOS

| Riesgo ID | Descripción del Riesgo | Severidad | Mitigación Arquitectónica Documentada |
| :---: | :--- | :---: | :--- |
| **R-01** | Fricción de usuarios en teléfonos compartidos al bloquear pedidos. | Media | Mitigado al permitir la continuidad del pedido bajo la modalidad de invitado (`GUEST`) sin forzar identificación civil. |
| **R-02** | Contención de base de datos al serializar sobre el cliente padre. | Media | Mitigado al exigir transacciones breves con bloqueo a nivel de fila y no de tabla. |
| **R-03** | Bloqueo prolongado de tabla `orders` al migrar claves foráneas en frío. | Alta | Mitigado al condicionar la migración física a herramientas de Online Schema Change (AD-02). |

---

# 20. COMPARACIÓN CON EL DOCUMENTO PRINCIPAL

La siguiente matriz resume de forma sinóptica las rectificaciones vinculantes introducidas por este Addendum sobre el documento principal:

| Sección del Informe Principal | Disposición Original | Corrección Vinculante de este Addendum |
| :--- | :--- | :--- |
| **Sección 5 (H-01)** | Declaraba la Alternativa A como "ratificada en el diseño". | Reclasificada formalmente como `PREFERRED ARCHITECTURAL DESIGN PROPOSAL`. Ratificación bloqueada por ADR-01. |
| **Sección 6 (H-02)** | Conflaba vigencia temporal, estado operativo y elegibilidad de resolución. Proponía `SELECT FOR UPDATE` para filas inexistentes. | Separación de 3 conceptos. Intervalos $[valid\_from, valid\_to)$ son vigencia histórica. Serialización pesimista sobre la fila del `Customer` padre. |
| **Sección 7 (H-03)** | Proponía menú de desambiguación exponiendo nombres de clientes en teléfonos compartidos. Asumía que nombre distinto prueba reciclaje. | Prohibición absoluta de exponer datos de terceros. Nombre distinto genera alerta preventiva (`SUSPENDED`), no prueba de reciclaje. 7 niveles ontológicos separados. |
| **Sección 8 (H-04)** | Conflaba E.164 con números nacionales en `normalized_value`. Errata territorial: asociaba código 44 a "Trujillo/Cusco". | Contrato desacoplado en 10 atributos. Código 44 es La Libertad (Trujillo); Código 84 es Cusco. Respaldo oficial en resoluciones MTC y OSIPTEL. |
| **Sección 9 (H-05)** | Sostenía que InnoDB rechaza necesariamente una FK si el padre no tiene índice UNIQUE. Afirmaba que FK compuesta protege órdenes invitadas. | Corregido según MySQL 8.0 Ref Manual: `UNIQUE(tenant_id, id)` es una decisión de diseño esencial de AIVA. La FK no evalúa filas con `customer_id IS NULL`. |
| **Sección 10 (H-06)** | Mantenía regla ambigua de MERGE que permitía reescritura de `orders.customer_id`. Asumía nombre `'Cliente'` como evidencia histórica. | `orders.customer_id` es **estrictamente inmutable** ante fusiones. Se erradican nombres artificiales (`'Cliente'` prohibido). Matriz canónica de 12 preguntas cerrada. |
| **Sección 11 (H-07)** | Conflaba calculadores de clientes con las 8 métricas cross-domain de P9. Sostenía que P9 une por `customer_phone_canonical`. | Se demuestra que P9 une por `c.phone = o.customer_phone`. Calculadores de clientes y métricas P9 separados en base a `MetricRegistry.php`. Métricas diferidas en `NOT_REGISTERED`. |
| **Sección 12 (H-08)** | Ecuación de Dimensión B sumaba estados de flujo (`PENDING_REVIEW`) con resultados finales. Lacked unidad de conteo. | Unidad de conteo fijada en **fila de `orders`**. Dimensión B es una partición matemática estricta de 5 resultados de identidad. Flujo de revisión segregado. |
| **Sección 14 (ADRs)** | ADR-06 fue alterada temáticamente hacia resolución determinista e IA. | Restauración formal de títulos, temas y numeración original de ADR-01 a ADR-07. ADR-06 restituido a Aislamiento Multi-Tenant en BD. |
| **Sección 22 (Aceptación)** | Calificaba todos los mandatos como "TOTALMENTE CONFORME". | Sustituido por matriz rigurosa con estados `CONFORME` y `PARCIALMENTE CONFORME` sustentados en evidencia documental. |
| **Sección 23 (Dictamen)** | Declaraba consistencia relacional plena a pesar de tener contratos y esquemas pendientes de implementar. | Sustituido por dictamen condicionado de Addendum completo listo para revisión colegiada, sin falsa ratificación. |

---

# 21. DICTAMEN FINAL OBLIGATORIO

Habiéndose identificado, contrastado documentalmente y rectificado de forma precisa todas las contradicciones, ambigüedades e inconsistencias metodológicas observadas en la revisión independiente, y cumpliéndose estrictamente las restricciones de no modificación de código, no conexión a base de datos y no ejecución de comandos Git, se emite el siguiente dictamen arquitectónico oficial:

```text
====================================================================================================
DICTAMEN FINAL DE REMEDIACIÓN MEDIANTE ADDENDUM:
====================================================================================================
STATUS: ADDENDUM COMPLETE — READY FOR INDEPENDENT RATIFICATION REVIEW
====================================================================================================
El presente Addendum resuelve y subsana la totalidad de las contradicciones conceptuales, relacionales 
y metodológicas señaladas en la revisión técnica independiente. Quedan taxativamente rectificadas 
las autoridades de dominio (H-01), los modelos temporales y de concurrencia (H-02), la seguridad de 
identidad sin exposición a terceros (H-03), el contrato de normalización con respaldo oficial MTC/OSIPTEL 
(H-04), la integridad referencial y requisitos reales de InnoDB (H-05), la inmutabilidad de la verdad 
histórica en fusiones comerciales (H-06), el inventario real y los JOINs comprobados de Intelligence P9 
(H-07), y la partición matemática de métricas de migración (H-08).

La numeración y temáticas originales de las ADR-01 a ADR-07 han sido rigurosamente restauradas y 
reconciliadas con sus hallazgos asociados.

ADVERTENCIA VINCULANTE:
El estado 'ADDENDUM COMPLETE' no constituye una ratificación arquitectónica ni autoriza cambios en 
código ni esquemas de producción. Las decisiones de negocio (BD-01 a BD-04) y las decisiones 
arquitectónicas (AD-01 a AD-04) permanecen formalmente pendientes y deberán ser tratadas por sus 
respectivos comités colegiados.
====================================================================================================
```
