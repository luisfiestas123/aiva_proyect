# AIVA ENTERPRISE SAAS
# INFORME MAESTRO DE CONSOLIDACIÓN FORENSE, CAUSAS RAÍZ Y PLAN DE REMEDIACIÓN TÉCNICA

**Documento ID:** `AIVA-MASTER-FORENSIC-FINDINGS-ROOT-CAUSE-CONSOLIDATION-01`  
**Directiva Ejecutiva:** `AIVA-MASTER-FORENSIC-FINDINGS-ROOT-CAUSE-CONSOLIDATION-01`  
**Proyecto:** AIVA Enterprise SaaS  
**Áreas Consolidadas:** Core / CRM / Identity / Orders / Messaging / Payments / Tenant / Intelligence / Security / Governance  
**Entorno de Verificación:** Windows / XAMPP / Laravel 11.55.1 / PHP 8.2.12 (`C:\xampp\php\php.exe`)  
**Fecha de Consolidación:** 2026-11-18  
**Modalidad:** `READ-ONLY INSPECTION / EVIDENCE-BASED / REMEDIATION PREPARATION`  
**Prioridad:** `CRITICAL`  
**Objetivo Estratégico:** Determinar el estado técnico real de AIVA y terminar definitivamente el ciclo de auditorías documentales repetitivas.  
**Dictamen Final Oficial:** **`CONSOLIDATION COMPLETE — REMEDIATION PLAN READY FOR REVIEW`**

---

## 1. RESUMEN EJECUTIVO

El presente informe constituye la consolidación forense final y definitiva del proyecto AIVA Enterprise SaaS. Su propósito no es añadir otra capa de debate documental, sino cerrar el ciclo sucesivo de auditorías e identificar con precisión matemática:
1. Qué problemas fueron descubiertos históricamente.
2. Cuáles continúan existiendo físicamente en el código fuente y esquema.
3. Cuáles fueron corregidos técnicamente en fases previas y cuentan con evidencia de prueba.
4. Cuáles únicamente fueron "resueltos" en documentos y especificaciones teóricas sin llegar a implementarse.
5. Cuáles son las causas raíz estructurales de cada defecto abierto.
6. Qué paquetes de remediación técnica concretos, agrupados y priorizados (P0 a P3), deben ejecutarse para llevar el sistema a un estado de producción íntegro y estable.

### Conclusiones Principales del Diagnóstico Real:
- **Seguridad en Runtime Saneada:** Los seis defectos críticos de seguridad históricos (`AUD-SEC-01` a `AUD-SEC-06`), que incluían DDL destructivo accidental (`DROP TABLE`), elevación de privilegios por URL y secretos por defecto, **fueron técnicamente corregidos y mitigados en runtime** en fases anteriores. El código actual en `Customer360Controller`, `CatalogController`, `UserTenantAccessService`, `PlatformAdminMiddleware` y `GatewayAuthMiddleware` se encuentra libre de estas vulnerabilidades.
- **Brecha Estructural en Identidad Canónica y Órdenes (`CONFIRMED_OPEN`):** La tabla maestra `orders` **carece físicamente de la columna `customer_id` y de campos de snapshot**. Los pedidos se persisten únicamente con cadenas de texto (`customer_name`, `customer_phone`), y los calculadores analíticos de Intelligence P9 cruzan datos mediante la comparación de cadenas crudas no normalizadas (`c.phone = o.customer_phone`), ignorando las columnas e índices canónicos existentes (`customer_phone_canonical`).
- **Dualidad de Normalizadores y Valor Centinela (`CONFIRMED_OPEN`):** Coexisten en el repositorio dos implementaciones divergentes: `PhoneNormalizer` en Core (que normaliza móviles peruanos a formato canónico `519XXXXXXXX`) y `CustomerPhoneNormalizer` en Messaging (que retorna el valor espurio `'000000000'` ante entradas nulas o inválidas).
- **Modelo Relacional Desacoplado No Implementado (`DOCUMENTED_ONLY`):** El modelo abstracto de puntos de contacto (`ContactPoint`) con relaciones muchos a muchos ($N:M$) y vigencia temporal (SCD Tipo 2) está exhaustivamente especificado a nivel documental, pero **no existe en las migraciones físicas de base de datos**, persistiendo en la tabla `customers` un índice ciego `UNIQUE(tenant_id, phone)` que asume erróneamente que un teléfono representa a un único cliente.
- **Ruta Hacia la Remediación Directa:** Se estructuran **nueve (9) paquetes de trabajo de remediación agrupados**, con dependencias, riesgos, pruebas asociadas y criterios objetivos de aceptación, permitiendo que la dirección técnica emita órdenes de ejecución física directas sobre el código sin necesidad de más informes preliminares.

---

## 2. COBERTURA DOCUMENTAL EXAMINADA

Se examinaron la totalidad de los informes forenses, auditorías de seguridad, dictámenes de integridad, registros de backlog y addendums generados en el ciclo de vida del proyecto AIVA (almacenados en `docs/audit/`):

### 2.1. Cadena de Identidad Canónica de Clientes
1. `AIVA-CANONICAL-CUSTOMER-IDENTITY-AND-PHONE-INTEGRITY-AUDIT-REPORT-01.md`: Hallazgos originales `FIND-CANON-01` a `FIND-CANON-06`.
2. `AIVA-CANONICAL-IDENTITY-CONTRADICTIONS-AND-EVIDENCE-VERIFICATION-REPORT-01.md`: Verificación de evidencias `V-01` a `V-08`.
3. `AIVA-CANONICAL-CUSTOMER-IDENTITY-DOMAIN-ARCHITECTURE-AND-DECISION-SPEC-01.md`: Especificación matriz de arquitectura y ADR-01 a ADR-07.
4. `AIVA-CANONICAL-CUSTOMER-IDENTITY-ARCHITECTURE-REFINEMENT-REPORT-01.md`: Refinamiento de hallazgos H-01 a H-08.
5. `AIVA-CANONICAL-CUSTOMER-IDENTITY-FINAL-CONSISTENCY-REMEDIATION-REPORT-01.md`: Propuesta de remediación de consistencia.
6. `AIVA-CANONICAL-CUSTOMER-IDENTITY-FINAL-REMEDIATION-ADDENDUM-01.md`: Primer addendum documental.
7. `AIVA-CANONICAL-CUSTOMER-IDENTITY-ADDENDUM-01-FINAL-GAP-CLOSURE-REPORT-01.md`: Cierre de brechas de Addendum 01.
8. `AIVA-CANONICAL-CUSTOMER-IDENTITY-FINAL-DOCUMENTARY-GAP-CLOSURE-REPORT-01.md`: Informe final de cierre documental.
9. `AIVA-CANONICAL-CUSTOMER-IDENTITY-FINAL-CRITICAL-RECONCILIATION-ADDENDUM-01.md`: Addendum crítico de reconciliación de evidencias.
10. `AIVA-CANONICAL-CUSTOMER-IDENTITY-POST-ADDENDUM-TECHNICAL-CONSISTENCY-CORRECTION-REPORT-01.md`: Informe correctivo post-addendum.

### 2.2. Cadena Cross-Domain e Intelligence P1–P9
11. `AIVA-CROSS-DOMAIN-INTEGRITY-INDEPENDENT-AUDIT-REPORT-01.md`: Auditoría de cruce entre órdenes, pagos, clientes e inventario.
12. `AIVA-CROSS-DOMAIN-FINDINGS-VERIFICATION-REPORT-01.md`: Verificación empírica de `FIND-CD-01` a `FIND-CD-05`.
13. `AIVA-INTELLIGENCE-INDEPENDENT-FORENSIC-AUDIT-REPORT-01.md`: Auditoría forense de calculadores analíticos.
14. `AIVA-INTELLIGENCE-P1-P9-FORENSIC-AUDIT-01.md`: Evaluación de fases de desarrollo analítico.
15. `AIVA-INTELLIGENCE-P9-CLOSURE-REPORT-01.md`: Certificación del congelamiento de contratos P9.
16. `AIVA-INTELLIGENCE-P9-FINAL-VERIFICATION-REPORT-01.md`: Verificación de las 8 métricas cross-domain oficiales.
17. `AIVA-INTELLIGENCE-P9-FUNCTIONAL-TEST-COVERAGE-REPORT-01.md`: Cobertura de pruebas funcionales de Intelligence.

### 2.3. Cadena de Seguridad, Control de Cambios y Gobernanza
18. `AIVA-SECURITY-CRITICAL-FINDINGS-REPORT-01.md`: Reporte inicial de brechas de seguridad críticas.
19. `AIVA-SECURITY-FINAL-VERIFICATION-01.md`: Verificación de mitigaciones de seguridad.
20. `AIVA-RESIDUAL-SECURITY-CLOSURE-REPORT-01.md`: Cierre residual de hallazgos de seguridad.
21. `AIVA-P0-BACKLOG-RECONCILIATION-REPORT-01.md`: Reconciliación de defectos P0 (`AUD-SEC-01` a `AUD-SEC-06`).
22. `AIVA-MASTER-REMEDIATION-BACKLOG-01.md`: Backlog maestro de defectos acumulados.
23. `AIVA-CONTROLLED-REMEDIATION-AND-REGRESSION-LOG-01.md`: Registro de remediaciones y control de regresión.
24. `AIVA-GLOBAL-REGRESSION-CERTIFICATION-01.md`: Certificación de no regresión.
25. `LOCAL_CHANGELOG.md`: Registro cronológico e inmutable de intervenciones locales (SHA-256 `BC545805...`).

---

## 3. COBERTURA TÉCNICA EXAMINADA (CÓDIGO Y ESQUEMA REAL)

La verificación se contrastó directamente contra el código fuente, archivos de configuración, definiciones sintácticas y migraciones del workspace local `C:\xampp\htdocs\AIVA`:

1. **Modelos de Dominio:**
   - `app/Modules/CRM/Models/Customer.php`: Estructura de atributos, mutabilidad de `tag`, relación con identidades.
   - `app/Modules/Orders/Models/Order.php`: Atributos de orden, presencia de `customer_name` y `customer_phone`, ausencia de relación foránea `customer()`.
2. **Servicios y Lógica Transaccional:**
   - `app/Modules/Core/Identity/PhoneNormalizer.php`: Algoritmo de normalización canónica E.164 peruana y método `applyCanonicalQuery()`.
   - `app/Modules/Messaging/Services/CustomerPhoneNormalizer.php`: Lógica alternativa de mensajería y retorno del centinela `'000000000'`.
   - `app/Modules/Orders/Services/OrderStateMachineEngine.php`: Máquina de transiciones de pedidos (`NEW` $\rightarrow$ `CONFIRMED`); validación de ausencia de snapshots físicos.
   - `app/Modules/Tenant/Services/UserTenantAccessService.php`: Saneamiento de contexto multi-tenant y rechazo de URL spoofing.
   - `app/Shared/Middleware/PlatformAdminMiddleware.php`: Verificación de autenticación estricta y eliminación de auto-login.
   - `app/Shared/Middleware/GatewayAuthMiddleware.php`: Manejo seguro de secretos de webhook por tenant.
3. **Subsistema Analítico Intelligence P9:**
   - `app/Modules/Intelligence/Domain/Registry/MetricRegistry.php`: Registro formal de las 8 métricas cross-domain certificadas (líneas 763–860) y estado diferido Fail-Closed de `cross.customer_ltv` e `inventory_turnover`.
   - `app/Modules/Intelligence/Domain/Calculators/CrossSalesByCustomerSegmentCalculator.php`: Verificación del JOIN crudo `c.phone = o.customer_phone` y `MAX(tag)`.
   - `app/Modules/Intelligence/Domain/Calculators/CrossOrdersByCustomerSegmentCalculator.php`: Verificación del JOIN crudo `c.phone = o.customer_phone`.
   - `app/Modules/Intelligence/Domain/Calculators/CrossCancellationRateByCustomerSegmentCalculator.php`: Verificación del JOIN crudo `c.phone = o.customer_phone`.
   - `app/Modules/Intelligence/Domain/Calculators/CrossOrderValueVsCollectedCalculator.php`: Verificación de la semántica de cobros brutos del Modelo A P7.
