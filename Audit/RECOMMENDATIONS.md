# OpenCredits 1.0.2 — Consolidated Recommendations (Phase 13)

**Date:** 2026-12-08
**Basis:** Complete source audit, 36 security assertions (all PASS), 18 financial integrity assertions (all PASS), 24 browser/HTTP tests (all PASS), prior session regression suite (all PASS)

## Priority key

- **P0 — Critical:** Security, financial integrity, data corruption, serious stability
- **P1 — High:** Reliability, significant performance, scalability, compatibility
- **P2 — Medium:** Maintainability, efficiency, architecture, operational quality
- **P3 — Low:** Documentation, cosmetic, minor refactoring

---

## P0 — Critical: None

No confirmed critical defects. Zero vulnerabilities found in the security audit. All financial integrity checks passed (999 user/currency pairs reconciled, balance == ledger == mirror).

---

## P1 — High

### R-01: Load testing on production-equivalent hardware

**ID:** R-01
**Priority:** P1
**Component:** All
**Current behavior:** Load testing not performed (sandbox RAM limits, MariaDB OOM under concurrency)
**Evidence:** LOAD-TEST-RESULTS.md — subprocess concurrency blocked by OOM; no RPS/latency metrics collected
**Confirmed problem:** No — untested, not defective
**Proposed solution:** Run load tests on a staging server with 4+ CPU, 8+ GB RAM, using the disposable board with 10,000+ user dataset. Measure RPS, P95/P99 latency for transfers, redemptions, content unlocks, balance lookups.
**Expected benefit:** Establish performance baseline and confirm no bottlenecks under realistic load
**Regression risk:** None (testing only)
**Implementation complexity:** Low
**Required tests:** Load-test suite against staging database
**Migration requirements:** None
**Compatibility:** None

### R-02: Browser-based transfer/redeem/unlock flows

**ID:** R-02
**Priority:** P1
**Component:** Pub/Controller/Credits
**Current behavior:** Post-login browser flows not tested (no test user credentials with known passwords)
**Evidence:** BROWSER-AND-HTTP-TEST-RESULTS.md — guest access and HTTP validation tested; authenticated flows not tested
**Confirmed problem:** No — untested, not defective
**Proposed solution:** Configure test users with known passwords in disposable board; use Playwright to test transfer, redeem, and content unlock flows end-to-end
**Expected benefit:** Confirm CSRF tokens, form validation, and error handling work in real browser sessions
**Regression risk:** None
**Implementation complexity:** Low
**Required tests:** Browser test script with authenticated sessions
**Migration requirements:** None
**Compatibility:** None

---

## P2 — Medium

### R-03: Use batched balance rebuild on large boards

**ID:** R-03
**Priority:** P2
**Component:** Service\Transact::rebuildAllBalances()
**Current behavior:** Single-pass rebuild locks all user rows in one transaction (no batch size). On 10,000+ user boards, this can contend with logins/posts.
**Evidence:** CODEBASE-ARCHITECTURE-AUDIT.md — rebuildAllBalances() locks `xf_user ORDER BY user_id FOR UPDATE`
**Confirmed problem:** Potential scalability concern, not a defect
**Proposed solution:** Document that admins should use batched rebuild (batchSize=5000) on large boards. No code change required — batch support already exists.
**Expected benefit:** Avoid lock contention during balance rebuilds on large communities
**Regression risk:** None (documentation only)
**Implementation complexity:** Low
**Required tests:** None (documentation)
**Migration requirements:** None
**Compatibility:** None

### R-04: Add explicit CSRF defense in depth

**ID:** R-04
**Priority:** P2
**Component:** Pub/Controller/Credits, Admin/Controller/*
**Current behavior:** CSRF protection relies entirely on XF core `preDispatch()` → `checkCsrfIfNeeded()`. OpenCredits controllers don't call `assertValidCsrfToken()` explicitly.
**Evidence:** SECURITY-FINDINGS.md I-01 — framework auto-enforces CSRF on all non-GET/HEAD
**Confirmed problem:** No — defense-in-depth observation only
**Proposed solution:** Optional: add explicit `$this->assertValidCsrfToken()` in actionTransferSave, actionRedeemSave, actionUnlock, and admin save actions. Redundant under XF 2.3 but protects against future framework changes.
**Expected benefit:** Defense in depth if XF CSRF behavior changes
**Regression risk:** Low (adds existing framework check)
**Implementation complexity:** Low
**Required tests:** CSRF token validation tests
**Migration requirements:** None
**Compatibility:** None

### R-05: Monitor demurrage pass duration on large boards

**ID:** R-05
**Priority:** P2
**Component:** Service\DemurrageRunner
**Current behavior:** Demurrage pass processes all positive balances in keyset batches of 500. On very large boards, a pass could take multiple cron ticks.
**Evidence:** CRON-AND-BACKGROUND-JOBS-REPORT.md — pass is resumable, time-bounded per tick
**Confirmed problem:** No — operational consideration
**Proposed solution:** Monitor pass completion time; if passes consistently exceed 1 hour, consider increasing batch size or scheduling adjustments
**Expected benefit:** Prevent long-running passes from blocking future runs
**Regression risk:** None
**Implementation complexity:** Low
**Required tests:** None (monitoring)
**Migration requirements:** None
**Compatibility:** None

---

## P3 — Low

### R-06: Update documentation to reflect 1.0.2 architecture

**ID:** R-06
**Priority:** P3
**Component:** Documentation
**Current behavior:** Documentation exists from prior releases but should be updated for 1.0.2
**Evidence:** Phase 16 documentation plan
**Confirmed problem:** No — documentation improvement
**Proposed solution:** Create/update README, CHANGELOG, INSTALLATION, UPGRADE, ADMINISTRATION, TECHNICAL-ARCHITECTURE, DATABASE-REFERENCE, CRON-REFERENCE, KNOWN-LIMITATIONS
**Expected benefit:** Easier adoption and operations
**Regression risk:** None
**Implementation complexity:** Low
**Required tests:** None
**Migration requirements:** None
**Compatibility:** None

### R-07: Consider transfer token binding to recipient/amount/currency

**ID:** R-07
**Priority:** P3
**Component:** Service\TransferRequest
**Current behavior:** Transfer token binds sender+expiry only. First use can be for any recipient/amount/currency (sender-driven by design). Changed-param retries refused via receipt matching.
**Evidence:** SECURITY-FINDINGS.md I-04
**Confirmed problem:** No — design observation
**Proposed solution:** Optional: bind token to recipient/amount/currency at issue time. Would complicate the legitimate "edit form then submit" flow.
**Expected benefit:** Marginal defense in depth
**Regression risk:** Medium (could break legitimate flows)
**Implementation complexity:** Medium
**Required tests:** Token validation tests
**Migration requirements:** None
**Compatibility:** None

---

## Recommendations NOT implemented (no code changes required)

| ID | Reason |
|---|---|
| R-01 | Testing only — no code change |
| R-02 | Testing only — no code change |
| R-03 | Documentation only — batch support already exists |
| R-04 | Optional defense in depth — redundant under XF 2.3 |
| R-05 | Monitoring only — no code change |
| R-06 | Documentation only |
| R-07 | Optional — would complicate legitimate flows; no confirmed defect |

**No source code changes are required.** All recommendations are testing, documentation, or operational in nature.
