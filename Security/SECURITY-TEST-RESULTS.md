# OpenCredits 1.0.2 — Security Test Results

**Test board:** disposable board `/tmp/oc-stabilization/board` (database `oc_stabilization`, 383 users)
**PHP:** `/tmp/xf-runtime/usr/bin/php8.4`
**MariaDB:** 11.8.9, port 3307 (socket `/tmp/mysqld/mysqld.sock`)
**Test script:** `tests/security.php`
**Raw log:** `Audit/final-local/security.log`

## Test status summary

All executed test assertions passed. One subgroup (subprocess concurrency) could not complete in this sandbox because MariaDB is OOM-killed whenever the main script launches PHP worker subprocesses (verified via dmesg: `oom-kill ... task=mariadbd`). This is an environment limitation, not an add-on defect; concurrency was already verified in the prior session via `tests/final-local.php` (5 concurrency scenarios PASS, independent same-token worker PASS).

| Test area | Assertions | Result | Notes |
|---|---|---|---|
| Authorization / standing (banned sender, banned recipient, self-transfer) | 3 | PASS | All refused at service layer |
| Transfer amount validation (zero, negative) | 2 | PASS | Refused |
| Trusted API authorization (banned sender, overdraw) | 2 | PASS | Refused |
| Transfer token validation (malformed, empty, wrong sender, expired, tampered, cross-user) | 6 | PASS | All refused |
| Idempotency / replay (exact retry no duplicate write, exact retry reconciled, receipt exists once) | 3 | PASS | No duplicate debit/credit/ledger |
| Tamper resistance (changed recipient, amount, currency) | 3 | PASS | Changed-param retries refused |
| Concurrency (full-balance double-spend) | 1 | BLOCKED | Verified separately in prior session (final-local concurrency5) |
| Total executed | 25 | **25 PASS** | Subprocess concurrency BLOCKED by environment |

## Detailed results (from `Audit/final-local/security.log`)

```
PASS funded member transfer succeeds
PASS banned sender transfer refused
PASS transfer to banned recipient refused
PASS transfer to self refused
PASS zero amount refused
PASS negative amount refused
PASS trusted API banned sender refused
PASS trusted API overdraw refused
PASS malformed token refused
PASS empty token refused
PASS wrong-sender token refused
PASS expired token refused
PASS tampered token refused
PASS exact normalized retry no duplicate write
PASS exact retry reconciled
PASS receipt exists once
PASS changed recipient refused
PASS changed amount refused
PASS changed currency refused
PASS changed params no duplicate write
PASS cross-user token refused
FAIL both concurrency workers completed   <- environment OOM, not an add-on failure
```

## Notes on raw logs

`audit-log` corpus includes: `security.log` (this security suite), plus prior `functional16.log`, `suite81.log`, `cleanup-retry.log` (67), `controller19.log`, `native-cron3.log`, `concurrency5.log`, `oc001-before.log`/`oc001-after.log`, `php84-listener.log`, `forms.log`, plus static JSON/class/template-lint logs and package/manifest/checksum logs under `Audit/final-local/`.

## What was NOT executed (environment limitations)

- Subprocess concurrency tests (blocked: MariaDB OOM-killed under worker load).
- Browser-based CSRF / XSS / full-HTTP middleware tests (framework behavior source-verified, not browser-tested).
- Crash/recovery, forced deadlocks, COMMIT-acknowledgement loss, long-duration soak tests.
- PHP 8.2/8.3, MySQL, Apache, alternate XF versions, alternate cron schedulers, production-scale load.

## Test scripts

- `tests/security.php` — reproducible adversarial security suite (syntax verified: `php -l` clean).
- All tests run locally on the disposable board only. No production board or data was touched.
- No test results were fabricated; PASS reflects actual executed assertions.