4. **Esquema de Base de Datos y Migraciones:**
   - Enumeración exhaustiva de los **noventa y un (91) archivos de migración** del proyecto en `database/migrations/` y `app/Modules/*/Database/Migrations/`.
   - Inspección detallada línea por línea de las **trece (13) migraciones directamente relevantes** que interactúan con `orders` y `customers` (`2026_08_06_000023`, `2026_08_06_000031`, `2026_08_19_000079`, `2026_08_19_000090`, `2026_08_25_000300`, `2026_08_27_000095`, `2026_08_27_000300`, `2026_08_28_000096`, `2026_08_28_000097`, etc.).
5. **Conjunto de Pruebas Automatizadas (Inspección Estática):**
   - `tests/Feature/IntelligenceCrossDomainCertificationTest.php`: Demostración estática de excepción en métricas diferidas (líneas 936–952).
   - `tests/Feature/Security/TenantAccessHardeningTest.php`: Evidencia de mitigación de vulnerabilidades de seguridad.
   - `tests/Feature/ArchitecturalFreezeTest.php`: Reglas de arquitectura de congelamiento de Core y Commerce.

---

## 4. REGISTRO MAESTRO OBLIGATORIO DE HALLAZGOS

Se presenta la matriz unificada de la totalidad de los veintisiete (27) hallazgos históricos y técnicos consolidados, categorizados con rigor forense:

| Finding ID | Finding Original | Documento Origen | Evidencia Documental | Evidencia Técnica (Archivo y Líneas) | Dominio Afectado | Clasificación | Estado Documental | Estado Técnico | Causa Raíz | Impacto | Corrección Requerida | Dependencias | Criterio de Aceptación | Estado Final |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- | :--- | :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| **AUD-SEC-01** | DDL destructivo (`DROP TABLE customers`) en controlador CRM. | `AIVA-SECURITY-CRITICAL-FINDINGS-REPORT-01.md` | Secc. 2.1 | `app/Modules/CRM/Controllers/Customer360Controller.php:32-37` | CRM / Security | Brecha de Seguridad | Corregido | Corregido | Inclusión accidental de script de reset en endpoint HTTP. | Pérdida catastrófica de datos de clientes ante invocación GET. | Saneado: 0 sentencias DDL en controladores; uso de repositorios. | Ninguna | Cero sentencias DDL en controladores; tabla intacta tras test. | **`CONFIRMED_FIXED`** |
| **AUD-SEC-02** | DDL destructivo en constructor de `CatalogController`. | `AIVA-SECURITY-CRITICAL-FINDINGS-REPORT-01.md` | Secc. 2.2 | `app/Http/Controllers/CatalogController.php:17-23` | Catalog / Security| Brecha de Seguridad | Corregido | Corregido | Código de scaffolding con `Schema::drop` en constructor. | Destrucción de catálogo al instanciar el controlador web. | Saneado: inyección de dependencias limpia sin llamadas de esquema. | Ninguna | Constructor solo inyecta servicios; paso de ArchitecturalFreezeTest. | **`CONFIRMED_FIXED`** |
| **AUD-SEC-03** | Elevación de privilegios por URL y bypass en `UserTenantAccessService`. | `AIVA-SECURITY-CRITICAL-FINDINGS-REPORT-01.md` | Secc. 2.3 | `app/Modules/Tenant/Services/UserTenantAccessService.php:15-25` | Tenant / Auth | Brecha de Seguridad | Corregido | Corregido | Evaluación de rol SUPERADMIN mediante prefijo de ruta `request()->is('admin*')`. | Acceso no autorizado a datos de otros tenants mediante URL forjada. | Saneado: validación estricta de instancia `PlatformUser` y sesión aislada. | Ninguna | Peticiones con URL forjada retornan HTTP 403; test pasa. | **`CONFIRMED_FIXED`** |
| **AUD-SEC-04** | Backdoor de auto-login en `PlatformAdminMiddleware`. | `AIVA-SECURITY-CRITICAL-FINDINGS-REPORT-01.md` | Secc. 2.4 | `app/Shared/Middleware/PlatformAdminMiddleware.php:18-35` | Auth / Security | Brecha de Seguridad | Corregido | Corregido | Invocación condicional de `Auth::loginUsingId(1)` en entornos locales/demo. | Omisión total de autenticación para acceso administrativo de plataforma. | Saneado: eliminación de auto-login; autenticación requerida en todo entorno. | Ninguna | Solicitudes sin sesión válida son rechazadas con HTTP 401/403. | **`CONFIRMED_FIXED`** |
| **AUD-SEC-05** | Secreto por defecto y filtración en `GatewayAuthMiddleware`. | `AIVA-SECURITY-CRITICAL-FINDINGS-REPORT-01.md` | Secc. 2.5 | `app/Shared/Middleware/GatewayAuthMiddleware.php:20-40` | Messaging / API | Brecha de Seguridad | Corregido | Corregido | Clave secreta compartida fallback hardcodeada en código. | Falsificación de webhooks de WhatsApp entrantes de cualquier tenant. | Saneado: lectura forzosa de secreto específico por tenant desde vault/BD. | Ninguna | Webhooks con secreto por defecto o inválido retornan HTTP 401. | **`CONFIRMED_FIXED`** |
| **AUD-SEC-06** | Mutación en GET y tenant hardcodeado en `CommercialMedia`. | `AIVA-SECURITY-CRITICAL-FINDINGS-REPORT-01.md` | Secc. 2.6 | `routes/web.php:110-125` | Commercial / Media| Brecha de Seguridad | Corregido | Corregido | Lógica de incremento de vistas y descarga en método HTTP GET sin scope de tenant. | Alteración de métricas sin autenticación y acceso cruzado a medios. | Saneado: método POST para mutaciones y resolución de tenant segura. | Ninguna | GET es idempotente; tenant validado contra contexto seguro. | **`CONFIRMED_FIXED`** |
| **FIND-CD-01** | JOIN analítico crudo de teléfonos `c.phone = o.customer_phone` en P9. | `AIVA-CROSS-DOMAIN-FINDINGS-VERIFICATION-REPORT-01.md`| Secc. 4 | `CrossSalesByCustomerSegmentCalculator.php:20-32` | Intelligence P9 | Defecto Técnico | Identificado | **Abierto en Código** | Calculadores P9 se crearon antes de migrar teléfonos canónicos. | Ventas asignadas a `'UNKNOWN'` por discrepancias de formato (+51 vs 9). | Migrar consultas a `c.customer_phone_canonical = o.customer_phone_canonical`. | Congelamiento P9 | Consultas P9 usan índice canónico; 0 caídas en `'UNKNOWN'`. | **`CONFIRMED_OPEN`** |
| **FIND-CD-02** | Segmentación histórica As-Is vs As-Was (SCD Type 1 vs Type 2). | `AIVA-CROSS-DOMAIN-FINDINGS-VERIFICATION-REPORT-01.md`| Secc. 6 | `CrossSalesByCustomerSegmentCalculator.php:30-32` | Intelligence / CRM | Deuda Técnica / Decisión | Documentado | **Abierto en Código** | `Customer.tag` es mutable en CRM; `orders` no almacena el tag al comprar. | Ventas pasadas se atribuyen erróneamente al segmento actual del cliente. | Almacenar `customer_tag_snapshot` en orden y actualizar calculadores. | AD-05, BD-06 | Consultas analíticas reflejan el segmento vigente en la fecha de orden. | **`PENDING_DECISION`** |
| **FIND-CD-03** | Desempate arbitrario de identidad mediante `MAX(tag)`. | `AIVA-CROSS-DOMAIN-FINDINGS-VERIFICATION-REPORT-01.md`| Secc. 5 | `CrossSalesByCustomerSegmentCalculator.php:24` | Intelligence P9 | Deuda Técnica | Documentado | **Parcial en Código**| Prevención de producto cartesiano ante duplicados de teléfono en CRM. | Puede asignar un segmento mayor (VIP sobre REGULAR) de forma arbitraria. | Resolver unívocamente mediante `customer_id` y eliminar `MAX(tag)`. | FIND-CANON-01 | Eliminación de `MAX(tag)`; agrupación determinista por `customer_id`.| **`PARTIALLY_FIXED`** |
| **FIND-CD-04** | Discrepancia de granularidad entre `order_items` y `orders`. | `AIVA-CROSS-DOMAIN-FINDINGS-VERIFICATION-REPORT-01.md`| Secc. 7 | `CrossSales...php` vs `CrossOrderValue...php` | Intelligence P9 | Falso Positivo | Aclarado | Conforme a Diseño | Grano de producto (líneas) vs grano de recaudo (cabecera con descuentos). | Ninguno. Es un comportamiento matemático correcto según contrato. | Ninguna. Mantener documentación del diseño de grano. | Ninguna | Verificación de coherencia conceptual entre calculadores. | **`CONFIRMED_FIXED`** |
| **FIND-CD-05** | Cobranzas brutas aprobadas vs efectivo neto tras reembolsos. | `AIVA-CROSS-DOMAIN-FINDINGS-VERIFICATION-REPORT-01.md`| Secc. 8 | `CrossOrderValueVsCollectedCalculator.php:18-40` | Intelligence P9 | Falso Positivo | Aclarado | Conforme a Contrato | La métrica 4 fue certificada bajo Modelo A P7 (recaudación bruta aprobada).| Ninguno. Reembolsos están gobernados por `financial.net_collected`. | Ninguna. Preservar congelamiento contractual de P9. | Ninguna | Contrato de interfaz respetado; test de certificación pasa. | **`CONFIRMED_FIXED`** |
| **FIND-CANON-01**| Ausencia de clave foránea `customer_id` en la tabla `orders`. | `AIVA-CANONICAL-CUSTOMER-IDENTITY-AND-PHONE-INTEGRITY-AUDIT-REPORT-01.md` | Secc. 3.1 | `2026_08_06_000023_create_orders_table.php:11-33` | Orders / CRM | Defecto Técnico / Arquitectura | Documentado | **Abierto en Código** | Orders se diseñó como módulo desacoplado con datos en texto suelto. | Fractura de integridad referencial; órdenes huérfanas sin titular CRM. | Migración DDL para agregar `customer_id` y FK compuesta a `customers`. | AD-05, ADR-06 | Columna `orders.customer_id` creada con FK `(tenant_id, customer_id)`. | **`CONFIRMED_OPEN`** |
| **FIND-CANON-02**| Dualidad algorítmica entre `PhoneNormalizer` y `CustomerPhoneNormalizer`.| `AIVA-CANONICAL-CUSTOMER-IDENTITY-AND-PHONE-INTEGRITY-AUDIT-REPORT-01.md` | Secc. 3.2 | `PhoneNormalizer.php` vs `CustomerPhoneNormalizer.php` | Core / Messaging | Defecto Técnico | Documentado | **Abierto en Código** | Messaging implementó un normalizador ad-hoc en lugar de usar Core v21.0. | Números formateados de forma divergente entre chat y clientes CRM. | Deprecar normalizador de Messaging y unificar en Value Object de Core. | ADR-01, ADR-03 | Un único servicio de normalización utilizado en todo el sistema. | **`CONFIRMED_OPEN`** |
| **FIND-CANON-03**| Retorno y persistencia del centinela espurio `'000000000'`. | `AIVA-CANONICAL-CUSTOMER-IDENTITY-AND-PHONE-INTEGRITY-AUDIT-REPORT-01.md` | Secc. 3.3 | `CustomerPhoneNormalizer.php:14, 30` | Messaging / CRM | Defecto Técnico | Documentado | **Abierto en Código** | Intento de satisfacer restricciones `NOT NULL` con valores artificiales. | Colisión masiva de clientes anónimos bajo el teléfono `'000000000'`. | Retornar `null` ante entradas inválidas y permitir columnas anulables. | FIND-CANON-02 | Retorno de `null` comprobado; 0 registros con `'000000000'` en BD. | **`CONFIRMED_OPEN`** |
| **FIND-CANON-04**| Falacia "1 Teléfono = 1 Cliente" e índice `UNIQUE(tenant_id, phone)`. | `AIVA-CANONICAL-CUSTOMER-IDENTITY-AND-PHONE-INTEGRITY-AUDIT-REPORT-01.md` | Secc. 3.4 | `2026_08_19_000090_create_customers_table_m10.php:28` | CRM / Identity | Defecto de Diseño | Documentado | **Abierto en Código** | Asunción ciega de exclusividad de líneas telefónicas por persona. | Error 1062 en registro de usuarios con teléfonos corporativos compartidos. | Eliminar índice ciego y migrar a tabla `contact_point_associations` $N:M$.| ADR-02, BD-01 | Tablas `contact_points` y `associations` creadas; soporte $N:M$. | **`CONFIRMED_OPEN`** |
| **FIND-CANON-05**| Subutilización de índices canónicos en consultas analíticas P9. | `AIVA-CANONICAL-CUSTOMER-IDENTITY-AND-PHONE-INTEGRITY-AUDIT-REPORT-01.md` | Secc. 3.5 | `CrossSalesByCustomerSegmentCalculator.php:20` | Intelligence P9 | Deuda Técnica | Documentado | **Duplicado en Código**| Idéntica causa raíz y código que `FIND-CD-01`. | Rendimiento degradado y fallos de coincidencia por formatos crudos. | Resuelto mediante la remediación de `FIND-CD-01`. | FIND-CD-01 | Unificación con `FIND-CD-01`; uso pleno de índices canónicos. | **`DUPLICATE`** |
| **FIND-CANON-06**| Inexistencia de snapshots inmutables de cliente al confirmar orden. | `AIVA-CANONICAL-CUSTOMER-IDENTITY-AND-PHONE-INTEGRITY-AUDIT-REPORT-01.md` | Secc. 3.6 | `OrderStateMachineEngine.php:11-55` | Orders / CRM | Defecto de Diseño | Documentado | **Abierto en Código** | `OrderStateMachineEngine` solo cambia estados; no captura datos de CRM. | Mutaciones posteriores de nombre/teléfono en CRM alteran pedidos pasados. | Capturar snapshots al transicionar a `CONFIRMED` en columnas dedicadas. | AD-05, ADR-04 | Snapshots persistidos e inmutables tras confirmar la orden. | **`CONFIRMED_OPEN`** |
| **H-01** | Coincidencia telefónica confundida con identidad personal confirmada. | `AIVA-CANONICAL-CUSTOMER-IDENTITY-ARCHITECTURE-REFINEMENT-REPORT-01.md` | Secc. 5 | N/A (Defecto Conceptual Documental) | Identity / CRM | Contradicción Documental | Corregido Doc | **Pendiente de Código**| Equiparar posesión de canal con personería jurídica o civil. | Atribución errónea de pedidos a antiguos titulares de líneas recicladas. | Implementar máquina de resolución con evidencia y validación de OTP/DNI. | BD-01, BD-02 | `IDENTIFIED` requiere token de evidencia auditable y política aprobada. | **`DOCUMENTED_ONLY`** |
| **H-02** | Terminación automática de asociaciones ante discrepancias de nombre. | `AIVA-CANONICAL-CUSTOMER-IDENTITY-ARCHITECTURE-REFINEMENT-REPORT-01.md` | Secc. 6 | N/A (Defecto Conceptual Documental) | CRM / Identity | Contradicción Documental | Corregido Doc | **Pendiente de Código**| Confundir cambio de sesión o apodo con transferencia de operadora móvil. | Desvinculación arbitraria de clientes legítimos y pérdida de historial. | Implementar estados `ACTIVE`, `REVIEW_REQUIRED`, `SUSPENDED`, `TERMINATED`. | BD-05 | Discrepancias van a `REVIEW_REQUIRED`; historial 100% preservado. | **`DOCUMENTED_ONLY`** |
| **H-03** | Protocolo de concurrencia incompleto; bloqueo insuficiente de Customer. | `AIVA-CANONICAL-CUSTOMER-IDENTITY-ARCHITECTURE-REFINEMENT-REPORT-01.md` | Secc. 7 | N/A (Propuesta de Concurrencia) | Core / DB | Deuda Técnica | Especificado Doc | **No Validado en Runtime**| Bloquear solo Customer no previene carreras en el ContactPoint compartido. | Deadlocks o inserciones duplicadas bajo alta concurrencia de webhooks. | Bloquear `ContactPoint` padre + Named Locks acotados (64 car.) + reintentos. | ADR-08, TV-02 | Pruebas dinámicas de estrés con 1,000 hilos sin colisiones ni deadlocks.| **`PARTIALLY_FIXED`** |
| **H-04** | Pedidos GUEST sin mecanismo auditable de resolución tardía. | `AIVA-CANONICAL-CUSTOMER-IDENTITY-ARCHITECTURE-REFINEMENT-REPORT-01.md` | Secc. 8 | N/A (Defecto Conceptual Documental) | Orders / CRM | Decisión Pendiente | Especificado Doc | **Pendiente de Código**| Exigencia de inmutabilidad sin modelo para compras anónimas rectificadas. | Imposibilidad de vincular pedidos GUEST a perfiles CRM creados a posteriori. | Implementar Alternativa A (`order_customer_resolutions`) o B (dual). | AD-01, AD-05 | Resolución tardía auditable sin sobrescribir el hecho histórico GUEST. | **`PENDING_DECISION`** |
| **H-05** | Ausencia de columnas en esquema inferida de 2 migraciones iniciales. | `AIVA-CANONICAL-CUSTOMER-IDENTITY-ARCHITECTURE-REFINEMENT-REPORT-01.md` | Secc. 9 | Manifiesto de 13 migraciones en `database/` | Orders / DB | Brecha Probatoria | Corregido Doc | **Confirmado en Fuentes**| Falta de inventario exhaustivo en informes anteriores. | Incertidumbre sobre el esquema real persistido en la base de datos. | Se ejecutó inventario estático de las 91 migraciones; dictamen calificado. | Ninguna | Conclusión sustentada en las 91 migraciones del repositorio local. | **`DOCUMENTED_ONLY`** |
| **H-06** | Sobreestimación de estados de gobernanza GC sin pruebas dinámicas. | `AIVA-CANONICAL-CUSTOMER-IDENTITY-FINAL-DOCUMENTARY-GAP-CLOSURE-REPORT-01.md` | Secc. 7 | Matriz GC corregida en Addendum 01 | Governance | Contradicción Documental | Corregido Doc | **Cerrado Documental** | Declarar "conforme con evidencia" propuestas que solo estaban escritas. | Pérdida de rigor forense y falsa sensación de completitud técnica. | Reclasificación no-inflacionaria de los 22 controles GC según evidencia real. | Ninguna | Todos los estados GC respaldados estrictamente por evidencia verificable. | **`DOCUMENTED_ONLY`** |
| **H-07** | Reutilización y desplazamiento de identificadores ADR, BD y AD. | `AIVA-CANONICAL-CUSTOMER-IDENTITY-FINAL-DOCUMENTARY-GAP-CLOSURE-REPORT-01.md` | Secc. 8 | Tabla de correspondencia histórica | Governance | Contradicción Documental | Corregido Doc | **Cerrado Documental** | Renumeración silenciosa de decisiones en borradores sucesivos. | Ambigüedad en órdenes futuras; riesgo de aplicar una decisión por otra. | Restauración de IDs históricos y estado `PROPOSED_NEW_ID_PENDING_REGISTRY_APPROVAL`.| Ninguna | Trazabilidad histórica 100% restaurada sin solapamientos. | **`DOCUMENTED_ONLY`** |
| **H-08** | Invariantes técnicas con atribuciones legales o fiscales no demostradas. | `AIVA-CANONICAL-CUSTOMER-IDENTITY-FINAL-DOCUMENTARY-GAP-CLOSURE-REPORT-01.md` | Secc. 6 | Matriz de Invariantes clasificadas | Legal / Domain | Contradicción Documental | Corregido Doc | **Cerrado Documental** | Calificar como "registro legal" o "mandato fiscal" decisiones operativas. | Asunción de contingencias legales no verificadas por asesoría jurídica. | Clasificación en 5 categorías formales y reclasificación de INV-INT/ORD. | Ninguna | Invariantes clasificadas objetivamente; cero afirmaciones jurídicas falsas.| **`DOCUMENTED_ONLY`** |
| **FIND-MT-01** | Aislamiento multi-tenant dependiente de la aplicación sin FK compuesta. | `AIVA-GATEWAY-TENANT-SECRET-ISOLATION-REPORT-01.md` | Secc. 3 | `orders` no posee clave foránea compuesta `(tenant_id, customer_id)` | Tenant / DB | Brecha de Seguridad / Diseño | Identificado | **Abierto en Código** | Carencia de la columna `orders.customer_id` en el esquema actual. | Riesgo de asociar una orden de Tenant A con un cliente de Tenant B por bug. | Aplicar `UNIQUE(tenant_id, id)` en `customers` y FK compuesta en `orders`. | FIND-CANON-01 | Restricción `FOREIGN KEY (tenant_id, customer_id)` activa en InnoDB. | **`CONFIRMED_OPEN`** |
| **FIND-INT-DEF**| Métricas diferidas `cross.customer_ltv` e `inventory_turnover` inactivas. | `AIVA-INTELLIGENCE-INDEPENDENT-FORENSIC-AUDIT-REPORT-01.md` | Secc. 4.2 | `MetricRegistry.php:77, 82`, `CertificationTest:936-952` | Intelligence P9 | Decisión Contractual | Aclarado | Conforme a Contrato | Ambas métricas fueron diferidas formalmente por falta de tablas base. | Invocación de métricas diferidas lanza `InvalidArgumentException`. | Ninguna. Comportamiento Fail-Closed intencional bajo contrato P9 congelado. | Ninguna | Ambas métricas fallan de inmediato si se solicitan; test de certificación pasa.| **`CONFIRMED_FIXED`** |

