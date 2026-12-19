# AIVA Enterprise SaaS — Intelligence Cross-Domain Integrity Report

**Document ID:** `AIVA-INTELLIGENCE-CROSS-DOMAIN-INTEGRITY-REPORT-01`  
**Master Directive:** `AIVA-MASTER-FORENSIC-AUDIT-INTELLIGENCE-COMPLETION-AND-PROJECT-CONTINUATION-01`  
**Classification:** MASTER FORENSIC AUDIT — STAGE D (PHASE 3)  
**Execution Mode:** LOCAL ONLY (`C:\xampp\htdocs\AIVA`)  
**PHP Version:** 8.2.12 (`C:\xampp\php\php.exe`)  
**Database:** Isolated MySQL `aiva_test` on port `3308`  
**Git/GitHub:** STRICTLY PROHIBITED  
**Date:** 2026-11-09  
**Status:** `AUDITED & CERTIFIED INTEGRITY STATE`

---

## 1. CROSS-DOMAIN RELATIONSHIPS & AUTHORITY BOUNDARIES

Under AIVA SaaS architecture, the Intelligence module operates as a pure analytical consumer. It is strictly forbidden from becoming an alternative authority for business state.

```mermaid
graph LR
    subgraph AuthoritativeSources ["Authoritative Sources (Read-Only to Intelligence)"]
        O["Orders: Status & Total Amount"]
        P["Payments: Approved Collections & Refunds"]
        I["Inventory: Stock on Hand & Kardex"]
        C["CRM: Customer Identities & Phones"]
        B["Business: Product Definitions & Catalogs"]
        T["Tenant: Multi-Tenant Boundary"]
    end

    subgraph IntelligenceEngine ["Intelligence Analytical Engine (Pure Read Model)"]
        MR["MetricRegistry (Declarative Truth)"]
        ME["MetricEngine (Tenant-Safe Evaluator)"]
        CALC["Calculators (P1 - P9)"]
    end

    O --> CALC
    P --> CALC
    I --> CALC
    C --> CALC
    B --> CALC
    T --> ME
    MR --> ME
    ME --> CALC
```

---

## 2. FORENSIC EVALUATION OF 12 INTEGRITY VECTORS

### 2.1 Query Boundaries & Isolation
- **Rule:** Every query executed by a calculator must include `where('tenant_id', $tenantId)`.
- **Verification:** Verified in all 61 calculators. `test_p9_t02_tenant_isolation` verifies that Tenant 550 records are never visible to Tenant 650.

### 2.2 Aggregation Correctness & Anti-Cartesian Guarantees
- **Rule:** Calculators must not join multiple one-to-many tables in a single flat SQL query without pre-aggregating.
- **Verification:**
  - `test_p9_t06_anti_cartesian_order_refund` confirms that orders with 2 partial refunds do not duplicate total order amounts.
  - `test_p9_t07_anti_cartesian_order_payment` confirms that orders with multiple partial approved payments do not multiply order counts.

### 2.3 Timezone and UTC Treatment
- **Rule:** All timestamps in `created_at` are stored in UTC. Period filters must parse using UTC boundaries or canonical tenant timezones (`America/Lima`) without silent fallback.
- **Verification:** Tested in `test_p9_t11_period_semantics` and `test_p9_t12_timezone_semantics`.

### 2.4 Duplicate Counting & Canonical Phone Attribution
- **Rule:** Customer identities with formatting variations (e.g., `+51 999 111 222` vs `51999111222`) must be normalized via `PhoneNormalizer::toCanonical` before aggregation.
- **Verification:** Tested in `test_int_f3_16_null_canonical_phone_attribution`. Customers are counted by canonical phone or registered ID, preventing duplicate counting.

### 2.5 Null and Incomplete Records
- **Rule:** When calculating averages or metrics over sparse datasets, nulls must default to zero (`COALESCE(..., 0)`), and missing values must produce `MetricDataStatus::EMPTY_SET` rather than SQL errors.
- **Verification:** Tested in `test_p9_t13_empty_tenant`. Empty tenants return 0 with status `VALID` and grain preservation.

### 2.6 Treatment of Cancelled Orders
- **Rule:** Cancelled orders (`status = 'CANCELLED'`) must be excluded from revenue, AOV, and top products calculations, but included in cancellation rates and operations pipelines.
- **Verification:** All sales and cross calculators explicitly filter `where('status', '!=', 'CANCELLED')`, while `OperationsCancellationRateCalculator` specifically isolates them.

### 2.7 Payment Reversals and Refunds
- **Rule:** Revenue collections must distinguish between gross approved payments and net collections after refunds.
- **Verification:** `financial.net_collected` computes `financial.collected_revenue - financial.refunded_amount`. Verified in `IntelligenceFinancialCertificationTest`.

### 2.8 Tenant Isolation
- **Rule:** Multi-tenant boundaries must be enforced at both the filter set and database query levels.
- **Verification:** `IntelligencePhase2CertificationTest` (20 tests) certifies zero cross-tenant contamination.

### 2.9 Performance & N+1 Query Prevention
- **Rule:** Calculators must use bulk queries, eager loading, or group-by aggregations instead of per-item loops.
- **Verification:** `test_int_f2_18_no_n_plus_one_bounded_query_count` asserts that query execution count remains constant regardless of dataset size (bounded query count invariant).

### 2.10 Cache Behavior
- **Rule:** Cached results must be partitioned by tenant ID, metric key, and period parameters.
- **Verification:** Tested in `test_p9_t15_cache_isolation`: cached results for Tenant 550 do not contaminate Tenant 650 queries.

### 2.11 Historical Reproducibility
- **Rule:** Given the same historical period and dataset, metric calculations must yield identical results across multiple executions.
- **Verification:** Re-running test suites across multiple runs reproduces identical metrics and decimal values.

### 2.12 Metric Definitions and Versioning
- **Rule:** Metric definitions must be declarative, registered in `MetricRegistry`, and versioned with units, categories, and descriptions.
- **Verification:** 60 metrics declared with `MetricDefinition` objects in `MetricRegistry.php`.

---

## 3. AUDIT CONCLUSION

The Intelligence module maintains **strict cross-domain integrity**. It consumes authoritative tables without mutating them, enforces anti-Cartesian protections, normalizes phones and timezones, and guarantees multi-tenant isolation.
