# OpenCredits 1.0.2 — Technical Debt Register (Phase 13)

**Date:** 2026-12-08
**Basis:** Complete source code audit of all 67 runtime files

## Debt items

| ID | Item | Location | Type | Severity | Description |
|---|---|---|---|---|---|
| TD-01 | Rebuild locks all user rows (single-pass) | `Service/Transact::rebuildAllBalances()` | Scalability | P2 | Single-pass mode (batchSize <= 0) locks every `xf_user` row in one transaction. On 10,000+ user boards, this can contend with logins and posts. Batched mode (batchSize > 0) already exists and should be used on large boards. |
| TD-02 | Demurrage prunes stale rows every tick | `Service/DemurrageRunner::step()` | Maintenance | P3 | `DELETE FROM xf_oc_faucet WHERE day_start < ?` and `DELETE FROM xf_oc_daily_claim WHERE day_start < ?` run on every cron tick (4x/hour). Bounded by `day_start` index but recurring cost on large boards. |
| TD-03 | CSRF relies on framework only | `Pub/Controller/Credits`, `Admin/Controller/*` | Defense in depth | P3 | OpenCredits controllers don't call `assertValidCsrfToken()` explicitly. XF core enforces CSRF on all non-GET/HEAD requests. Adding explicit calls would be optional defense in depth. |
| TD-04 | Transfer token not bound to recipient/amount | `Service/TransferRequest::issue()` | Design | P3 | Token binds sender+expiry only. First use can be for any recipient/amount/currency. Changed-param retries refused via receipt matching. CSRF prevents third-party forgery. |
| TD-05 | No cross-request cache | `Service/RequestCache` | Performance | P3 | Request-scoped cache only. No APCu/Redis/Memcached configured. Appropriate for financial data (avoids stale reads) but means every request re-reads balances from DB. |
| TD-06 | Admin tools not browser-tested | `Admin/Controller/*` | Testing gap | P2 | Authenticated browser flows for admin tools (adjust, rebuild, backfill, prune, demurrage) not tested due to lack of test user credentials. Service-level tests passed. |
| TD-07 | Load testing not performed | All | Testing gap | P1 | Sandbox RAM limits prevent concurrent worker testing. No RPS/latency metrics collected. Required before production deployment. |

## Items resolved in 1.0.2 (historical)

| ID | Item | Resolution | Release |
|---|---|---|---|
| OC-001 | Duplicate daily award under concurrency | `adjust()` guard rechecks cap+dedupe under user-row lock | 1.0.2 |
| OC-002 | PHP 8.4 implicitly nullable parameter | `?\XF\Entity\User &$user = null` in `Listener::visitorSetup()` | 1.0.2 |
| OC-003 | Transfer idempotency | Sender-bound signed tokens + receipt matching | 1.0.1 |
| OC-005 | Post-commit side-effect exceptions | `PostCommit::run()` swallows listener exceptions | 1.0.1 |

## Items NOT debt (by design)

| Item | Why not debt |
|---|---|
| No cross-request balance caching | Intentional — prevents stale financial reads |
| Transfer token not bound to recipient/amount | Intentional — sender-driven flow; changed-param retries refused |
| No explicit CSRF in controllers | Redundant with XF core enforcement |
| Daily login via listener not cron | Intentional — awards on first request of the day |
| No custom backup/restore | Relies on standard database tools |

## Summary

7 technical debt items identified, none are defects. TD-01 and TD-07 are the most significant (scalability and testing coverage). All can be addressed through documentation, monitoring, or testing — no code changes required.