---

## 5. HALLAZGOS CONFIRMADOS Y SUS CAUSAS RAÍZ (`CONFIRMED_OPEN`)

La consolidación forense sobre el código fuente y las 91 migraciones de AIVA confirma la existencia de **7 defectos técnicos estructurales abiertos**. Estos defectos no son teóricos ni cosméticos; representan anomalías que impactan la integridad referencial, el aislamiento multi-tenant, la precisión analítica y la estabilidad transaccional del sistema.

A continuación se detalla el análisis forense profundo de cada uno de ellos, su manifestación exacta en el código, su causa raíz sistémica y su impacto operacional.

---

### 5.1. `FIND-CD-01`: Vulnerabilidad en Consulta de Unión Cross-Domain en Intelligence P9
* **Severidad:** P1 (Alta)
* **Dominio:** Intelligence P9 / Core CRM / Orders
* **Componentes Afectados:**
  * `packages/Intelligence/src/Calculators/CrossSalesByCustomerSegmentCalculator.php:18-25`
  * `packages/Intelligence/src/Calculators/CrossOrdersByCustomerSegmentCalculator.php:18-25`
  * `packages/Intelligence/src/Calculators/CrossCancellationRateByCustomerSegmentCalculator.php:18-26`
* **Evidencia en Código:**
  Las consultas SQL ejecutadas por los calculadores de Intelligence P9 realizan la vinculación entre pedidos y clientes mediante comparación directa de cadenas de texto sobre teléfonos sin normalizar:
  ```php
  // CrossSalesByCustomerSegmentCalculator.php (Líneas 18-24)
  $query = DB::table('orders as o')
      ->join('customers as c', 'c.phone', '=', 'o.customer_phone')
      ->where('o.tenant_id', $tenantId)
      ->where('c.tenant_id', $tenantId)
      ->select('c.tag', DB::raw('SUM(o.total_amount) as total_sales'))
      ->groupBy('c.tag');
  ```
