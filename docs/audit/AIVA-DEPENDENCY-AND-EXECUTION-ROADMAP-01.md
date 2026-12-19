# AIVA — HOJA DE RUTA Y GRAFO DE DEPENDENCIAS DE REMEDIACIÓN (GATE 5)

**Documento ID:** `AIVA-DEPENDENCY-AND-EXECUTION-ROADMAP-01`  
**Orden Rectora:** `AIVA-MASTER-LOCAL-INTEGRAL-AUDIT-CONTINUATION-ORDER-02`  
**Adenda:** `AIVA-MASTER-LOCAL-ONLY-EXECUTION-AMENDMENT-01`  
**Fecha de Emisión:** 1 de noviembre de 2026  
**Entorno:** Local exclusivo (`C:\xampp\htdocs\AIVA`) — **CERO OPERACIONES GIT**  
**Estado:** `AUTHORIZED / READY FOR PROGRESSIVE EXECUTION`

---

## 1. GRAFO DE DEPENDENCIAS DE REMEDIACIÓN

```mermaid
graph TD
    classDef p0 fill:#ffebee,stroke:#c62828,stroke-width:2px,color:#b71c1c;
    classDef p1 fill:#fff3e0,stroke:#ef6c00,stroke-width:2px,color:#e65100;
    classDef p2 fill:#e8f5e9,stroke:#2e7d32,stroke-width:2px,color:#1b5e20;

    subgraph "FASE 1: REMEDIACIÓN CRÍTICA P0 (INMEDIATA)"
        A1["AUD-SEC-01: Eliminar DROP TABLE en CRM"]:::p0
        A2["AUD-SEC-02: Eliminar Schema::table en CatalogController"]:::p0
        A3["AUD-SEC-04: Eliminar Backdoor PlatformAdminMiddleware"]:::p0
        A4["AUD-SEC-05: Saneamiento GatewayAuthMiddleware"]:::p0
        A5["AUD-SEC-03: Saneamiento UserTenantAccessService"]:::p0
        A6["AUD-SEC-06: Saneamiento /commercial-media"]:::p0
    end

    subgraph "FASE 2: HARDENING DE ACCESO Y RUTAS P1"
        B1["AUD-TEN-01: Middleware auth en Rutas de Negocio"]:::p1
        B2["AUD-UI-01: Saneamiento POST /logout y CSRF"]:::p1
    end

    subgraph "FASE 3: SANEAMIENTO DE PRUEBAS LEGADAS P1"
        C1["AUD-QA-01: Fixtures de Tenants (UUID faltante)"]:::p1
        C2["AUD-QA-02: Linter ArchitecturalFreezeTest"]:::p1
    end

    subgraph "FASE 4: ROBUSTEZ Y PRODUCCIÓN P2/P3"
        D1["AUD-DB-01: Fallback Redis en Local"]:::p2
        D2["AUD-DOC-01: Rotación de Secretos"]:::p2
    end

    %% Relaciones de Dependencia
    A5 --> B1
    A1 --> C2
    A2 --> C2
    B1 --> B2
    C1 --> C2
    C2 --> D1
```

---

## 2. PAQUETES DE TRABAJO AUTORIZADOS PARA EJECUCIÓN PROGRESIVA

Siguiendo la autorización expresa de la Sección 9 de la Orden (*"Activity está autorizado a corregir progresivamente los defectos cuya causa esté demostrada y cuya solución no modifique contratos congelados... ni ejecute operaciones irreversibles"*):

### PAQUETE 1: `PKG-SEC-01` — Erradicación de DDL en Controladores Web (P0)
- **Alcance:** `AUD-SEC-01` y `AUD-SEC-02`.
- **Archivos:**
  - `app/Modules/CRM/Controllers/Customer360Controller.php` (eliminar sentencias `DROP TABLE IF EXISTS customers` y `create`).
  - `app/Http/Controllers/CatalogController.php` (eliminar alteración de esquema `Schema::table('products')` en el constructor).
- **Garantía:** Cero DDL ejecutado por peticiones web. No afecta contratos ni esquemas.
- **Prueba:** Suite `IntelligenceCustomerCertificationTest` y `IntelligenceProductCertificationTest` (100% PASS).

---

### PAQUETE 2: `PKG-SEC-02` — Cierre de Backdoors y Secretos en Middlewares (P0)
- **Alcance:** `AUD-SEC-04` y `AUD-SEC-05`.
- **Archivos:**
  - `app/Shared/Middleware/PlatformAdminMiddleware.php` (eliminar auto-login en `local` para `admin@aiva.com`).
  - `app/Shared/Middleware/GatewayAuthMiddleware.php` (eliminar secreto público hardcodeado, eliminar lectura por query string y usar `hash_equals`).
- **Garantía:** Cierre inmediato de accesos no autenticados en control plane y gateway.
- **Prueba:** Suite `R4_05A_HttpAttackSurfaceContainmentTest` (100% PASS).

---

### PAQUETE 3: `PKG-SEC-03` — Saneamiento de Tenant Access y Commercial Media (P0)
- **Alcance:** `AUD-SEC-03` y `AUD-SEC-06`.
- **Archivos:**
  - `app/Modules/Tenant/Services/UserTenantAccessService.php` (eliminar superadmin por URL `request()->is('admin*')`, fail-closed para anónimos, eliminar persistencia de `latest_active_tenant_id` en BD).
  - `routes/web.php` (eliminar `@mkdir`, `@copy` y condicional hardcodeado de tenant 11 en `/commercial-media/{uuid}`).
- **Garantía:** Aislamiento estricto de tenant en sesión y lecturas de medios 100% estáticas sin mutación de disco.
- **Prueba:** Suite `IntelligencePhase2CertificationTest` y `MultiTenantIsolationTest`.

---

### PAQUETE 4: `PKG-TEN-01` — Hardening de Rutas Comerciales (P1)
- **Alcance:** `AUD-TEN-01` y `AUD-UI-01`.
- **Archivos:**
  - `routes/web.php` (agrupar rutas comerciales bajo `middleware(['auth:web'])`, migrar `/logout` a `Route::post`).
- **Garantía:** Interfaces de negocio protegidas contra visitantes no autenticados.

---

### PAQUETE 5: `PKG-QA-01` — Saneamiento de Fixtures en Tests Heredados (P1)
- **Alcance:** `AUD-QA-01` y `AUD-QA-02`.
- **Archivos:**
  - `tests/Feature/P313OperationsAndChannelIntegrityTest.php` (incorporar `uuid` en inserts de `tenants`).
  - Controladores auditados por `ArchitecturalFreezeTest`.
- **Garantía:** Aprobación progresiva del 100% de los 297 tests del repositorio.

---

## 3. PROCEDIMIENTO OPERATIVO LOCAL (SIN GIT)

Por cada paquete ejecutado:
1. Respaldar archivos afectados en `C:\xampp\htdocs\AIVA_BACKUP_LOCAL_SAFE_20261101\baseline_files\`.
2. Registrar hashes SHA-256 antes y después.
3. Ejecutar suite de pruebas focalizada y suite completa de regresión (175 tests base).
4. Actualizar `docs/audit/LOCAL_CHANGELOG.md`.
5. Reportar evidencia al usuario antes de pasar al siguiente paquete.
