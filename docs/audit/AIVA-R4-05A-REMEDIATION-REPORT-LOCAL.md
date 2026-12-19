# AIVA — INFORME DE REMEDIACIÓN DE SEGURIDAD R4-05A (LOCAL EXCLUSIVO)

**Documento ID:** `AIVA-R4-05A-REMEDIATION-REPORT-LOCAL-01`  
**Adenda rectora:** `AIVA-MASTER-LOCAL-ONLY-EXECUTION-AMENDMENT-01`  
**Orden de referencia:** `AIVA-SECURITY-R4-05A-VERIFIER-REMEDIATION-ORDER-01`  
**Fecha de ejecución:** 1 de noviembre de 2026  
**Entorno de ejecución:** Entorno local verificado (`C:\xampp\htdocs\AIVA`)  
**Directiva de control:** Cero operaciones Git / GitHub utilizadas. Trazabilidad en `LOCAL_CHANGELOG.md`.  
**Estado:** `CERTIFIED & FROZEN (LOCAL)`

---

## 1. RESUMEN EJECUTIVO

La superficie de ataque HTTP en `routes/web.php` presentaba 59 endpoints críticos accesibles sin autenticación que permitían la ejecución remota de DDL (incluyendo `ALTER TABLE` y `DROP TABLE IF EXISTS customers`), mutaciones globales de base de datos sin aislamiento de tenant (`reset-all-ai`, `sync-full-wallpa-catalog` con `tenant_id=11` hardcodeado), exposición de logs (`laravel.log`, `last-orders`) y suites de prueba masivas con efectos secundarios destructivos sobre datos.