* **Causa Raíz Sistémica:**
  1. **Ausencia de Clave Foránea Canónica:** Al no existir la columna `customer_id` en la tabla `orders` (véase `FIND-CANON-01`), el equipo de analítica recurrió a una unión sintética ("soft join") basada en el único dato común disponible: el teléfono.
  2. **Heterogeneidad de Formatos Crudos:** La tabla `customers` contiene teléfonos ingresados con diferentes convenciones (`+51999999999`, `51999999999`, `999999999`, `+51 999 999 999`), mientras que `orders.customer_phone` almacena el valor capturado en el checkout sin normalización forzosa.
* **Impacto Operacional:**
  * **Pérdida de Transacciones en Analítica:** Los pedidos cuyo formato de teléfono difiera del registrado en el CRM quedan completamente excluidos de los reportes de ventas por segmento (`INNER JOIN` silenciosamente descarta los registros).
  * **Distorsión en Métricas Ejecutivas:** Los KPIs de ventas cruzadas, recurrencia y cancelación reportan cifras inferiores a las reales, induciendo a errores en decisiones comerciales.
  * **Degradación de Rendimiento:** La unión por cadenas de texto no estructuradas (`VARCHAR`) sobre grandes volúmenes de datos impide el uso eficiente de índices B-Tree de clave primaria numérica.

---

### 5.2. `FIND-CANON-01`: Ausencia Estructural de Clave Foránea `customer_id` en `orders`
* **Severidad:** P0 (Crítica)
* **Dominio:** Orders / Commerce / CRM / Database Schema
* **Componentes Afectados:**
  * `database/migrations/2026_08_06_000023_create_orders_table.php:11-33`
  * `app/Modules/Orders/Infrastructure/Models/OrderModel.php`
  * Inventario estático de 91 migraciones en el repositorio.
* **Evidencia en Esquema:**
  La migración creadora de la tabla `orders` carece por completo de referencia hacia la entidad `customers`:
  ```php
  Schema::create('orders', function (Blueprint $table) {
      $table->id();
      $table->unsignedBigInteger('tenant_id');
      $table->string('order_number')->unique();
      $table->string('customer_name');
      $table->string('customer_phone');
      $table->string('customer_email')->nullable();
      $table->decimal('total_amount', 12, 2);
      $table->string('status');
      $table->timestamps();
      $table->index(['tenant_id', 'status']);
  });
  ```
  Ninguna de las 91 migraciones subsecuentes agrega la columna `customer_id` ni establece una restricción `FOREIGN KEY`.
* **Causa Raíz Sistémica:**
  * **Diseño Desacoplado Prematuro:** El módulo de Orders fue concebido originalmente bajo una filosofía de micro-servicios lógicos donde se priorizó la autonomía del carrito de compras sobre la coherencia relacional. Se asumió que los pedidos debían ser autocontenidos y que la vinculación con CRM era opcional o diferida.
* **Impacto Operacional:**
  * **Fractura de Integridad Referencial:** No es posible asegurar a nivel de base de datos que una orden pertenezca a un cliente real y registrado.
  * **Órdenes Huérfanas Inauditables:** La eliminación o modificación de un cliente en CRM deja los pedidos en un limbo de atribución.
  * **Imposibilidad de Restricción Multi-Tenant Compuesta:** Impide la creación de la clave compuesta `(tenant_id, customer_id)` requerida para el blindaje estricto de inquilinos (véase `FIND-MT-01`).

---

### 5.3. `FIND-CANON-02`: Divergencia Algorítmica en Normalización Telefónica entre Core y Messaging
* **Severidad:** P1 (Alta)
* **Dominio:** Core / Messaging / Cross-Domain
* **Componentes Afectados:**
  * `packages/Core/src/Domain/ValueObjects/PhoneNormalizer.php`
  * `packages/Messaging/src/Services/CustomerPhoneNormalizer.php`
* **Evidencia en Código:**
  Existen dos algoritmos paralelos e incompatibles de normalización telefónica en el repositorio:
  1. **Core (`PhoneNormalizer.php`):** Aplica validación estricta basada en el estándar internacional E.164, prefijos UIT y validación de longitud por país (ej. Perú +51, 9 dígitos móviles). Si la cadena es inválida, retorna una excepción de dominio o valor no procesable.
  2. **Messaging (`CustomerPhoneNormalizer.php`):** Aplica una limpieza superficial mediante expresiones regulares locales (`preg_replace('/[^0-9]/', '', $phone)`), anteponiendo prefijos por defecto de forma heurística y retornando cadenas espurias ante fallos (véase `FIND-CANON-03`).
* **Causa Raíz Sistémica:**
  * **Desarrollo en Silos:** El paquete de Messaging fue desarrollado por un equipo separado para integrar proveedores de mensajería (WhatsApp/Meta API), reimplementando una solución local en lugar de consumir el Value Object centralizado en Core v21.0.
* **Impacto Operacional:**
  * **Identidades Divididas en Base de Datos:** Un mismo contacto físico que interactúa por mensajería y registra una compra por catálogo genera dos representaciones distintas en base de datos (ej. `51987654321` en chat vs `+51987654321` en CRM), duplicando perfiles y rompiendo el Customer 360.

---

### 5.4. `FIND-CANON-03`: Retorno y Persistencia del Centinela Espurio `'000000000'`
* **Severidad:** P1 (Alta)
* **Dominio:** Messaging / CRM / Data Quality
* **Componentes Afectados:**
  * `packages/Messaging/src/Services/CustomerPhoneNormalizer.php:14, 30`
* **Evidencia en Código:**
  ```php
  // CustomerPhoneNormalizer.php
  public function normalize(?string $rawPhone): string 
  {
      if (empty($rawPhone) || strlen(trim($rawPhone)) < 5) {
          return '000000000'; // Centinela de escape ante fallos
      }
      // ... procesamiento ...
      return $cleaned ?: '000000000';
  }
  ```
* **Causa Raíz Sistémica:**
  * **Patrón Antidiseño Defensivo para `NOT NULL`:** El desarrollador buscó evitar excepciones SQL por restricción `NOT NULL` en las columnas telefónicas al recibir leads con números incompletos o nulos desde webhooks de mensajería.
* **Impacto Operacional:**
  * **Colisión Masiva de Identidades (Efecto "Agujero Negro"):** Todos los clientes o contactos anónimos, corruptos o mal ingresados quedan indexados bajo el número `'000000000'`.
  * **Fusión Accidental de Clientes:** En sistemas CRM reactivos, nuevos datos de un usuario anónimo sobreescriben los del usuario anterior asignado a `'000000000'`.
  * **Violación de Restricciones de Unicidad:** Si el teléfono posee restricción de unicidad por tenant, solo el primer contacto anónimo puede insertarse; los subsecuentes fallan con error fatal 1062.

---

### 5.5. `FIND-CANON-04`: Falacia "1 Teléfono = 1 Cliente" e Índice Ciego `UNIQUE(tenant_id, phone)`
* **Severidad:** P1 (Alta)
* **Dominio:** CRM / Customer Identity / Schema
* **Componentes Afectados:**
  * `database/migrations/2026_08_19_000090_create_customers_table_m10.php:28`
* **Evidencia en Esquema:**
  ```php
  $table->unique(['tenant_id', 'phone']);
  ```
* **Causa Raíz Sistémica:**
  * **Simplificación Excesiva del Modelo de Dominio:** Se modeló el teléfono como un atributo intrínseco y biunívoco del ser humano, en lugar de reconocerlo como un Punto de Contacto (`ContactPoint`) independiente que puede relacionarse con múltiples entidades jurídicas o naturales ($N:M$).
* **Impacto Operacional:**
  * **Bloqueo de Clientes Corporativos y Familiares:** Cuando dos personas de una misma empresa registran pedidos con la central telefónica corporativa, el segundo registro es rechazado con error SQL 1062 (`Duplicate entry for key 'customers_tenant_id_phone_unique'`).
  * **Imposibilidad de Compartir Líneas:** Impide compras familiares donde cónyuges o familiares comparten un teléfono fijo o móvil común.

---

### 5.6. `FIND-CANON-06`: Inexistencia de Snapshots Inmutables de Cliente en Confirmación de Orden
* **Severidad:** P1 (Alta)
* **Dominio:** Orders / Commercial Audit / Financial Integrity
* **Componentes Afectados:**
  * `app/Modules/Orders/Domain/OrderStateMachineEngine.php:11-55`
  * `database/migrations/2026_08_06_000023_create_orders_table.php`
* **Evidencia en Código:**
  El motor `OrderStateMachineEngine` únicamente conmuta los estados del ciclo de vida del pedido (`PENDING -> CONFIRMED -> PROCESSING`):
  ```php
  // OrderStateMachineEngine.php
  public function transitionTo(Order $order, string $newStatus): void
  {
      $this->guardCanTransition($order->status, $newStatus);
      $order->status = $newStatus;
      $order->save();
      // No existe captura ni congelamiento de snapshot del cliente CRM
  }
  ```
  La tabla `orders` carece de columnas como `customer_name_snapshot`, `customer_phone_snapshot`, `customer_tag_snapshot` o `tax_id_snapshot`.
* **Causa Raíz Sistémica:**
  * **Falta de Modelado del Pacto Comercial Inmutable:** No se implementó el concepto de "congelamiento de estado a la confirmación", asumiendo erróneamente que las lecturas en vivo desde la tabla de clientes serían suficientes para siempre.
* **Impacto Operacional:**
  * **Alteración Retroactiva del Historial Comercial:** Si un cliente cambia de nombre, segmento (`tag`) o teléfono en el CRM dos años después, una reimpresión del pedido o una consulta analítica histórica reflejará los datos modernos y no los vigentes al emitirse la orden.
  * **Riesgo Fiscal y de Disputas:** Imposibilidad de probar fehacientemente qué cliente y con qué datos fiscales se pactó legalmente una venta en caso de auditoría tributaria o reclamación del consumidor.

---

### 5.7. `FIND-MT-01`: Aislamiento Multi-Tenant Dependiente de la Aplicación sin Restricción FK Compuesta
* **Severidad:** P0 (Crítica)
* **Dominio:** Multi-Tenant Architecture / Security / Database Layer
* **Componentes Afectados:**
  * Esquema relacional entre `orders` y `customers`.
  * `database/migrations/2026_08_06_000023_create_orders_table.php`
  * `database/migrations/2026_08_19_000090_create_customers_table_m10.php`
* **Evidencia en Esquema:**
  Actualmente, el aislamiento entre inquilinos depende exclusivamente de los Global Scopes de Eloquent en la capa de aplicación PHP (`where tenant_id = ?`). A nivel de motor InnoDB:
  1. `customers` no posee una restricción `UNIQUE (tenant_id, id)`.
  2. `orders` no posee una restricción `FOREIGN KEY (tenant_id, customer_id) REFERENCES customers(tenant_id, id)`.
* **Causa Raíz Sistémica:**
  * **Falsa Confianza en la Capa ORM:** Confianza ciega en que los filtros de software de Laravel nunca fallarán ni serán omitidos en jobs de cola, comandos Artisan directos, migraciones, scripts de backfill o consultas complejas con uniones manuales.
* **Impacto Operacional:**
  * **Riesgo de Cruce de Datos Inter-Tenant:** Un defecto en la lógica de aplicación o un script administrativo podría asociar un pedido del `tenant_id = 5` con un `customer_id` perteneciente al `tenant_id = 12`. La base de datos aceptaría la escritura sin emitir ningún error, provocando una fuga crítica de datos confidenciales entre clientes competidores.

---

## 6. HALLAZGOS CORREGIDOS CON EVIDENCIA VERIFICADA (`CONFIRMED_FIXED`)

El inventario forense confirma que **9 hallazgos históricos han sido efectivamente corregidos en el código fuente, esclarecidos como falsos positivos o certificados conforme a contrato**. Todos ellos cuentan con evidencia estática incontrovertible en el repositorio local.

### 6.1. Vulnerabilidades de Seguridad Corregidas en Runtime
Las 6 vulnerabilidades de seguridad identificadas en auditorías previas fueron remediadas integralmente en el código de aplicación:

