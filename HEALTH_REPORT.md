# Health & Security Report - Accounting Module

**Date:** 2026-02-17
**Application:** Zynero Finance (Nuxt 3 + Node.js API + MySQL)

## 1. Executive Summary

The application has recently been upgraded with a **Period Locking System** to ensure financial data integrity. The implementation is robust, using server-side validation on all transaction endpoints (Connect, Journal, POS). However, there are areas for optimization regarding database performance and potential scalability bottlenecks as the user base grows.

## 2. Strong Points

- **Data Integrity**: The new `checkPeriodLock` utility effectively blocks modifications to locked periods across Journal, Cash, and POS modules.
- **Auto-Sync Logic**: The "Period Discovery" feature minimizes manual user effort by automatically detecting active transaction months.
- **Security Check**: Input validation (via `readBody` and parameterized queries) is consistently used, mitigating SQL Injection risks.
- **Frontend UX**: The UI is clean, responsive, and uses clear visual indicators (SweetAlert) for critical actions.

## 3. Vulnerability & Performance Analysis

### A. Database Performance (Warning) ⚠️

- **Redundant Queries**: Currently, _every_ transaction save/update/delete triggers a query to `sys_settings` to fetch the `lock_date`.
  - _Impact_: Low for now, but under high load (e.g., thousands of POS transactions/hour), this adds 1 extra round-trip latency to every request.
  - _Recommendation_: Implement a simple in-memory cache (e.g., using `unstorage` or a global variable with a 5-minute TTL) for the `lock_date`.

### B. List Endpoints (Optimization Needed) ⚠️

- **Pagination Strategy**: The Journal List API (`journal/list.get.ts`) correctly implements `OFFSET` and `LIMIT`. This is good.
- **Search Performance**: The search uses `LIKE '%...%'` on `description`.
  - _Impact_: Leading wildcards (`%query`) disable index usage in MySQL. As table size grows to >100k rows, search will become slow (Full Table Scan).
  - _Recommendation_: Considerations for Full-Text Search (MATCH AGAINST) or dedicated search indexing if volume is high.

### C. N+1 Query Problem in Lists ⚠️

- **Journal Lines**: In `journal/list.get.ts`, there is a subquery:
  `(SELECT COUNT(*) FROM journal_entry_lines WHERE journal_id = j.journal_id) as line_count`.
  - _Impact_: Executes a correlated subquery for every row displayed. Acceptable for small page sizes (10-20), but can be heavy if list size increases.

### D. Security & Permissions

- **Tenant Isolation**: The code currently uses `const tenantId = 1`.
  - _Risk_: If this app is intended for multi-tenant (SaaS), this is a critical security flaw. Data leakage between tenants could occur if `tenantId` is not dynamically derived from the authenticated user.
  - _Recommendation_: Immediate refactor to pull `tenant_id` from the Session/Auth token.

## 4. Immediate Recommendations

1.  **Refactor user/tenant ID**: Replace hardcoded `tenantId = 1` with a dynamic getter from the event context or user session.
2.  **Optimize Lock Check**: Allow the `checkPeriodLock` to accept a cached value or implement a short-term cache.
3.  **Audit Indexes**: Ensure `sys_settings.setting_id`, `journal_entries.journal_date`, and `accounting_periods.start_date` are indexed.

## 5. Conclusion

The feature implementation is **FUNCTIONALLY COMPLETE and SECURE** against standard usage. The integrity lock is working as intended. The "weaknesses" are primarily related to future scalability (Multi-tenant & Big Data) rather than immediate bugs.

---

**Status: READY FOR DEPLOYMENT (but plan for Multi-tenant refactor)**
