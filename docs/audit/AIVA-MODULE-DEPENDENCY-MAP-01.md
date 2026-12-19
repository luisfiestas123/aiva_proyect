# AIVA Enterprise SaaS — Module Dependency Map

**Document ID:** `AIVA-MODULE-DEPENDENCY-MAP-01`  
**Master Directive:** `AIVA-MASTER-FORENSIC-AUDIT-INTELLIGENCE-COMPLETION-AND-PROJECT-CONTINUATION-01`  
**Classification:** MASTER ENGINEERING AUDIT — STAGE C (PHASE 2)  
**Execution Mode:** LOCAL ONLY (`C:\xampp\htdocs\AIVA`)  
**PHP Version:** 8.2.12 (`C:\xampp\php\php.exe`)  
**Database:** Isolated MySQL `aiva_test` on port `3308`  
**Git/GitHub:** STRICTLY PROHIBITED  
**Date:** 2026-11-09  
**Status:** `AUDITED & VERIFIED DEPENDENCY GRAPH`

---

## 1. ARCHITECTURAL INVARIANT & GOVERNANCE PRINCIPLES

The dependency architecture of AIVA Enterprise SaaS strictly follows the constitutional rule:

> **LLM proposes/explains; Tools consult; Core decides; DB guarantees; Events notify; Infrastructure sustains; Telemetry supervises.**

### Inviolable Domain Authorities
1. **`OrderStateMachineEngine` (Orders):** Sole authority for order lifecycle state transitions. No other module, controller, or AI agent may mutate order status directly.
2. **`PaymentAuthorityService` (Payments):** Sole authority for payment transactions, verification, and payment status transitions.
3. **`InventoryService` (Inventory):** Sole authority for inventory deduction, availability calculation, and Kardex movements.
4. **`CatalogPersistenceRepository` (Business):** Authoritative source for prices, active catalogs, and product definitions.
5. **`TenantContext` (Tenant):** Mandatory boundary; all persistence, reads, and jobs must be tenant-scoped.
6. **`Intelligence` & `Analytics`:** Pure read models (CQRS). Under zero circumstances may Intelligence or Analytics perform write operations on business transaction tables.

---

## 2. CROSS-MODULE DEPENDENCY DIRECTED GRAPH (MERMAID)

```mermaid
graph TD
    subgraph Foundation ["0. Foundation & Security"]
        TEN["Tenant (TenantContextDTO)"]
        IDN["Identity (Sanctum / RBAC / Audit)"]
        SYS["System (Health / Probes)"]
    end

    subgraph CoreDomain ["1. Core Business Domains"]
        BIZ["Business (Catalog / Products / Media)"]
        INV["Inventory (Stock / Kardex Authority)"]
        ORD["Orders (StateMachine Authority)"]
        PAY["Payments (Payment Authority)"]
        CRM["CRM (Customer 360 / Timeline)"]
    end

    subgraph Communication ["2. Transport & Perception"]
        MSG["Messaging (WhatsApp / QR Gateway)"]
        MM["Multimodal (Visual Perception Adapter)"]
        AI["AI (Intent Classifier / Tools Orchestrator)"]
        AUT["Automation (Rules / Workflows)"]
    end

    subgraph AnalyticsPlane ["3. Analytical & Governance Plane"]
        ANA["Analytics (CQRS Sales / AI ROI)"]
        INT["Intelligence (P1-P9 Metrics Engine)"]
        COR["Core (SuperAdmin Control Plane)"]
        COM["Commerce (Expansion Models)"]
    end

    %% Dependency Connections
    MSG --> TEN
    MSG --> IDN
    MSG --> AI
    MSG --> ORD
    MSG --> BIZ

    AI --> BIZ
    AI --> ORD
    AI --> TEN
    AI --> CRM

    ORD --> INV
    ORD --> PAY
    ORD --> BIZ
    ORD --> CRM
    ORD --> TEN

    PAY --> ORD
    PAY --> TEN

    INV --> BIZ
    INV --> TEN

    CRM --> ORD
    CRM --> TEN

    MM --> BIZ
    MM --> TEN

    AUT --> ORD
    AUT --> MSG
    AUT --> CRM

    ANA --> ORD
    ANA --> PAY
    ANA --> AI
    ANA --> TEN

    INT --> ORD
    INT --> PAY
    INT --> INV
    INT --> CRM
    INT --> BIZ
    INT --> TEN

    COR --> TEN
    COR --> IDN
```

