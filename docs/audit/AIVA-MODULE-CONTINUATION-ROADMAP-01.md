# AIVA Enterprise SaaS — Module Continuation & Master Capability Roadmap

**ID:** `AIVA-MODULE-CONTINUATION-ROADMAP-01`  
**Directiva:** `AIVA-SECURITY-RESIDUAL-CLOSURE-AND-PROJECT-CONTINUATION-01`  
**Ambiente:** `C:\xampp\htdocs\AIVA` (LOCAL ONLY, MySQL Port 3308 `aiva_test`, PHP 8.2)  
**Fecha:** 2026-11-09  
**Estado:** `AUTHORIZED / CONSOLIDATED CONTINUATION BLUEPRINT`  
**Git/GitHub:** `PROHIBIDO`

---

## 1. OBJETIVO DEL DOCUMENTO

Una vez alcanzado el cierre y certificación del 100% de los controles residuales de seguridad (F-01 a F-06, AUD-DOC-01 y Architectural Freeze), este documento establece la **Matriz Maestra de Continuidad del Desarrollo de AIVA Enterprise SaaS**, estructurada a lo largo de los 16 dominios arquitectónicos del sistema.

---

## 2. MATRIZ INTEGRAL DE MÓDULOS Y CAPACIDADES

| # | Dominio / Módulo | Componentes Runtime | Estado Actual | Funcionalidades Existentes | Funcionalidades Pendientes / En Desarrollo | Integraciones Inter-Módulo Requeridas |
| :---: | :--- | :--- | :---: | :--- | :--- | :--- |
| **1** | **AI** | 1 Controller, 19 Services, 2 Models | **90%** | Clasificación de intenciones, extracción contextual, fallback determinístico, generador de prompts del sistema. | Handover orquestado inteligente a agentes humanos; tool calling autónomo para links de pago. | `Messaging`, `Business`, `Orders`, `Identity` |
| **2** | **Analytics** | 1 Controller, 18 Services | **92%** | Analítica de ventas, funnel de conversión, ROI de IA, CQRS Read Model projection, cierre diario criptográfico. | WebSockets push para dashboards en vivo; exportador programado a PDF/Email de balances diarios. | `Orders`, `Payments`, `CRM`, `Intelligence` |
| **3** | **Automation** | 1 Controller, 3 Models | **45%** | Modelos de Workflow, Triggers y Acciones; rutas de configuración. | Motor de ejecución asíncrono de acciones encoladas; diseñador visual de flujos condicionales. | `Orders`, `Messaging`, `CRM` |
| **4** | **Business** | 7 Controllers, 24 Services, 26 Models | **95%** | Catálogo de productos, categorías, horarios, ingesta de Excel, linaje C11 de CommercialMedia, perfil de negocio. | Soporte multisede/sucursal por tenant; cálculo dinámico de impuestos por régimen tributario. | `Tenant`, `Multimodal`, `Inventory` |
| **5** | **Commerce** | 1 Controller, 2 Models | **75%** | Orquestador de piloto comercial E2E en 7 pasos (`CommercePilotController`), validación de canales comerciales. | Portal web de autoservicio para clientes finales; secuencias de recuperación de carritos abandonados. | `Orders`, `Payments`, `Messaging`, `Business` |
| **6** | **Core** | 8 Controllers, 9 Services | **95%** | Plano de control SuperAdmin, asistente de onboarding, normalizador telefónico E.164, TenantContextDTO inmutable. | Feature flags dinámicos por plan de suscripción (Basic, Pro, Enterprise); backup automatizado multi-nodo. | Núcleo transversal a todos los módulos |
| **7** | **CRM** | 3 Controllers, 2 Services, 7 Models | **90%** | Vista 360 del cliente, scoring RFM determinístico, cálculo de LTV, libreta de direcciones, etiquetado dinámico. | Exportación masiva de segmentos a CSV; programa de puntos y fidelización; campañas de difusión por WhatsApp. | `Orders`, `Messaging`, `Tenant` |
| **8** | **Identity** | 3 Controllers, 2 Services, 5 Models | **92%** | Autenticación Sanctum, matriz RBAC (5 enums), transferencia de propiedad, guardias de producción en seeders. | Autenticación en dos pasos (2FA/TOTP) para SuperAdmin y Owners; inicio de sesión único (SSO/OAuth2). | `Core`, `Tenant` |
| **9** | **Inventory** | 1 Controller, 1 Service, 2 Models | **88%** | Kardex auditable con tipos `IN`, `OUT`, `RESERVATION`, cálculo de stock disponible, deducción transaccional. | Alertas automáticas de stock mínimo por WhatsApp; trazabilidad por lotes y vencimientos para perecibles. | `Business`, `Orders`, `Tenant` |
| **10** | **Messaging** | 3 Controllers, 19 Services, 6 Models | **94%** | Webhook Meta (verificación + HMAC), binding estricto por sesión/teléfono, GatewayAuthMiddleware, handover. | Administrador de múltiples instancias QR simultáneas; generador de componentes interactivos (List/Buttons). | `Tenant`, `AI`, `Orders` |
| **11** | **Multimodal** | 1 Controller, 4 Services, 6 Models | **85%** | Percepción visual, ingesta semántica, reconciliación con catálogo, memoria visual persistente, 12 Gates benchmark. | Pipeline de transcripción de audios de voz (Whisper); eliminación y optimización automática de fondo de imágenes. | `Business`, `Messaging` |
| **12** | **Orders** | 2 Controllers, 13 Services, 4 Models | **95%** | Motor de pedidos 4D (Ciclo, Despacho, Pago, Atención), cálculo de opciones, agrupación por zonas de reparto. | Integración con mapas en vivo (tracking de repartidor); pantalla de cocina (KDS) en tiempo real. | `Inventory`, `Payments`, `CRM`, `Messaging` |
| **13** | **Payments** | 1 Controller, 1 Service, 4 Models | **85%** | Intentos de pago, expiración por TTL, verificación de comprobantes Yape/BCP, webhook extensible. | SDK de producción para pasarelas (Culqi / Niubiz / MercadoPago); autorización de reembolsos automáticos. | `Orders`, `Tenant` |
| **14** | **System** | 1 Controller | **90%** | Endpoints de salud operativa (`/health/live`, `/health/ready`, `/api/v1/health`), liveness y readiness probes. | Exportador de métricas en formato Prometheus; recolector de logs JSON estructurados. | Transversal |
| **15** | **Tenant** | 1 Controller, 1 Service, 2 Models | **95%** | Aislamiento estricto multi-inquilino, configuración dinámica `tenant_settings`, UserTenantAccessService. | Facturación recurrente automatizada del SaaS; herramienta de exportación/purga conforme a protección de datos. | `Identity`, `Core` |
| **16** | **Intelligence P1–P9** | 1 Controller, 6 Queries, MetricRegistry | **100% (P1–P9)** | P1 (Core Metrics), P2 (Ventas/Finanzas), P3 (Pedidos 4D), P4 (CRM), P5 (Productos), P6 (Inventario), P7 (Márgenes/Cierre), P8 (Operaciones/SLA), P9 (Auditoría cruzada). | P10 (Predicción ML de demanda a 30 días); P11 (Asesor de negocios autónomo con recomendaciones diarias). | `Orders`, `Payments`, `Inventory`, `CRM`, `Business` |

