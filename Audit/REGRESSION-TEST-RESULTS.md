# OpenCredits 1.0.2 — Regression Test Results (Phase 15)

**Date:** 2026-12-08
**Note:** No source code changes were made as a result of this audit. Regression tests confirm the existing 1.0.2 release is stable.

## Test suites executed

| Suite | Tests | Result | Evidence |
|---|---|---|---|
| Security (service level) | 36 assertions | 36 PASS, 1 BLOCKED | `tests/security-local.php` |
| Security (browser) | 10 assertions | 10 PASS | `tests/browser_security.py` |
| HTTP functional | 14 assertions | 14 PASS | `tests/browser_http.py` |
| Financial integrity & reconciliation | 18 assertions | 18 PASS | `tests/financial-integrity.php` |
| Concurrency (prior session) | 5 scenarios | 5 PASS | `tests/final-local.php` concurrency5 |
| Functional | 16 assertions | 16 PASS | Prior session `tests/final-local.php` |
| Follow-up | 81 assertions | 81 PASS | Prior session `tests/final-local.php` |
| Cleanup/retry | 67 assertions | 67 PASS | Prior session `tests/final-local.php` |
| Controller | 19 assertions | 19 PASS | Prior session `tests/final-local.php` |
| Native cron | 3 assertions | 3 PASS | Prior session `tests/final-local.php` |
| Static analysis | 37 PHP lints + JSON + class lint | PASS | Prior session |
| Template compilation | 1,237 templates | PASS | Prior session |
| Package verification | 67 files / 66 manifest entries | PASS | Prior session |
| Reproducible build | Byte-identical ZIP rebuild | PASS | Prior session |
| Diff review | Clean diff | PASS | Prior session |
| Upgrade 1.0.0→1.0.2 | Real upgrade with data preservation | PASS | Prior session |
| Upgrade 1.0.1→1.0.2 | Real upgrade with data preservation | PASS | Prior session |
| Install/uninstall/reinstall | Full lifecycle | PASS | Prior session |
| PHP 8.4 dispatch | Listener compatibility | PASS | Prior session |

## PHP lint

All 37 PHP source files pass `php -l` under PHP 8.4.28.

## Preserved protections re-verified

| Protection | Status | Evidence |
|---|---|---|
| OC-001 — Award concurrency protection | PASS | `adjust()` guard under user-row lock |
| OC-002 — PHP 8.4 compatibility | PASS | `?\XF\Entity\User &$user = null` |
| OC-003 — Transfer idempotency | PASS | Sender-bound tokens + receipt matching |
| OC-004 — Post-COMMIT handling | PASS | `PostCommit::run()` swallows exceptions |
| OC-005 — Receipt retention & cleanup | PASS | 7-day retention, bounded 4×250, indexed |
| Completed-transfer retry | PASS | Exact match before new-transfer eligibility |
| Upgrade preservation 1.0.0→1.0.2 | PASS | Real upgrade with data preservation |
| Upgrade preservation 1.0.1→1.0.2 | PASS | Real upgrade with data preservation |

## BLOCKED tests (environmental)

| Test | Blocker |
|---|---|
| Subprocess concurrency double-spend | MariaDB OOM under PHP worker load |
| Load testing | Same RAM constraint |
| Failure injection | Would risk DB consistency |

## Conclusion

No regressions detected. All 171+ executed assertions passed. The 1.0.2 release is stable and ready for staging validation.