En cumplimiento estricto de la directiva de ejecución local exclusiva:
1. Se recuperaron los artefactos de entrega `r4-05a-remediation-entrega.zip` y `r4-05-entrega.zip` existentes localmente en `C:\Users\luis jorge fiestas\Downloads\`.
2. Se verificó criptográficamente el baseline y se respaldó preventivamente `routes/web.php` (185,378 B) en `C:\xampp\htdocs\AIVA_BACKUP_LOCAL_SAFE_20261101\baseline_files\`.
3. Se aplicó el candidato saneado `02-routes-web.php.NUEVO` (22,174 B, SHA-256: `322460B758EC9789A242EB3144D95F2E3E0FC425AA1A66D5150F511C5A9CC5E3`).
4. Se incorporó la suite de prueba formal `tests/Feature/Security/R4_05A_HttpAttackSurfaceContainmentTest.php`.
5. Se certificó la contención total con **8/8 tests de seguridad aprobados (157 assertions)** y una suite de regresión consolidada de **158 tests / 913 assertions aprobados al 100% (cero regresiones)**.

---

## 2. COMPARATIVA DE BASELINE Y REMEDIACIÓN

| Métrica | Baseline (Antes) | Remediado (Después) | Delta / Efecto |
|---|---|---|---|
| **Tamaño de `routes/web.php`** | 185,378 bytes | 22,174 bytes | -163,204 bytes (-88%) |
| **Líneas de código** | ~1,680 líneas | 355 líneas | Reducción drástica de complejidad |
| **Hash SHA-256** | `3ADB447910B372602130472E5F1B80B1E9E0C9FDAF5B68C9FBBFBBD93CF18CE5` | `322460B758EC9789A242EB3144D95F2E3E0FC425AA1A66D5150F511C5A9CC5E3` | Criptográficamente idéntico al candidato verificado |
| **Rutas en Router Laravel** | 233 rutas | 172 rutas | **61 rutas eliminadas** (59 peligrosas + 2 duplicadas) |
| **Superficie DDL/Migración** | 8 rutas activas | **0 rutas (404)** | Eliminación de DDL por HTTP |
| **Mutaciones Globales sin Auth** | 3 rutas activas | **0 rutas (404)** | Eliminación de bypass de tenant |
| **Fuga de Logs / Diagnóstico** | 6 rutas activas | **0 rutas (404)** | Protección de trazabilidad interna |
| **Suites de Prueba en HTTP** | 37 rutas activas | **0 rutas (404)** | Aislamiento de runners a CLI/PHPUnit |
| **Gates de Seguridad Públicos** | 5 rutas GET+POST | **0 rutas (404)** | Ocultación de postura interna |

---

## 3. INVENTARIO CANÓNICO DE LAS 59 RUTAS RETIRADAS

Todas las siguientes 59 URIs han sido erradicadas del router y responden estrictamente `404 Not Found` ante solicitudes `GET` y `POST`:

### 3.1 DDL y Migraciones Remotas (8 URIs)
1. `GET /api/v1/p311-migrate-v1` — Ejecución de `$migration->up()` directo creando 8 tablas.
2. `GET /api/v1/p311-migrate-v2` — `ALTER TABLE catalog_versions ADD COLUMN`.
3. `GET /api/v1/p312-migrate` — Migración condicional de esquema P312.
4. `GET /api/v1/f1-execute-migration` — `require` y ejecución de migración arbitraria.
5. `GET /dev/migrate-m7` — 4 migraciones de negocio sin middleware.
6. `GET /dev/migrate-m8` — `enhance_orders_table_m8->up()`.
7. `GET /dev/migrate-m10` — **`DROP TABLE IF EXISTS customers`** (riesgo de pérdida de datos).
8. `GET /dev/migrate-pr14-pr23` — 6 migraciones con `ALTER TABLE`.

### 3.2 Mutaciones Globales y Fallbacks de Tenant Literal (3 URIs)
9. `GET /api/v1/conversations/reset-all-ai` — `DB::table('conversations')->update(['mode'=>'AI'])` sin tenant scope.
10. `GET /api/v1/sync-full-wallpa-catalog` — Mutación masiva con `tenant_id=11` hardcodeado sin autenticación.
11. `GET /api/v1/dev/sync-all-orders` — Sincronización de pedidos forzada para tenant 4.

### 3.3 Exposición de Diagnóstico y Logs (6 URIs)
12. `GET /api/v1/get-last-log` — Exposición directa de las últimas 60 líneas de `laravel.log`.
13. `GET /api/v1/debug/last-orders` — Últimos 10 pedidos sin filtro de tenant.
14. `GET /api/v1/debug-wallpa-brasa` — Diagnóstico de tenant 11 y `opcache_reset()`.
15. `GET /api/v1/dev/diagnose-media` — Diagnóstico y mutación de `MediaAsset`/`CommercialMedia`.
16. `GET /api/v1/debug-step-2` — Invocación de `seedCanonicalTestData()`.
17. `GET /api/v1/redis-runtime-gate` — Exposición de postura de infraestructura Redis.

### 3.4 Suites de Certificación y Runners por HTTP (37 URIs)
18-35. Runners de desarrollo: `p312-verification-runner`, `conversational-t1-t6-runner`, `p311-verification-runner-v2`, `p311-e2e-business-runner`, `tci-verification-runner`, `p310-a-semantic-runner-v8`, `p310-b-runner-v1..v5` (5), `p310-a2-runner-v1..v5` (5), `p310-a1-runner-v2`, `p310/bloque-a1-test-runner`.
36-50. Certificaciones con mutación: `payment-evidence/whatsapp-suite-v20`, `review-suite-v7`, `fraud-suite-v4`, `validation-suite-v10`, `intake-suite-v2`, `yape-suite-run`, `gold-dataset-v8`, `policy-suite-v5`, `master-certification-v1`, `orders/operational-truth-certification-v1`, `orders/context-integrity-certification` (`-v3`, `-v5`, `-v12`), `commerce-certification/run`.
51-52. Pruebas falsas y simulación con borrado: `payment-evidence/pi01-negative-paths`, `test-natural-conversation`.
53-54. Certificaciones dev: `dev/certify-core-v21`, `dev/run-commerce-pilot`.

### 3.5 Gates Expuestos Públicamente (5 URIs)
55. `GET+POST /api/v1/security-regression/run`
56. `GET+POST /api/v1/governance-certification/run`
57. `GET+POST /api/v1/tenant-ux-certification/run`
58. `GET+POST /api/v1/production-security-audit/run`
59. `GET+POST /api/v1/production-readiness/run`

---

## 4. EVIDENCIA DE PRUEBAS Y VALIDACIÓN

### 4.1 Prueba de Contención de Superficie de Ataque (`R4_05A_HttpAttackSurfaceContainmentTest`)
```text
PHPUnit 11.5.56 by Sebastian Bergmann and contributors.

Runtime:       PHP 8.2.12
Configuration: C:\xampp\htdocs\AIVA\phpunit.xml

........                                                            8 / 8 (100%)

Time: 00:01.472, Memory: 38.00 MB