---

## 3. DEPENDENCIAS Y CONTRATOS PREVIOS A NUEVAS FASES DE INTELLIGENCE

> [!IMPORTANT]
> **Regla de Continuidad Constitucional:**  
> Queda terminantemente prohibido iniciar las Fases P10 (Machine Learning Forecasting) y P11 (Autonomous Business Advisor) sin verificar previamente que:
> 1. Las tablas transaccionales de origen (`orders`, `order_items`, `inventory_movements`, `customers`) mantengan índices temporales optimizados para series de tiempo.
> 2. Se utilice el `MetricRegistry` oficial como única fuente de verdad ontológica, evitando cálculos ad-hoc en controladores o queries independientes.
> 3. Las consultas analíticas respeten el principio de **cero escrituras y zero lock** en la base de datos operativa, canalizando lecturas pesadas a través del modelo de proyección CQRS.

---

## 4. ORDEN PRIORITARIO DE DESARROLLO INMEDIATO

Para maximizar el valor comercial del SaaS en las siguientes iteraciones, el plan de ejecución se estructura en las siguientes prioridades:

### Sprint 1: Automatización y Workflows Operativos (Módulo Automation)
- Implementar el despachador de eventos `WorkflowExecutionEngine` en segundo plano.
- Conectar triggers del ciclo de pedidos (`OrderPlaced`, `OrderDelivered`) con acciones automáticas de WhatsApp (notificación de entrega, solicitud de calificación, envío de cupón).

### Sprint 2: Terminal de Pagos y Pasarelas Oficiales (Módulo Payments)
- Incorporar drivers formales para Niubiz y MercadoPago con firma HMAC de webhook.
- Integrar la reconciliación automática de pagos confirmados directamente hacia `OrderLifecycleService::markAsPaid()`.

### Sprint 3: Multisede y Operaciones de Despacho (Módulos Business & Orders)
- Habilitar soporte para múltiples sucursales con inventarios independientes por almacén.
- Desplegar la vista de pantalla de cocina y despacho (KDS) con actualización en tiempo real.

### Sprint 4: Intelligence Avanzada P10–P11
- Implementar P10: Modelo de proyección de demanda para reabastecimiento preventivo de stock.
- Implementar P11: Generador automatizado de briefings ejecutivos semanales enviado vía WhatsApp al Owner del tenant.
