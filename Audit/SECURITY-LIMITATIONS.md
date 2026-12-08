# OpenCredits 1.0.2 — Security Limitations & Testing Gaps

**Date:** 2026-12-07
**Add-on:** OpenCredits — Credits 1.0.2
**Platform verified:** XenForo 2.3.14, PHP 8.4.28, MariaDB 11.8.9 (disposable test board only)

This document records what the security audit did NOT cover and why. Nothing here is a confirmed vulnerability; these are scope boundaries and environmental constraints that a reader must weigh before drawing conclusions.

## 1. Environment limitations (not add-on defects)

### 1.1 Subprocess concurrency could not be completed in this audit

The dedicated `tests/security.php` concurrency phase launches PHP worker subprocesses (`tests/security.php concur-transfer ...`) against the disposable MariaDB on port 3307. Each run triggers an OOM kill of `mariadbd` (kernel log: `oom-kill ... task=mariadbd`), because mariadbd's ~8.5 TB virtual address space (io_uring) plus concurrent PHP workers exceeds the sandbox memory limit (~2 GB). After the kill, the script's DB connection fails and the concurrency subgroup reports FAIL as an environment artifact, not an add-on result.

**What was verified instead:** Concurrency was already executed in the prior session via `tests/final-local.php` — 5 concurrency scenarios PASS, held-receipt lock test PASS, independent same-token worker PASS — against the same disposable board. This audit re-verified idempotency/replay, authorization, standing, token validation, tamper resistance, and ledger reconciliation (25 assertions, all PASS).

### 1.2 Browser-based tests not performed

No browser automation, Playwright, Selenium, or real HTTP middleware stack was used. CSRF enforcement was verified by reading installed XenForo core source (`XF/Mvc/Controller::preDispatch` → `checkCsrfIfNeeded()` → `assertValidCsrfToken()` on all non-GET/HEAD requests), not by submitting cross-origin requests from a browser. XSS protection was verified by template inspection (escaped `{$...}`, `<xf:username>`, never-echoed redeem codes), not by rendering pages and injecting payloads.

### 1.3 Database/test-board limitations

The disposable board (`oc_stabilization`, 383 users) was used for all DB-backed tests. Table inspection via XF's Db adapter was not possible for some `SHOW`/`information_schema`-style queries (the adapter rejects parameterized DDL-like queries), so OC table status was inferred from successful bootstraps and query results rather than direct schema introspection.

### 1.4 OOM pressure is a sandbox characteristic

MariaDB restarts cleanly when launched alone; it is OOM-killed only when concurrent PHP worker processes share the ~2 GB sandbox. This does not reflect production behavior.

## 2. Platform / version scope limitations

| Not tested | Reason |
|---|---|
| PHP 8.2, 8.3 | Only PHP 8.4 available locally (`/tmp/xf-runtime/usr/bin/php8.4`) |
| MySQL (non-MariaDB) | Only MariaDB 11.8.9 available locally |
| Apache / nginx / other web servers | CLI-only XF test harness; no web server configured |
| XenForo versions other than 2.3.14 | Only one XF installation available |
| Alternate cron schedulers | Native `XF\Job\Cron` dispatcher only |
| Production-scale load / 10,000+ users | Disposable board has 383 users; no soak test |

## 3. Design observations (informational, not defects)

| ID | Observation | Mitigation status |
|---|---|---|
| I-01 | CSRF relies entirely on XenForo framework auto-enforcement (OpenCredits does not call `assertValidCsrfToken()` explicitly). | None required under XF 2.3; optional defense-in-depth for future versions. |
| I-02 | `rebuildAllBalances()` locks every `xf_user` row in one transaction; may contend on large boards during admin-initiated rebuilds. | Admin-only (`ocCredits`); use range-based rebuilds on large boards. |
| I-03 | Demurrage prune of stale faucet/claim rows runs on every tick. | Bounded by `day_start` index; minor recurring cost. |
| I-04 | Transfer token binds sender+expiry only; recipient/amount/currency not bound at issue time. | First use is sender-authorized; replays with changed params refused via receipt matching; CSRF prevents third-party forgery. |

## 4. Security mission rules honored

- Worked locally only; no GitHub, no external repositories, no remote pushes.
- No production board or data modified; all tests on disposable board `/tmp/oc-stabilization/board`.
- No XenForo core edits; no rebranding; add-on identity/namespace/directory structure preserved.
- No features removed to make tests pass; no unnecessary dependencies introduced.
- No source DB structures/balances/history silently changed.
- No test results fabricated; nothing reported as passing unless executed; no penetration/concurrency/database testing claimed unless genuinely done.
- No real credentials/secrets/private keys exposed.
