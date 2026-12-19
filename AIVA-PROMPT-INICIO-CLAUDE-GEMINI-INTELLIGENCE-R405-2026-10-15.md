# AIVA — PROMPT DE INICIO PARA CLAUDE / GEMINI

Lee completo el documento `AIVA-DOCUMENTO-MAESTRO-COMPLETO-2026-10-15.md` antes de actuar. Ese dossier incluye la última implementación reportada del módulo Intelligence (Foundation y P4–P8), los contratos de autoridad, el historial de seguridad y la discrepancia pendiente entre el workspace de Arena y el repositorio local/remoto.

## Primera tarea: reconciliar el repositorio

En el checkout local reportado `C:\xampp\htdocs\AIVA`, el usuario proporcionó esta evidencia:

- HEAD local: `7cf6baf943b6ccdd78ef2d45a19761593f5c482e`.
- Rama: `master`.
- Árbol limpio (`git status --short` vacío; `git diff --check` limpio).
- Historial local visible: `7cf6baf` y `adb0ee4`.
- Remote `origin`: `git@github.com:TecnologiFh/aiva_proyect.git`.
- `git ls-remote --heads origin` no devolvió referencias en esa ejecución.

Esto no coincide con los commits de R4-01 a R4-04 reportados por Arena. No presupongas que esos cambios estén integrados en este checkout o en GitHub. Verifica el estado actual con:

```bash
git rev-parse HEAD
git branch --show-current
git status --short
git diff --check
git remote -v
git log -10 --oneline --decorate
git ls-remote --heads origin
```

Si el remoto no responde, diagnostica conectividad/autenticación sin modificar el historial. No uses `push --force`, `reset --hard`, `git init`, merge o cherry-pick hasta reconciliar los árboles y hashes. Comprueba además que el documento maestro está presente y versionado.

## Tarea posterior, solo cuando haya un baseline verificable

R4-05 está autorizada, pero no hay evidencia aportada aquí de que se haya implementado o certificado. El objetivo es contener endpoints HTTP con mutaciones no autorizadas y rutas de desarrollo/migración/DDL peligrosas, en particular:

- `/api/v1/conversations/reset-all-ai`;
- `/api/v1/sync-full-wallpa-catalog`;
- rutas `/api/dev/*`, `/dev/migrate-*` y otras rutas ejecutables con mutaciones, comandos, seeders, reconstrucción o DDL.

Primero realiza diagnóstico de solo lectura e inventario de rutas ejecutables, middleware, efectos SQL y alcance del tenant. Después implementa únicamente el alcance autorizado. Prueba denegaciones con snapshots antes/después para demostrar ausencia de mutaciones. No rompas webhooks/autenticación legítimos sin inspeccionar sus contratos y controles.

## Restricciones no negociables

- No iniciar R1 (reconstrucción de base de datos).
- No ejecutar migraciones, DDL ni cambios de esquema del producto.
- No modificar contratos congelados Core v21.0 / Commerce v21.1.
- No reimplementar R4-01 a R4-04 si esos cambios se encuentran presentes y verificables.
- No modificar Intelligence durante R4-05 salvo dependencia crítica demostrada y autorización explícita.
- No inventar métricas de Intelligence. P8 está reportado como `CERTIFIED & FROZEN`; la última ratificación es `AIVA-INTELLIGENCE-P8-OPERATIONS-INTELLIGENCE-CERT-02` (01-10-2026). Métricas autorizadas: `operations.orders_count`, `operations.orders_by_status`, `operations.orders_by_fulfillment_status`, `operations.order_pipeline`, `operations.cancelled_orders`, `operations.cancellation_rate`, `operations.cancellation_reasons`. `cancellation_rate` utiliza la cohorte de órdenes creadas en el periodo y su estado actual; `cancelled_orders`/`cancellation_reasons` usan `orders.cancelled_at` como periodo de actividad de cancelación. Las métricas de aging, tiempos de preparación/entrega/finalización y SLA quedaron diferidas. CERT-02 informa 24 tests/95 assertions de Operations y 150/756 en la suite consolidada de Intelligence; no confundir esto con la suite global R4, que reportó 123 fallos preexistentes.
- No borrar ni debilitar pruebas; comparar los nombres y orden de fallos antes/después.
- No declarar pruebas ejecutadas si el entorno no permite ejecutarlas.
- Un único commit dedicado a R4-05, en rama de trabajo apropiada, con diff y hash verificables.
- Terminar con reporte `docs/audit/AIVA-R4-05-UNAUTHENTICATED-MUTATION-AND-DEV-ENDPOINT-CONTAINMENT-REPORT.md` y estado `CERTIFIED`, `PARTIAL`, `BLOCKED` o `STOP`, según la evidencia.
- No iniciar fases posteriores automáticamente; esperar autorización explícita.

La fuente de verdad es el repositorio real. Los informes históricos de Arena indican qué se reportó, pero no prueban que esos commits estén en este checkout ni en GitHub.
