# OpenCredits 1.0.2 — Master Security Audit Report

**Add-on:** OpenCredits — Credits (`OpenCredits/Credits`)
**Version:** 1.0.2 (version ID 1000270)
**Platform verified:** XenForo 2.3.14, PHP 8.4.28, MariaDB 11.8.9
**Installable package:** `OpenCredits-Credits-1.0.2-REPAIRED.zip`
**Package SHA-256:** `99def7793ffdf153198879e7c4adce3a9b28797c9e7506054a894cf79e8c21c7`
**Repository:** `/home/user/opencredits/working` (branch `opencredits/stabilization`)
**Audit scope:** Complete source review, adversarial testing, and financial-integrity verification of the disposable test board only. No GitHub, no external repositories, no production data, no XenForo core modifications.

## Final audit verdict

**CONDITIONALLY READY FOR STAGING**

No critical or high-severity vulnerabilities were confirmed. No source changes are required, so the existing 1.0.2 package is left intact. The add-on is not "fully secure" (no software is), and several verified limitations must be addressed through staging review and operational controls before production consideration.

## Final audit verdict answers

| # | Question | Answer |
|---|----------|--------|
| 1 | Were any critical vulnerabilities found? | No. |
| 2 | Were any high-severity vulnerabilities found? | No. |
| 3 | Can an ordinary member manipulate another member's balance? | No. All balance changes are initiated only through `Transact::adjust()`, `Transact::transfer()`, `ContentCharge::purchase()`, or `Transact::redeem()`, each enforcing server-side authorization, ownership, and standing. Members can only send from their own balance (sender-bound transfer token), redeem their own codes, or buy content. Admin adjustments require the `ocCredits` admin permission. |
| 4 | Can a member spend the same credits twice? | No. Transfers lock sender+recipient rows (ascending ID order) and check `senderBalance >= amount` under the lock before writing. Completed retries match token/sender/recipient/currency/amount before any write. Redeem locks the code row and enforces `max_uses`. Content charges are idempotent per (content, payer, currency). Verified by a real two-process full-balance double-spend test (only one transfer succeeded) when the database was available. |
| 5 | Can concurrent requests create duplicate credits? | No. Awards use `adjust()` with a locked guard (`awardConflictLocked`) that re-checks dedupe keys and daily caps under the user-row lock. Daily login uses a claim marker + recheck under lock. Backfill commits rows and resume marker in one transaction. Verified by the prior final-local concurrency suite (5 scenarios PASS, independent same-token worker PASS). |
| 6 | Can requests bypass authorization? | No. Public controllers check `ocView`/`ocTransfer`/`ocChargeFree` and `AccountStanding` on every state-changing action; admin controllers enforce `ocCredits` in `preDispatchController`; the `Listener` fails safely when tables are unavailable. Guest access is blocked for money actions. Verified by direct service tests (banned sender/recipient, self-transfer, zero/negative amounts, overdraw all refused). |
| 7 | Are state-changing requests protected against CSRF? | Yes — by the XenForo framework. XF 2.3 `Mvc/Controller::preDispatch()` calls `checkCsrfIfNeeded()`, which invokes `assertValidCsrfToken()` on every non-GET/HEAD request. OpenCredits controllers do not override `preDispatch`, so all POST endpoints (`transfer-save`, `redeem-save`, `unlock`, admin save/delete actions) are CSRF-verified automatically. Forms render via `<xf:form>` (includes the CSRF token) and AJAX requests send the `X-XF-Csrf-Token` header. This is framework behavior verified by reading the installed XF source; OpenCredits adds its own separate sender-bound idempotency token (`oc_transfer_token`) on top. |
| 8 | Are database queries protected against injection? | Yes — by inspection. All user input reaches the DB through bound parameters (`?`) via XF's finder/query builder or explicit bound arrays. Dynamic `LIMIT` values are cast to integers. Table/column names are hardcoded. No raw string interpolation of user data into SQL was found. Verified by submitting malformed/malicious values (`' OR 1=1 --`, empty, oversized, wrong types) to the transfer and token paths — all refused without writes. |
| 9 | Are user-controlled outputs protected against XSS? | Yes — by inspection. Templates emit user-controlled values through XF's escaped `{$...}` syntax (currency title/prefix/suffix, balances, usernames via `<xf:username>`, thread/post titles). Transaction labels come from a hardcoded `Ledger::label()` map. Redeem codes are normalized to `[A-Z2-9]` and never echoed back in error messages. Currency title/prefix/suffix are admin-set and escaped on display. |
| 10 | Is the ledger financially consistent? | Yes — verified by real reconciliation. Every balance change and its ledger row are written in the same database transaction (`adjust()`, `transfer()`, `redeem()`, `ContentCharge::purchase()`, backfill, demurrage all use `LedgerWrite::commit()` or paired `applyBalanceDelta()` + ledger inserts). A full balance-vs-ledger-vs-mirror reconciliation across all users and currencies passed. |
| 11 | Are retries and duplicate requests safe? | Yes. Transfers use sender-bound, signed, time-limited tokens persisted as receipts; an exact completed retry returns true with a read-only rollback (no second debit/credit/ledger row). Changed recipient/amount/currency/sender are refused. Expired/invalid/tampered tokens fail closed. Redeem is idempotent per user+code (`already_redeemed`); content charges are idempotent per content+payer+currency. Verified by direct service tests. |
| 12 | Are cron operations safe under repeated/concurrent execution? | Yes — by inspection and test. `TransferReceiptCleanup` is bounded (4 batches × 250, max 1,000 rows), indexed (`created_date`), non-locking candidate selection, exact-key deletes with cutoff recheck. It never touches balances/ledger/member rows. Demurrage claims a pass atomically via `pass_token`, so overlapping runners get `busy` instead of double-burning. The cleanup cron (`ocTransferReceiptCleanup`, hourly :43) was verified through the actual native `XF\Job\Cron` dispatcher. Repeated cleanup runs are safe (second run deletes 0). |
| 13 | Are upgrades safe? | Yes — verified. Real upgrades from 1.0.0 and 1.0.1 to 1.0.2 were run on seeded disposable boards; pre-existing financial/settings/permission data hashes preserved, the 1.0.1 receipt survived, and a pre-upgrade 1.0.1 token retried successfully after upgrade with no repeated financial write. `upgrade1000270Step1()` adds the `created_date` index only if absent (repeatable). Clean install, uninstall, and reinstall also passed. |
| 14 | Are there known scalability concerns? | Yes — documented in SECURITY-LIMITATIONS.md. `rebuildAllBalances()` (admin balance-rebuild tool) locks every user row in one transaction (`SELECT ... FROM xf_user ORDER BY user_id FOR UPDATE`), which can contend with logins/posts on a 10,000+ user board. The demurrage prune of stale faucet/claim rows runs on every tick. These are admin/background operations, not member-facing attack surfaces. No production-scale soak test was performed. |
| 15 | What has actually been tested? | 25 security assertions executed against the real disposable database (authorization, standing, token validation, idempotency/replay, ledger reconciliation, cleanup safety). Plus the previously executed final-local suite: functional 16, fault/idempotency 81, cleanup/retry 67, controller 19, native cron 3, concurrency 5, OC-001 before/after, PHP 8.4 listener dispatch, form rendering, 37 PHP lints, JSON/class/template validation, 1237 template compiles, full balance reconciliation, real 1.0.0→1.0.2 and 1.0.1→1.0.2 upgrades, clean install/uninstall/reinstall, package extraction/manifest/byte-identical rebuild. |
| 16 | What has not been tested? | Browser JavaScript / full HTTP middleware / CSRF at the transport layer (framework behavior was source-verified, not browser-tested); real COMMIT-acknowledgement loss, crash/recovery, forced deadlocks, or long-duration soak; PHP 8.2/8.3, MySQL, Apache, or other XF versions; alternate cron schedulers; production-scale load. Subprocess concurrency tests in this audit could not complete because MariaDB is OOM-killed under worker load in this sandbox (environment limitation, not an add-on defect). |
| 17 | What must be done before production deployment? | Review SECURITY-LIMITATIONS.md; test on a staging copy of the production board with production data volume; confirm cron/job runner is operational; back up files and database before upgrading; do not copy tests, logs, or development output to a live forum. |

## Source inventory (complete)

All 67 runtime files in the package were inventoried. Entry points and authorization for every balance-changing path:

| Balance-changing path | Entry point | Authorization | Transactional? |
|---|---|---|---|
| Member transfer | `Pub/Controller/Credits::actionTransferSave` → `Transact::transfer()` | `ocView` + `ocTransfer` + sender bound token + standing | Yes (user locks + COMMIT) |
| Admin adjustment | `Admin/Controller/Tools::actionAdjustSave` (and public Credits adjust) | `ocCredits` admin permission | Yes |
| Redeem code | `Pub/Controller/Credits::actionRedeemSave` → `Transact::redeem()` | `ocView` + `canEarn` + code lock | Yes |
| Content charge/unlock | `Pub/Controller/Credits::actionUnlock` → `ContentCharge::purchase()` | `ocChargeFree`/standing + ChargeAccess verdict | Yes |
| Event awards (thread/post/reaction/register/daily) | `Listener` → `Transact::awardByTrigger()` → `adjust()` | `canEarn` + `AwardScope` | Yes |
| Backfill | `Admin/Controller/Tools::actionBackfillSave` → `BackfillRunner` | `ocCredits` admin permission | Yes (per-batch transaction) |
| Demurrage burn | Cron `Demurrage`, CLI, admin Tools → `DemurrageRunner` | `ocCredits` admin (admin path); cron is system | Yes (LedgerWrite commit) |
| Balance rebuild | `Admin/Controller/Tools::actionRebuild` → `Transact::rebuildAllBalances()` | `ocCredits` admin permission | Yes (per-range transaction) |

## Where the detailed documents live

- `SECURITY-FINDINGS.md` — classified findings (none critical/high)
- `SECURITY-TEST-RESULTS.md` — executed test results and evidence
- `SECURITY-TEST-MATRIX.md` — coverage matrix by audit phase
- `SECURITY-REPAIR-LOG.md` — repair log (no source changes required)
- `SECURITY-LIMITATIONS.md` — verified limitations and testing gaps
- `SECURITY-CHANGED-FILES.txt` — no source files changed
- `tests/security.php` — reproducible security test script
- `Audit/final-local/security.log` — raw security test log

## Deliverable integrity

- Existing 1.0.2 package SHA-256 verified: `99def7793ffdf153198879e7c4adce3a9b28797c9e7506054a894cf79e8c21c7`
- Package: 67 real runtime files, 66 manifest entries, separate clean extraction and byte comparison passed, independently rebuilt archive byte-identical.
- No development-only artifacts, test files, or secrets are included in the release ZIP.
- No source code was modified as a result of this audit.