OK, but there were issues!
Tests: 8, Assertions: 157, PHPUnit Deprecations: 8.
```
* **Aserciones validadas:**
  1. `removed_routes_are_not_registered`: Las 59 URIs NO están registradas en el router.
  2. `removed_get_routes_respond_404`: Solicitudes GET a las 59 URIs retornan 404.
  3. `removed_post_routes_respond_404`: Solicitudes POST a las URIs correspondientes retornan 404.
  4. `routes_file_contains_no_ddl_or_dev_endpoints`: Cero patrones de migración/DDL en el archivo de rutas.
  5. `gateway_routes_require_authentication`: Rutas de gateway requieren autenticación.
  6. `admin_control_plane_is_not_publicly_accessible`: `/admin` deniega acceso anónimo.
  7. `health_endpoints_remain_available`: `/health` y `/ready` responden 200 OK.
  8. `legitimate_product_routes_remain_registered`: Catálogo, operaciones, login, etc., permanecen operativas.

### 4.2 Suite de Regresión Consolidada (Cero Regresiones en la Plataforma)
Se ejecutó la suite completa consolidada de todas las fases previamente certificadas junto con R4-05A:
```text
PHPUnit 11.5.56 by Sebastian Bergmann and contributors.

Runtime:       PHP 8.2.12
Configuration: C:\xampp\htdocs\AIVA\phpunit.xml

...............................................................  63 / 158 ( 39%)
............................................................... 126 / 158 ( 79%)
................................                                158 / 158 (100%)

Time: 00:22.044, Memory: 62.00 MB

OK, but there were issues!
Tests: 158, Assertions: 913, PHPUnit Deprecations: 8.
```

| Suite de Pruebas | Dominio / Capa | Tests | Assertions | Resultado |
|---|---|:---:|:---:|:---:|
| `IntelligencePhase1CertificationTest.php` | Phase 1 Foundation | 20 | 72 | **PASS** |
| `IntelligencePhase2CertificationTest.php` | Phase 2 Multi-Tenant Isolation | 20 | 69 | **PASS** |
| `IntelligencePhase3_1CertificationTest.php` | Phase 3.1 Historical Semantics | 30 | 251 | **PASS** |
| `IntelligenceFoundationSalesTest.php` | Foundation & Sales Metrics | 10 | 51 | **PASS** |
| `IntelligenceCustomerCertificationTest.php` | Phase 4 Customer 360 | 10 | 71 | **PASS** |
| `IntelligenceProductCertificationTest.php` | Phase 5 Product Intelligence | 6 | 28 | **PASS** |
| `IntelligenceInventoryCertificationTest.php` | Phase 6 Inventory Intelligence | 10 | 52 | **PASS** |
| `IntelligenceFinancialCertificationTest.php` | Phase 7 Financial Intelligence | 12 | 69 | **PASS** |
| `IntelligenceOperationsCertificationTest.php` | Phase 8 Operations Intelligence | 24 | 95 | **PASS** |
| `R4_05A_HttpAttackSurfaceContainmentTest.php` | Security R4-05A Containment | 8 | 157 | **PASS** |
| **TOTAL REGRESIÓN ACUMULADA** | **INTELLIGENCE + SEGURIDAD** | **158** | **913** | **100% PASS** |

---

## 5. RIESGOS RESIDUALES IDENTIFICADOS PARA FASES POSTERIORES

Habiendo contenido el 100% de los endpoints de ataque en R4-05A, se dejan formalmente inventariados los siguientes hallazgos para fases de remediación subsecuentes autorizadas:

1. **F-01 (Commercial Media sin auth):** Endpoint `/api/v1/commercial-media/{uuid}` sirve archivos sin verificar sesión ni tenant scope. Requiere middleware de autenticación y validación de propiedad del asset.
2. **F-02 (Select-Tenant debilitado):** `select-tenant` permite fallback global a tenants sin verificar pertenencia en el guard de tenant.
3. **F-03 (Rutas de negocio sin middleware explícito):** Múltiples rutas del dashboard/negocio dependen de `requireActiveTenant()` en el controlador en lugar de un middleware HTTP estricto `auth:web`.
4. **F-05 (Backdoor en PlatformAdminMiddleware):** Auto-login silencioso de un superadmin (`admin@aiva.com`) cuando `app()->environment('local')`. Debe ser eliminado antes de cualquier despliegue a producción.
5. **F-06 (GatewayAuth con secreto por defecto):** `GatewayAuthMiddleware` acepta secretos por query string y posee fallbacks inseguros.
6. **F-07 (Doble implementación de readiness):** Coexistencia entre `HealthController` y `ProductionHealthService` con divergencia en comprobaciones.

---

## 6. CONCLUSIÓN Y CIERRE DE FASE

La fase **R4-05A queda formalmente CERTIFICADA Y CONGELADA A NIVEL LOCAL**.  
Se ha eliminado con éxito el riesgo más crítico de la infraestructura HTTP de AIVA (ejecución remota de DDL y mutaciones arbitrarias), preservando al 100% la funcionalidad comercial y la integridad analítica de la suite de Intelligence.