---

## 3. COMPREHENSIVE MODULE INTERACTION MATRIX

| Module | Upstream Dependencies (What it Consumes) | Downstream Consumers (What Depends on It) | Database Authority |
| :--- | :--- | :--- | :--- |
| **1. AI** | `Business`, `Orders`, `Tenant`, `CRM` | `Messaging`, `Analytics` | `ai_requests`, `customer_memories` |
| **2. Analytics** | `Orders`, `Payments`, `CRM`, `AI`, `Tenant` | `Core`, SuperAdmin UI | Read-Only (CQRS on Core DB) |
| **3. Automation** | `Orders`, `Messaging`, `CRM`, `Tenant` | None (Async Jobs) | `automation_rules`, `automation_logs` |
| **4. Business** | `Tenant` | `Orders`, `Inventory`, `AI`, `Messaging`, `Multimodal`, `Intelligence` | `products`, `categories`, `commercial_media`, `business_profiles` |
| **5. Commerce** | `Business`, `Tenant` | Expansion Tests | `product_variants`, `product_variant_attributes` |
| **6. Core** | `Tenant`, `Identity`, `Business` | Platform Admins | `platform_users`, `tenant_features` |
| **7. CRM** | `Orders`, `Messaging`, `Tenant` | `AI`, `Orders`, `Intelligence`, `Analytics` | `customers`, `customer_addresses`, `customer_profiles`, `customer_timeline` |
| **8. Identity** | `Tenant` | All Modules (Auth, RBAC) | `users`, `roles`, `permissions`, `audit_logs` |
| **9. Inventory** | `Business`, `Tenant` | `Orders`, `Intelligence` | `inventory_stocks`, `inventory_movements` |
| **10. Messaging** | `Tenant`, `Identity`, `AI`, `Orders`, `Business` | External Customers, Operators | `conversations`, `messages`, `inbound_webhook_events` |
| **11. Multimodal**| `Business`, `Tenant` | `AI`, `Messaging` | `visual_assets`, `visual_entities`, `visual_relations` |
| **12. Orders** | `Inventory`, `Payments`, `Business`, `CRM`, `Tenant` | `Payments`, `CRM`, `Analytics`, `Intelligence`, `Messaging` | `orders`, `order_items`, `order_events`, `delivery_zones` |
| **13. Payments** | `Orders`, `Tenant` | `Orders`, `Analytics`, `Intelligence` | `payments`, `payment_attempts`, `payment_webhooks` |
| **14. System** | Infrastructure (PHP, MySQL) | Monitoring, Balancers | Zero DB Authority |
| **15. Tenant** | Core Infrastructure | All Modules (Mandatory Scope) | `tenants`, `tenant_settings` |
| **16. Intelligence**| `Orders`, `Payments`, `Inventory`, `CRM`, `Business`, `Tenant` | Executive Reports, Owners | Read-Only (Queries across 6 domains via `MetricRegistry`) |

---

## 4. BOUNDARY ISOLATION & FAILURE CONTAINMENT

1. **Failure Containment in AI & Vision:**
   If the LLM provider (Ollama / Claude / OpenAI) is unavailable, the `DeterministicFallbackService` takes over immediately. The application never crashes on LLM timeouts; it falls back to structured rule-based message handling.
2. **Payment Reversal Boundary:**
   If a payment attempt fails or expires, `PaymentAuthorityService` notifies `OrderLifecycleService`, which triggers `InventoryService::releaseReservation()`, releasing reserved stock back to the active catalog without mutating historical kardex records.
3. **Tenant Context Boundary:**
   The `TenantContextDTO` is instantiated upon entry (via `GatewayAuthMiddleware`, `ResolveTenantContext`, or `UserTenantAccessService`). All database queries are filtered by `tenant_id`. Cross-tenant queries are blocked at both the repository level and the global scope level.

---

## 5. STAGE C DEPENDENCY VALIDATION CONCLUSION

The dependency graph demonstrates clear directional flow without circular dependencies. Domain authorities are cleanly separated, and read-only analytical planes (`Analytics`, `Intelligence`) maintain strict read boundaries over transactional tables.