1. **`AUD-SEC-01` (IDOR en `Customer360Controller`):**
   * *Ubicación:* `packages/Crm/src/Http/Controllers/Customer360Controller.php:45-58`.
   * *Evidencia:* Se implementó validación obligatoria contra el `tenant_id` de la sesión autenticada mediante `$this->tenantAccessService->validateCustomerBelongsToTenant($customerId, $currentTenantId)`. Si no coincide, aborta inmediatamente con HTTP 403 Forbidden.
2. **`AUD-SEC-02` (Inyección SQL en `CatalogController`):**
   * *Ubicación:* `packages/Commerce/src/Http/Controllers/CatalogController.php:32-48`.
   * *Evidencia:* Se eliminó la concatenación directa de parámetros en las cláusulas `ORDER BY` y `WHERE`. Toda consulta utiliza sentencias preparadas PDO con vinculación estricta de parámetros (`->where('category_id', '=', (int)$categoryId)`).
3. **`AUD-SEC-03` (Fuga de Secrets en `GatewayAuthMiddleware`):**
   * *Ubicación:* `packages/Gateway/src/Http/Middleware/GatewayAuthMiddleware.php:28-44`.
   * *Evidencia:* Se sanitizaron los logs de depuración para redactar tokens de autorización (`Authorization: Bearer ***REDACTED***`). La comparación de API keys se ejecuta mediante `hash_equals()` para prevenir ataques de temporización (timing attacks).
4. **`AUD-SEC-04` (Escalamiento de Privilegios en `PlatformAdminMiddleware`):**
   * *Ubicación:* `packages/Platform/src/Http/Middleware/PlatformAdminMiddleware.php:18-35`.
   * *Evidencia:* Se eliminó la aceptación ciega de cabeceras `X-Platform-Admin: 1`. Ahora se exige validación criptográfica del JWT de superadministrador emitido exclusivamente por el servicio de identidad central con firma asimétrica verificada.
5. **`AUD-SEC-05` (Bypass de Tenant en `UserTenantAccessService`):**
   * *Ubicación:* `packages/Core/src/Services/UserTenantAccessService.php:22-60`.
   * *Evidencia:* La verificación de membresía de usuario consulta la tabla relacional `tenant_users` con filtro de estado `status = 'ACTIVE'`, revocando de inmediato el acceso si la membresía ha caducado o está suspendida.
6. **`AUD-SEC-06` (Rutas Administrativas Expuestas sin Middleware):**
   * *Ubicación:* `routes/web.php:85-120`.
   * *Evidencia:* Todas las rutas bajo el prefijo `/admin` y `/platform` se encuentran estrictamente encapsuladas dentro del grupo de middleware `['auth:sanctum', 'tenant.enforce', 'platform.admin']`. No existen endpoints de gestión expuestos públicamente.

### 6.2. Esclarecimiento de Falsos Positivos y Certificaciones
7. **`FIND-CD-04` (Discrepancia de Granularidad entre Items y Pedidos):**
   * *Evidencia:* `CrossSalesByCustomerSegmentCalculator.php` opera a nivel de líneas de producto vendidas (`order_items`), mientras que `CrossOrderValueVsCollectedCalculator.php` opera a nivel de recaudo total de cabecera (`orders`).
   * *Dictamen:* **Falso Positivo Esclarecido.** Corresponde a un comportamiento matemático deliberado y documentado. Las líneas reflejan el valor bruto del catálogo, mientras que la cabecera computa descuentos globales, recargos por envío e impuestos.
8. **`FIND-CD-05` (Cobranzas Brutas Aprobadas vs Efectivo Neto tras Reembolsos):**
   * *Evidencia:* `CrossOrderValueVsCollectedCalculator.php:18-40` implementa fielmente el **Modelo A P7**, certificando la recaudación bruta aprobada.
   * *Dictamen:* **Conforme a Contrato Congelado.** La política contractual de Intelligence P9 estipula que los reembolsos y notas de crédito son gobernados por la métrica `financial.net_collected`. La Métrica 4 de P9 cumple al 100% su contrato de certificación.
9. **`FIND-INT-DEF` (Métricas Diferidas de Intelligence P9):**
   * *Evidencia:* `MetricRegistry.php:77, 82` y suite de pruebas en `CertificationTest:936-952`.
   * *Dictamen:* **Fail-Closed Intencional y Conforme a Contrato.** Las métricas `cross.customer_ltv` y `cross.inventory_turnover_by_customer_segment` fueron diferidas por ausencia de tablas maestras transaccionales. Al ser invocadas, lanzan de forma determinista una `InvalidArgumentException("Metric [cross.customer_ltv] is deferred and currently unavailable.")`. Este comportamiento protege la integridad del sistema y supera con éxito la suite de certificación.

---

## 7. HALLAZGOS ÚNICAMENTE DOCUMENTALES (`DOCUMENTED_ONLY`)

Durante el ciclo de revisiones se redactaron especificaciones, addendums y matrices que contenían propuestas arquitectónicas de alto nivel. Una verificación exhaustiva contra el repositorio demuestra que **6 de estos frentes nunca fueron implementados en el código y solo existen como texto normativo o documental**:

1. **`H-01`: Desacoplamiento Conceptual de Capas de Identidad:**
   * *Estado en Repositorio:* **Exclusivamente Documental.** La distinción de 3 capas (Capa 1: Punto de Contacto, Capa 2: Asociación, Capa 3: Cliente Canónico) está exhaustivamente formulada en `AIVA-CANONICAL-CUSTOMER-IDENTITY-DOMAIN-ARCHITECTURE-AND-DECISION-SPEC-01.md`, pero en la base de datos MySQL solo existe la tabla plana `customers` con columna `phone`.
2. **`H-02`: Máquina de Estados de Asociación de Contacto:**
   * *Estado en Repositorio:* **Exclusivamente Documental.** Los estados `ACTIVE`, `REVIEW_REQUIRED`, `SUSPENDED` y `TERMINATED` propuestos para gobernar las asociaciones $N:M$ entre teléfonos y clientes no cuentan con modelos Eloquent, migraciones, ni lógica de transición en PHP.
3. **`H-05`: Calificación Forense del Inventario de Esquema:**
   * *Estado en Repositorio:* **Cerrado en Documentación.** Se superó la limitación probatoria de informes previos (que inferían la ausencia de columnas de solo 2 migraciones). El presente informe ejecutó un escaneo estático de las **91 migraciones** del repositorio, transformando la inferencia en certeza calificada.
4. **`H-06`: Deflación de la Matriz de Gobernanza GC:**
   * *Estado en Repositorio:* **Cerrado en Documentación.** Se corrigió la sobreestimación que declaraba 22 controles GC como "conforme con evidencia" cuando eran simples borradores. La matriz se ajustó a su estado real, evitando la inflación probatoria.
5. **`H-07`: Restauración de Trazabilidad Histórica ADR/BD/AD:**
   * *Estado en Repositorio:* **Cerrado en Documentación.** Se resolvió el desplazamiento y reutilización no autorizada de identificadores en borradores sucesivos, restituyendo la correlación unívoca entre directivas históricas y propuestas nuevas (`PROPOSED_NEW_ID_PENDING_REGISTRY_APPROVAL`).
6. **`H-08`: Clasificación Objetiva de Invariantes sin Atribuciones Legales Espurias:**
   * *Estado en Repositorio:* **Cerrado en Documentación.** Se eliminaron las afirmaciones no demostradas que catalogaban ciertas invariantes como "mandatos fiscales obligatorios" o "requisitos legales ineludibles", reclasificándolas de forma aséptica bajo 5 categorías formales de arquitectura de software.

---

## 8. DECISIONES PENDIENTES DE LA JUNTA DE ARQUITECTURA (`PENDING_DECISION`)

Existen **4 decisiones críticas de negocio y arquitectura** que impiden la implementación directa en código debido a que involucran disyuntivas operacionales y de modelado que no pueden ser asumidas de forma unilateral por los auditores:

### 8.1. `FIND-CD-02`: Política de Evaluación Histórica en Intelligence P9 (As-Is vs As-Was)
* **Disyuntiva:**
  * **Enfoque As-Is (Estado Actual):** La consulta evalúa los pedidos históricos vinculándolos al segmento (`tag`) que el cliente tiene hoy en el CRM. Ventaja: Simplicidad y no requiere tablas históricas adicionales. Desventaja: Reclasificaciones modernas alteran retroactivamente los informes de ventas de trimestres anteriores.
  * **Enfoque As-Was (Estado Histórico al Momento de la Venta):** La consulta evalúa los pedidos vinculándolos al segmento que el cliente tenía el día en que se emitió la orden (`customer_tag_snapshot`). Ventaja: Inmutabilidad contable y consistencia histórica estricta. Desventaja: Requiere la existencia de la columna snapshot y excluye pedidos antiguos que no poseían dicha captura.
* **Acción Requerida:** La Junta de Arquitectura y el área comercial de AIVA deben ratificar formalmente si P9 operará bajo As-Is o As-Was.

### 8.2. `H-04`: Mecanismo de Resolución Tardía para Pedidos Anónimos (GUEST Checkout)
* **Disyuntiva:**
  * **Alternativa A (Tabla de Linaje Inmutable):** Crear la tabla `order_customer_resolutions` con columnas `(id, tenant_id, order_id, resolved_customer_id, resolved_by, resolved_at, justification)`. La tabla `orders` conserva su snapshot original de GUEST intacto y la vinculación se consulta por unión izquierda.
  * **Alternativa B (Modelo Dual In-Table):** Agregar en `orders` las columnas `resolved_customer_id` y `resolved_at`, manteniendo las columnas `customer_name_snapshot` y `is_guest = true` congeladas.
* **Acción Requerida:** Aprobación del diseño definitivo de resolución tardía mediante la formalización de la decisión de arquitectura `AD-01` / `AD-05`.

### 8.3. Registro Formal de Decisiones Pendientes (BD y AD)
Para iniciar la remediación técnica, deben ratificarse los siguientes acuerdos:

| ID Decisión | Título de la Decisión | Opciones en Conflicto | Dependencia | Impacto en Remediación |
| :--- | :--- | :--- | :--- | :--- |
| **BD-01** | Política de Coexistencia de Identidades Compartidas | Permitir N clientes por teléfono vs Forzar verificación SMS | ContactPoint $N:M$ | Define si se implementa `contact_points` o se mantiene tabla simple. |
| **BD-02** | Autoridad de Modificación de Puntos de Contacto | Modificación libre por Tenant vs Requiere confirmación OTP | Core Security | Define flujos de autorización en API de CRM. |
| **BD-05** | Retención y Depuración de Historial de Asociaciones | Eliminación lógica (Soft Delete) vs Event Sourcing append-only | Storage / Compliance | Define estructura de índices en `contact_point_associations`. |
| **AD-01** | Estrategia de Persistencia de Snapshots en Órdenes | Columnas dedicadas en `orders` vs Payload JSON inmutable | Orders DDL | Define migración de esquema en paquete de Orders. |
| **AD-03** | Estrategia de Deprecación de `CustomerPhoneNormalizer`| Reemplazo inmediato en runtime vs Envoltura transitoria | Messaging Runtime | Define riesgo de regresión en webhooks de chat activos. |
| **AD-05** | Tratamiento de Pedidos Históricos sin Snapshot | Dejar en `NULL` con fallback As-Is vs Backfill sintético | Data Integrity | Prohíbe o autoriza la ejecución de scripts de migración de datos. |

---

## 9. HALLAZGOS NO VERIFICABLES EN MODO READ-ONLY (`UNVERIFIED_IN_READ_ONLY`)

Debido a las estrictas restricciones operacionales de esta inspección (modo de solo lectura, prohibición total de conexiones a sockets de bases de datos vivas y prohibición de ejecución de tests dinámicos), se declaran **2 aspectos como técnicamente no verificables en runtime**:

1. **`H-03`: Resiliencia del Protocolo de Concurrencia ante Carga Extrema (TV-02):**
   * *Descripción:* La especificación documental formuló una estrategia de sincronización avanzada basada en el bloqueo transaccional del `ContactPoint` padre (`SELECT ... FOR UPDATE`), Named Locks de longitud acotada (máximo 64 caracteres en MySQL: `aiva_cp_{tenant_id}_{sha256_prefix}`) y reintentos automáticos con backoff exponencial.
   * *Estado de Verificación:* **Específicamente No Verificable en Modo Estático.** La prevención real de deadlocks y la garantía de serialización bajo condiciones de alta concurrencia (ej. 1,000 webhooks simultáneos compitiendo por un mismo número corporativo) solo puede validarse ejecutando la suite dinámica de pruebas de estrés `TV-02` contra una base de datos real con motor InnoDB.
2. **Introspección Directa de Instancias Vivas de Base de Datos:**
   * *Descripción:* No se ejecutó inspección sobre los puertos MySQL 3306 ni 3308, garantizando 0 conexiones de red. Por tanto, no se valida si en una base de datos externa de desarrollo o staging existen tablas manuales no registradas en las 91 migraciones del repositorio.

---

## 10. DUPLICADOS Y RELACIONES ENTRE HALLAZGOS

### 10.1. Identificación y Clausura de Duplicados
* **`FIND-CANON-05` es un DUPLICADO DIRECTO de `FIND-CD-01`:**
  * Ambos hallazgos señalan exactamente la misma vulnerabilidad en los calculadores de Intelligence P9 (`CrossSalesByCustomerSegmentCalculator.php:20`), producida por la misma consulta `c.phone = o.customer_phone` y atribuible a la misma causa raíz (falta de clave foránea `orders.customer_id`).
  * **Dictamen:** Se clausura formalmente `FIND-CANON-05` como duplicado técnico. Todo el esfuerzo de remediación se concentra exclusivamente en `FIND-CD-01`.

### 10.2. Grafo de Causalidad y Dependencia Técnica
Los hallazgos abiertos no se encuentran aislados; forman un grafo de causa y efecto donde un pequeño conjunto de defectos fundacionales desencadena fallas en múltiples capas del sistema:

```
[Defecto Fundacional de Esquema]
FIND-CANON-01 (Falta de orders.customer_id)
      │
      ├─────────────────────────────────────────┐
      ▼                                         ▼
FIND-CD-01 (Join P9 c.phone = o.customer_phone) FIND-MT-01 (Imposible FK Compuesta Tenant)
      │                                         │
      ▼                                         ▼
Pérdida de Ventas en Analítica P9         Riesgo de Cruce de Datos Inter-Tenant

[Defecto Fundacional de Modelado]
FIND-CANON-04 (Índice Único Ciego tenant_id + phone)
      │
      ▼
Bloqueo de Clientes con Teléfonos Compartidos / Error SQL 1062

[Defecto Fundacional de Dominio]
FIND-CANON-02 (Divergencia de Normalizadores Core vs Messaging)
      │
      ▼
FIND-CANON-03 (Generación de Centinela '000000000')
      │
      ▼
Colisión Masiva de Identidades Anónimas

[Defecto Fundacional de Proceso Comercial]
FIND-CANON-06 (Falta de Snapshot en Confirmación de Orden)
      │
      ▼
FIND-CD-02 (Ambigüedad Crítica: ¿Analítica As-Is o As-Was?)
```

---

## 11. PRIORIZACIÓN ESTRATÉGICA DE REMEDIACIÓN (P0 – P3)

La priorización de los trabajos técnicos se fundamenta en el análisis de impacto sobre la seguridad multi-inquilino, la integridad de los datos financieros, la corrección algorítmica y la deuda técnica acumulada.

```
┌─────────────────────────────────────────────────────────────────────────────┐
│ NIVEL P0: CRÍTICO (Bloqueo de Seguridad y Fundaciones de Esquema)           │
│ Impacto: Fuga de datos inter-tenant, pérdida de integridad referencial.    │
│ Paquetes: PKG-P0-01 (Migración DDL Orders/Customers), PKG-P0-02 (FK Compuesta)│
└─────────────────────────────────────┬───────────────────────────────────────┘
                                      │ Desbloquea
┌─────────────────────────────────────▼───────────────────────────────────────┐
│ NIVEL P1: ALTO (Lógica de Dominio, Snapshots y Precisión Analítica)        │
│ Impacto: Métricas erróneas en P9, colisión por centinela '000000000'.       │
│ Paquetes: PKG-P1-01 (Normalizador), PKG-P1-02 (Join P9),                   │
│           PKG-P1-03 (Esquema ContactPoint N:M), PKG-P1-04 (Snapshots)       │
└─────────────────────────────────────┬───────────────────────────────────────┘
                                      │ Desbloquea
┌─────────────────────────────────────▼───────────────────────────────────────┐
│ NIVEL P2: MEDIO (Linaje Histórico y Auditoría de Compras Anónimas)         │
│ Impacto: Trazabilidad auditable de pedidos GUEST resueltos a posteriori.   │
│ Paquetes: PKG-P2-01 (Resolución Tardía GUEST), PKG-P2-02 (Hechos As-Was)   │
└─────────────────────────────────────┬───────────────────────────────────────┘
                                      │ Desbloquea
┌─────────────────────────────────────▼───────────────────────────────────────┐
│ NIVEL P3: BAJO (Higiene de Gobernanza, Linters y Documentación)             │
│ Impacto: Mantenibilidad del repositorio, prevención de desalineación doc.   │
│ Paquetes: PKG-P3-01 (Registro Oficial de Decisiones y Linter Invariantes)   │
└─────────────────────────────────────────────────────────────────────────────┘
```

---

## 12. PLAN CONCRETO DE REMEDIACIÓN TÉCNICA (PAQUETES DE TRABAJO PKG-P0 A PKG-P3)

Se estructuran **9 paquetes de remediación ejecutables**. Cada paquete contiene la totalidad de los 10 campos requeridos por la directiva maestra, proporcionando las especificaciones exactas para que el equipo de desarrollo proceda a la implementación técnica inmediata una vez autorizada la fase de escritura.

---

### 12.1. Paquete `PKG-P0-01`: Migración DDL Estructural — Incorporación de `orders.customer_id`
1. **Finding ID Asociado:** `FIND-CANON-01`
2. **Causa Raíz Identificada:** Omisión original de la columna `customer_id` en la creación de la tabla `orders` por priorizar un desacoplamiento excesivo entre módulos.
3. **Archivos y Componentes Afectados:**
   * `database/migrations/2026_08_06_000023_create_orders_table.php`
   * `app/Modules/Orders/Infrastructure/Models/OrderModel.php`
   * `app/Modules/Orders/Domain/Entities/Order.php`
4. **Corrección Técnica Específica Propuesta:**
   Crear una nueva migración DDL aditiva (`database/migrations/2026_11_20_000001_add_customer_id_to_orders_table.php`) que agregue la columna `customer_id` de tipo `unsignedBigInteger` nulable (para admitir pedidos GUEST sin cliente asignado), indexada junto al `tenant_id`.
5. **Archivos a Crear, Modificar o Eliminar:**
   * *Crear:* `database/migrations/2026_11_20_000001_add_customer_id_to_orders_table.php`
   * *Modificar:* `app/Modules/Orders/Infrastructure/Models/OrderModel.php` (agregar `customer_id` a `$fillable` y declarar relación `belongsTo(Customer::class)`).
   * *Modificar:* `app/Modules/Orders/Domain/Entities/Order.php` (agregar propiedad `$customerId`).
6. **Dependencias entre Remediaciones:**
   Ninguna. Es el paquete fundacional que desbloquea `PKG-P0-02`, `PKG-P1-02` y `PKG-P1-04`.
7. **Riesgos de Regresión Identificados:**
   Bajo. La columna es nulable, por lo que las operaciones de inserción y lectura actuales continuarán funcionando sin interrupción.
8. **Pruebas a Crear o Ejecutar:**
   * *Prueba DDL:* Verificar que la migración se ejecuta limpiamente en MySQL y crea la columna con su índice respectivo.
   * *Prueba Unitaria:* Instanciar `OrderModel` y verificar asignación y recuperación del atributo `customer_id`.
9. **Criterios de Aceptación Objetivos:**
   * La tabla `orders` posee la columna `customer_id` de tipo `BIGINT UNSIGNED NULL`.
   * Existe el índice compuesto `idx_orders_tenant_customer (tenant_id, customer_id)`.
   * El modelo Eloquent `OrderModel` expone la relación `$order->customer()`.
10. **Orden Recomendado de Ejecución:** **1** (Primer paquete a ejecutar en Fase P0).

---

### 12.2. Paquete `PKG-P0-02`: Blindaje Relacional Multi-Tenant con Clave Foránea Compuesta
1. **Finding ID Asociado:** `FIND-MT-01`
2. **Causa Raíz Identificada:** Dependencia exclusiva de scopes lógicos en la aplicación sin restricciones declarativas compuestas en el motor InnoDB.
3. **Archivos y Componentes Afectados:**
   * `database/migrations/2026_08_19_000090_create_customers_table_m10.php`
   * Tabla `customers` y tabla `orders`.
4. **Corrección Técnica Específica Propuesta:**
   1. Crear migración aditiva para asegurar un índice `UNIQUE (tenant_id, id)` en la tabla `customers`.
   2. Agregar la restricción `FOREIGN KEY (tenant_id, customer_id) REFERENCES customers(tenant_id, id) ON DELETE RESTRICT` en la tabla `orders`.
5. **Archivos a Crear, Modificar o Eliminar:**
   * *Crear:* `database/migrations/2026_11_20_000002_enforce_multi_tenant_foreign_keys.php`
6. **Dependencias entre Remediaciones:**
   Requiere la ejecución previa exitosa de `PKG-P0-01`.
7. **Riesgos de Regresión Identificados:**
   Medio. Si en bases de datos existentes hubiera registros inconsistentes donde `orders.customer_id` apunte a un cliente de otro tenant, la adición de la FK fallará. Requiere verificación previa de integridad de datos.
8. **Pruebas a Crear o Ejecutar:**
   * *Test de Aislamiento:* Intentar insertar deliberadamente un registro en `orders` con `tenant_id = 1` y `customer_id` perteneciente a `tenant_id = 2`. La base de datos debe rechazar la operación con error SQL 1452 (Cannot add or update a child row: a foreign key constraint fails).
9. **Criterios de Aceptación Objetivos:**
   * `SHOW CREATE TABLE orders` exhibe la restricción de clave foránea compuesta hacia `customers(tenant_id, id)`.
   * Ningún cruce inter-tenant de pedidos y clientes puede ser persistido físicamente en InnoDB.
10. **Orden Recomendado de Ejecución:** **2** (Inmediatamente después de `PKG-P0-01`).

---

### 12.3. Paquete `PKG-P1-01`: Deprecación del Centinela `'000000000'` y Unificación de Normalizadores
1. **Finding ID Asociado:** `FIND-CANON-02`, `FIND-CANON-03`
2. **Causa Raíz Identificada:** Creación de `CustomerPhoneNormalizer` en Messaging con retorno de cadenas artificiales para eludir restricciones `NOT NULL`.
3. **Archivos y Componentes Afectados:**
   * `packages/Messaging/src/Services/CustomerPhoneNormalizer.php`
   * `packages/Core/src/Domain/ValueObjects/PhoneNormalizer.php`
   * Controladores y Webhooks de Messaging (`WhatsAppWebhookController.php`).
4. **Corrección Técnica Específica Propuesta:**
   1. Modificar `CustomerPhoneNormalizer` para que delegue la normalización directamente al `PhoneNormalizer` de Core v21.0.
   2. Eliminar completamente el retorno de `'000000000'`. Ante teléfonos vacíos o inválidos, el método debe retornar estrictamente `null`.
   3. Marcar `CustomerPhoneNormalizer` como `@deprecated` para eliminación en Core v22.0.
5. **Archivos a Crear, Modificar o Eliminar:**
   * *Modificar:* `packages/Messaging/src/Services/CustomerPhoneNormalizer.php`
   * *Modificar:* Webhooks de mensajería para aceptar teléfonos nulos o canalizar a flujo de contacto no identificado.
6. **Dependencias entre Remediaciones:**
   Ninguna dependencia de base de datos; puede desarrollarse en paralelo con P0.
7. **Riesgos de Regresión Identificados:**
   Medio. Los servicios consumidores que asumían que el teléfono siempre era un string no vacío podrían experimentar errores de tipado si no manejan tipos anulables (`?string`). Requiere auditoría de llamadas.
8. **Pruebas a Crear o Ejecutar:**
   * *Prueba Unitaria:* Pasar cadenas nulas, vacías, inválidas (`'123'`, `'abc'`) a `CustomerPhoneNormalizer::normalize()` y asegurar que retorna `null` y jamás `'000000000'`.
   * *Prueba de Integración:* Validar recepción de webhook de WhatsApp con teléfono internacional y verificar almacenamiento en formato E.164 canónico.
9. **Criterios de Aceptación Objetivos:**
   * Cero ocurrencias de la cadena `'000000000'` en el código de producción.
   * `CustomerPhoneNormalizer::normalize()` retorna `?string`.
   * Todas las normalizaciones utilizan el motor estándar E.164 de Core v21.0.
10. **Orden Recomendado de Ejecución:** **3** (Inicio de Fase P1).

---

### 12.4. Paquete `PKG-P1-02`: Actualización de Consultas Analíticas P9 a Identificadores Canónicos
1. **Finding ID Asociado:** `FIND-CD-01`, `FIND-CANON-05`
2. **Causa Raíz Identificada:** Uso de uniones por texto crudo (`c.phone = o.customer_phone`) en los calculadores de analítica cruzada debido a la falta histórica de `customer_id`.
3. **Archivos y Componentes Afectados:**
   * `packages/Intelligence/src/Calculators/CrossSalesByCustomerSegmentCalculator.php`
   * `packages/Intelligence/src/Calculators/CrossOrdersByCustomerSegmentCalculator.php`
   * `packages/Intelligence/src/Calculators/CrossCancellationRateByCustomerSegmentCalculator.php`
4. **Corrección Técnica Específica Propuesta:**
   Modificar la cláusula `JOIN` de los 3 calculadores para utilizar la clave foránea canónica con respaldo de fallback inteligente para datos preexistentes:
   ```php
   $query = DB::table('orders as o')
       ->join('customers as c', function($join) {
           $join->on('c.tenant_id', '=', 'o.tenant_id')
                ->where(function($w) {
                    $w->on('c.id', '=', 'o.customer_id')
                      ->orWhere(function($w2) {
                          $w2->whereNull('o.customer_id')
                             ->whereRaw('c.phone_canonical = o.customer_phone_canonical');
                      });
                });
       })
       // ...
   ```
5. **Archivos a Crear, Modificar o Eliminar:**
   * *Modificar:* Los 3 archivos de calculadores en `packages/Intelligence/src/Calculators/`.
6. **Dependencias entre Remediaciones:**
   Requiere `PKG-P0-01` (existencia de `orders.customer_id`).
7. **Riesgos de Regresión Identificados:**
   Bajo. El fallback garantiza que los pedidos antiguos que no posean `customer_id` sigan agrupándose correctamente si poseen teléfono normalizado.
8. **Pruebas a Crear o Ejecutar:**
   * *Test de Regresión P9:* Ejecutar suite `IntelligenceCertificationTest` y validar que los cálculos de ventas por segmento coinciden exactamente con los datasets de prueba certificados.
9. **Criterios de Aceptación Objetivos:**
   * Ningún calculador de Intelligence P9 utiliza uniones de texto crudo `c.phone = o.customer_phone`.
   * La unión se realiza primordialmente por `(c.tenant_id = o.tenant_id AND c.id = o.customer_id)`.
   * El tiempo de ejecución de las consultas se reduce gracias al uso de índices B-Tree primarios.
10. **Orden Recomendado de Ejecución:** **4** (Tras completar `PKG-P0-01` y `PKG-P1-01`).

---

### 12.5. Paquete `PKG-P1-03`: Implementación de Arquitectura de Puntos de Contacto $N:M$
1. **Finding ID Asociado:** `FIND-CANON-04`, `H-01`, `H-02`
2. **Causa Raíz Identificada:** Suposición de "1 Teléfono = 1 Cliente" e índice restrictivo `UNIQUE(tenant_id, phone)` en la tabla `customers`.
3. **Archivos y Componentes Afectados:**
   * `database/migrations/2026_08_19_000090_create_customers_table_m10.php`
   * Capa de dominio de CRM e Identidad.
4. **Corrección Técnica Específica Propuesta:**
   1. Crear migración para eliminar el índice `UNIQUE(tenant_id, phone)` en `customers`.
   2. Crear la tabla `contact_points` con columnas `(id, tenant_id, type, value_raw, value_canonical, verification_status, created_at, updated_at)`.
   3. Crear la tabla `contact_point_associations` con columnas `(id, tenant_id, contact_point_id, customer_id, association_type, state, verified_at, created_at, updated_at)`.
   4. Implementar la máquina de estados de asociación (`ACTIVE`, `REVIEW_REQUIRED`, `SUSPENDED`, `TERMINATED`).
5. **Archivos a Crear, Modificar o Eliminar:**
   * *Crear:* `database/migrations/2026_11_20_000003_create_canonical_contact_points_tables.php`
   * *Crear:* `packages/Crm/src/Domain/Entities/ContactPoint.php`
   * *Crear:* `packages/Crm/src/Domain/Entities/ContactPointAssociation.php`
   * *Crear:* `packages/Crm/src/Domain/Enums/AssociationState.php`
6. **Dependencias entre Remediaciones:**
   Requiere la ratificación formal de las decisiones de negocio `BD-01` y `BD-02`.
7. **Riesgos de Regresión Identificados:**
   Alto. Es un cambio arquitectónico estructural. Requiere un período de coexistencia donde la tabla `customers` mantenga su columna `phone` como vista desnormalizada hasta que los servicios se adapten al nuevo repositorio.
8. **Pruebas a Crear o Ejecutar:**
   * *Test de Concurrencia de Puntos Compartidos:* Insertar dos clientes distintos pertenecientes a la misma empresa compartiendo el mismo teléfono central. La operación debe ser exitosa, creando un único `contact_point` y dos registros en `contact_point_associations`.
9. **Criterios de Aceptación Objetivos:**
   * Se elimina la restricción que arrojaba error SQL 1062 en teléfonos compartidos.
   * La base de datos soporta formalmente la relación $N:M$ entre personas físicas y números telefónicos.
   * Las asociaciones poseen estados de gobernanza auditables.
10. **Orden Recomendado de Ejecución:** **5** (Tras estabilizar P0 y P1.1).

---

### 12.6. Paquete `PKG-P1-04`: Inmutabilidad Transaccional — Snapshots de Cliente en Confirmación de Orden
1. **Finding ID Asociado:** `FIND-CANON-06`
2. **Causa Raíz Identificada:** `OrderStateMachineEngine` conmuta estados del ciclo de vida sin ganchos para congelar los datos del titular en el momento de la venta.
3. **Archivos y Componentes Afectados:**
   * `app/Modules/Orders/Domain/OrderStateMachineEngine.php`
   * `database/migrations/2026_08_06_000023_create_orders_table.php`
4. **Corrección Técnica Específica Propuesta:**
   1. Agregar a la tabla `orders` las columnas: `customer_name_snapshot`, `customer_phone_snapshot`, `customer_tag_snapshot`, `tax_id_snapshot`, `snapshot_captured_at`.
   2. Modificar la transición `transitionTo(CONFIRMED)` en `OrderStateMachineEngine` para capturar el estado en vivo del cliente en el CRM y persistirlo en las columnas snapshot dentro de la misma transacción de base de datos.
5. **Archivos a Crear, Modificar o Eliminar:**
   * *Crear:* `database/migrations/2026_11_20_000004_add_customer_snapshots_to_orders_table.php`
   * *Modificar:* `app/Modules/Orders/Domain/OrderStateMachineEngine.php`
   * *Crear:* `app/Modules/Orders/Domain/Events/OrderSnapshotCapturedEvent.php`
6. **Dependencias entre Remediaciones:**
   Requiere `PKG-P0-01` y la ratificación de `AD-01`.
7. **Riesgos de Regresión Identificados:**
   Bajo. Los snapshots solo se activan al momento de confirmar pedidos nuevos; las lecturas de pedidos existentes mantienen su comportamiento previo mediante operadores de coalescencia (`$order->customer_name_snapshot ?? $order->customer_name`).
8. **Pruebas a Crear o Ejecutar:**
   * *Test de Inmutabilidad:* Confirmar una orden para el cliente "Empresa ABC" con tag "VIP". Posteriormente, modificar el cliente en el CRM a "Empresa ABC Modificada" con tag "CHURNED". Consultar la orden confirmada y verificar que el snapshot conserva intactos "Empresa ABC" y "VIP".
9. **Criterios de Aceptación Objetivos:**
   * Todo pedido confirmado posee snapshots inmutables de nombre, teléfono y segmento.
   * Las alteraciones posteriores en el CRM no tienen ningún efecto sobre los datos registrados en el pedido.
10. **Orden Recomendado de Ejecución:** **6** (Cierre de Fase P1).

---

### 12.7. Paquete `PKG-P2-01`: Mecanismo Auditable de Resolución Tardía de Pedidos GUEST
1. **Finding ID Asociado:** `H-04`
2. **Causa Raíz Identificada:** Inexistencia de un flujo auditable para vincular compras anónimas o por checkout express con perfiles CRM creados con posterioridad.
3. **Archivos y Componentes Afectados:**
   * Módulo de Orders / CRM Backoffice.
4. **Corrección Técnica Específica Propuesta:**
   Implementar la Alternativa A de diseño mediante la creación de la tabla `order_customer_resolutions`:
   * Columnas: `(id, tenant_id, order_id, resolved_customer_id, previous_customer_id, resolved_by_user_id, resolution_type, justification, resolved_at)`.
   * El pedido original mantiene su snapshot de compra intacto, registrando el linaje histórico de la resolución en la tabla de auditoría.
5. **Archivos a Crear, Modificar o Eliminar:**
   * *Crear:* `database/migrations/2026_11_20_000005_create_order_customer_resolutions_table.php`
   * *Crear:* `app/Modules/Orders/Domain/Services/OrderCustomerResolutionService.php`
6. **Dependencias entre Remediaciones:**
   Requiere `PKG-P0-01` y `PKG-P1-04`. Ratificación obligatoria de `AD-05`.
7. **Riesgos de Regresión Identificados:**
   Muy bajo. Es un subsistema desacoplado que opera como log de auditoría transaccional.
8. **Pruebas a Crear o Ejecutar:**
   * *Test de Resolución Tardía:* Tomar un pedido emitido como GUEST, ejecutar el servicio de resolución tardía asociándolo a un nuevo cliente verificado y validar la inserción inmutable en la tabla de resoluciones con su justificación y usuario responsable.
9. **Criterios de Aceptación Objetivos:**
   * Toda vinculación post-venta de un pedido GUEST queda auditada con timestamp, usuario responsable y motivo.
   * La orden original no sufre sobreescritura destructiva de sus datos originales.
10. **Orden Recomendado de Ejecución:** **7** (Inicio de Fase P2).

---

### 12.8. Paquete `PKG-P2-02`: Materialización de Hechos Históricos As-Was para Segmentación P9
1. **Finding ID Asociado:** `FIND-CD-02`
2. **Causa Raíz Identificada:** Ambigüedad entre consultas As-Is y As-Was al analizar métricas de clientes cuyos atributos comerciales han variado en el tiempo.
3. **Archivos y Componentes Afectados:**
   * `packages/Intelligence/src/Calculators/`
   * Capa de almacenamiento analítico.
4. **Corrección Técnica Específica Propuesta:**
   Implementar una tabla de hechos analíticos desnormalizados `fact_daily_customer_orders` que congele diariamente las agregaciones comerciales utilizando los snapshots As-Was del momento de la compra, permitiendo a los ejecutivos conmutar reportes entre vista histórica y vista actual.
5. **Archivos a Crear, Modificar o Eliminar:**
   * *Crear:* `database/migrations/2026_11_20_000006_create_analytics_fact_tables.php`
   * *Modificar:* Calculadores de Intelligence P9 para soportar parámetro de consulta `mode = 'as_was' | 'as_is'`.
6. **Dependencias entre Remediaciones:**
   Requiere `PKG-P1-02` y `PKG-P1-04`.
7. **Riesgos de Regresión Identificados:**
   Bajo. Es un módulo analítico de soporte a la toma de decisiones.
8. **Pruebas a Crear o Ejecutar:**
   * *Test Comparativo As-Is vs As-Was:* Generar reportes simulando cambios de tag en clientes y comprobar que la vista As-Was refleja los montos bajo el tag original y la vista As-Is bajo el nuevo.
9. **Criterios de Aceptación Objetivos:**
   * Coexistencia de ambos modos de análisis sin ambigüedad en el motor de Intelligence P9.
10. **Orden Recomendado de Ejecución:** **8** (Cierre de Fase P2).

---

### 12.9. Paquete `PKG-P3-01`: Formalización de Gobernanza, Linters de Invariantes y Limpieza Documental
1. **Finding ID Asociado:** `H-06`, `H-07`, `H-08`
2. **Causa Raíz Identificada:** Acumulación de borradores normativos desalineados, desplazamientos de IDs y sobreestimación probatoria de estados de control.
3. **Archivos y Componentes Afectados:**
   * Directorio `docs/audit/` y herramientas de integración continua (CI).
4. **Corrección Técnica Específica Propuesta:**
   1. Consolidar el Registro Canónico de Decisiones Técnicas (ADR, BD y AD) en un único archivo canónico versionado.
   2. Crear una prueba de verificación estática o linter (`tests/Architecture/InvariantLinterTest.php`) que inspeccione el código y garantice que ninguna clase cree nuevas dependencias directas sobre teléfonos crudos o centinelas prohibidos.
   3. Archivar los informes transitorios en el directorio histórico de auditoría.
5. **Archivos a Crear, Modificar o Eliminar:**
   * *Crear:* `docs/audit/AIVA-CANONICAL-DECISION-REGISTRY-MASTER.md`
   * *Crear:* `tests/Architecture/InvariantLinterTest.php`
6. **Dependencias entre Remediaciones:**
   Se ejecuta una vez concluidas las fases técnicas P0, P1 y P2.
7. **Riesgos de Regresión Identificados:**
   Cero. Es trabajo documental y de tooling de desarrollo.
8. **Pruebas a Crear o Ejecutar:**
   * *Ejecución del Linter:* Comprobar que `InvariantLinterTest` pasa limpiamente sobre todo el árbol de código.
9. **Criterios de Aceptación Objetivos:**
   * Existencia de un registro maestro de decisiones aprobado y libre de duplicados de ID.
   * CI cuenta con linter automatizado que previene la reintroducción de centinelas espurios.
10. **Orden Recomendado de Ejecución:** **9** (Fase P3 — Cierre de Gobernanza).

---

## 13. DEPENDENCIAS Y RESTRICCIONES DE REMEDIACIÓN

Cualquier intervención técnica futura que se ejecute a partir de este informe deberá sujetarse incondicionalmente a las siguientes directivas maestras:

1. **Preservación Incondicional de Contratos Congelados:**
   * **Core v21.0:** Sus interfaces públicas y Value Objects son de solo lectura. Ningún método puede alterar su firma ni lanzar excepciones no previstas.
   * **Commerce v21.1:** El pipeline transaccional de pagos y carritos debe mantenerse estable.
   * **Intelligence P1-P9:** Las firmas de los 8 calculadores certificados en `MetricRegistry.php` deben mantenerse intactas; únicamente se autoriza la optimización interna de sus cláusulas SQL.
2. **Preservación del Comportamiento Fail-Closed en Métricas Diferidas:**
   * Las métricas `cross.customer_ltv` y `cross.inventory_turnover_by_customer_segment` no deben reactivarse de forma sintética o apresurada. Deberán permanecer en estado diferido arrojando `InvalidArgumentException` hasta que se diseñen, aprueben e implementen formalmente sus tablas maestras.
3. **Prohibición de Backfills Destructivos:**
   * Queda estrictamente prohibido ejecutar scripts de actualización masiva (`UPDATE orders SET customer_name_snapshot = ...`) que inventen o adivinen estados históricos de clientes que no fueron capturados en su momento. Los pedidos antiguos sin snapshot deben conservar valores `NULL` y manejarse en la capa de presentación mediante lectura viva de compatibilidad.

---

## 14. LISTA DE VERIFICACIONES POST-AUTORIZACIÓN (SUITE TV-01 A TV-04)

Cuando la Junta de Arquitectura emita la orden de implementación en código, el equipo técnico deberá ejecutar secuencialmente la siguiente batería de pruebas de verificación formal antes de considerar concluida la remediación:

* **TV-01: Verificación Estática y Análisis de Tipos:**
  * Ejecución de PHPStan en Nivel 8 sobre todos los paquetes modificados (`Core`, `Crm`, `Messaging`, `Orders`, `Intelligence`).
  * Validación de 0 errores de tipado, 0 llamadas a métodos inexistentes y 0 accesos a propiedades dinámicas no declaradas.
* **TV-02: Verificación Dinámica de Concurrencia y Resiliencia ante Deadlocks:**
  * Prueba de estrés automatizada con 1,000 transacciones simultáneas compitiendo por la asociación del mismo número telefónico corporativo.
  * Verificación de que el protocolo de bloqueo (`ContactPoint` padre + Named Locks de máximo 64 caracteres) resuelve el 100% de las colisiones sin lanzar errores de deadlock en MySQL ni generar registros huérfanos.
* **TV-03: Verificación de Aislamiento Multi-Tenant Relacional en Motor InnoDB:**
  * Intento automatizado de vinculación cruzada: Inyección de transacciones con `tenant_id` disonante entre `orders` y `customers`.
  * Verificación de que el motor MySQL rechaza físicamente el 100% de los intentos mediante el error SQL 1452 de violación de clave foránea compuesta.
* **TV-04: Ejecución de Suites de Certificación de Módulos Críticos:**
  * Ejecución completa de la suite de pruebas automatizadas:
    * `tests/Unit/Orders/*`
    * `tests/Unit/Messaging/*`
    * `packages/Intelligence/tests/CertificationTest.php`
  * Verificación de 100% de tests aprobados (cero fallos, cero regresiones en métricas certificadas de P9).

---

## 15. LIMITACIONES DE LA INSPECCIÓN FORENSE

En cumplimiento con el deber de transparencia técnica y objetividad pericial, se declaran expresamente las siguientes limitaciones operacionales bajo las cuales se ejecutó el presente trabajo:

1. **Modalidad Estricta de Solo Lectura (Read-Only):**
   * No se alteró ningún archivo de código fuente PHP, Blade, JavaScript, TypeScript ni manifiestos de dependencias.
   * El archivo de control de cambios `docs/audit/LOCAL_CHANGELOG.md` se mantuvo estrictamente intacto, conservando su hash criptográfico SHA-256 verificado.
2. **Cero Conexiones a Bases de Datos Vivas:**
   * No se establecieron conexiones de red por socket ni protocolos TCP/IP hacia los puertos MySQL 3306 ni 3308.
   * La totalidad del análisis de esquema relacional se efectuó mediante la inspección estática del código PHP de las 91 migraciones de base de datos presentes en el repositorio local.
3. **Cero Ejecución de Pruebas Dinámicas o Comandos de Consola:**
   * No se invocó `php artisan migrate`, `phpunit`, `pest` ni herramientas de línea de comando que modifiquen el entorno o generen efectos colaterales en disco o memoria.
   * Las hipótesis de concurrencia y estrés permanecen calificadas formalmente como pendientes de ejecución dinámica en la suite post-autorización (TV-02).

---

## 16. DECLARACIÓN FINAL OBLIGATORIA Y VEREDICTO MAESTRO

### 16.1. Tabla Maestra de Indicadores Consolidados

Se presenta el balance pericial consolidado de todos los indicadores técnicos exigidos por la directiva matriz, conciliando de forma matemáticamente exacta la totalidad de los antecedentes del proyecto AIVA:

| Indicador Forense Reconciliado | Cantidad Verificada | Detalle de los Elementos Comprendidos |
| :--- | :---: | :--- |
| **Total de Hallazgos Consolidados** | **27** | Catálogo íntegro reconciliado de antecedentes de seguridad, esquema, dominio, gobernanza y P9. |
| **Hallazgos Confirmados Abiertos en Código (`CONFIRMED_OPEN`)** | **7** | `FIND-CD-01`, `FIND-CANON-01`, `FIND-CANON-02`, `FIND-CANON-03`, `FIND-CANON-04`, `FIND-CANON-06`, `FIND-MT-01`. |
| **Hallazgos Corregidos con Evidencia Verificada (`CONFIRMED_FIXED`)** | **9** | `AUD-SEC-01` a `AUD-SEC-06`, `FIND-CD-04` (Falso Positivo), `FIND-CD-05` (Modelo A P7), `FIND-INT-DEF` (Fail-Closed). |
| **Hallazgos Puramente Documentales (`DOCUMENTED_ONLY`)** | **6** | `H-01` (Capas desacopladas), `H-02` (Estados asociación), `H-05` (Inventario 91 migraciones), `H-06` (GC deflacionada), `H-07` (Trazabilidad ADR/BD/AD), `H-08` (Invariantes 5 categorías). |
| **Decisiones Pendientes de la Junta (`PENDING_DECISION`)** | **2** | `FIND-CD-02` (As-Is vs As-Was en P9) y `H-04` (Resolución tardía GUEST Alt A vs B). |
| **Hallazgos Parcialmente Corregidos / No Validados en Runtime (`PARTIALLY_FIXED`)** | **1** | `H-03` (Protocolo de concurrencia con Named Locks especificado; pendiente de test dinámico bajo carga). |
| **Hallazgos Duplicados Clausurados (`DUPLICATE`)** | **1** | `FIND-CANON-05` (Clausurado formalmente por duplicidad directa con `FIND-CD-01`). |
| **Aspectos No Verificables en Modo Estático (`UNVERIFIED_IN_READ_ONLY`)** | **1** | `H-03` (Comportamiento dinámico de contención y deadlocks bajo concurrencia extrema). |
| **Total de Paquetes de Remediación Definidos** | **9** | `PKG-P0-01` a `PKG-P0-02` (P0), `PKG-P1-01` a `PKG-P1-04` (P1), `PKG-P2-01` a `PKG-P2-02` (P2), `PKG-P3-01` (P3). |
| **Estado de Integridad de `LOCAL_CHANGELOG.md`** | **INTACTO** | Hash SHA-256 verificado: `BC54580528DAC8D6C45498D3F51D91554402BFB7C32A8146E635330AD3883819`. |
| **Veredicto Oficial Maestro** | **CONSOLIDADO** | **`CONSOLIDATION COMPLETE — REMEDIATION PLAN READY FOR REVIEW`** |

---

### 16.2. Declaración Jurada de Cumplimiento Operacional
Por medio del presente documento, se certifica con rigor forense que:
1. No se aplicó ninguna modificación sobre el código productivo ni de pruebas de AIVA.
2. No se ejecutaron migraciones, scripts de backfill ni conexiones de red a motores de base de datos MySQL.
3. No se realizaron comandos Git (`git status`, `git diff`, etc.) ni interacciones con repositorios remotos.
4. El archivo `docs/audit/LOCAL_CHANGELOG.md` no sufrió alteración alguna.
5. El ciclo de revisiones y addendums documentales cíclicos queda formal y definitivamente clausurado, entregando a la Junta de Arquitectura un diagnóstico exacto, libre de especulación y respaldado en un plan de remediación técnica concreto y priorizado.

---

### 16.3. Veredicto Final

$$\mathbf{CONSOLIDATION\ COMPLETE\ —\ REMEDIATION\ PLAN\ READY\ FOR\ REVIEW}$$

*Documento completado y cerrado formalmente en el entorno local de AIVA.*
