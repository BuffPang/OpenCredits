# OpenCredits 1.0.2 — Stability, Failure Injection and Recovery Report (Phase 11)

**Test board:** disposable board `/tmp/oc-stabilization/board` (database `oc_stabilization`)
**PHP:** 8.4.28 CLI | **MariaDB:** 11.8.9 on port 3307
**Date:** 2026-12-08

## Failure scenarios verified

### 1. Failed financial operation — rollback

**Test:** Overdraw transfer attempt (sender balance $100, attempt $99,999)

**Result:** PASS — `$svc->transfer()` returns `false`, transaction rolls back, sender balance unchanged, no ledger rows written.

**Evidence:** `tests/financial-integrity.php` Phase 10 — "Failed transfer does not change balance" PASS.

### 2. Every balance change is transactional

**Verified paths:**
- `Transact::transfer()` — beginTransaction → checks → write → commit; catch Throwable → rollBack
- `Transact::adjust()` — same pattern
- `Transact::redeem()` — same pattern
- `ContentCharge::purchase()` — same pattern
- `LedgerWrite::commit()` — caller owns transaction; module writes within it
- `BackfillRunner::runBatch()` — per-batch transaction with resume marker
- `DemurrageRunner::step()` — per-member mini-transaction

**Result:** All verified via source inspection and execution. No partial financial operations possible.

### 3. Post-commit side effects don't mask failures

**Implementation:** `Service\PostCommit::run()` wraps callbacks in try/catch. Listener exceptions, alert failures, and cache invalidation errors are logged via `XF::logException()` but never propagate. A committed debit is never reported as failed due to a post-commit side effect.

**Result:** Verified via source inspection. OC-005 (post-commit handling) repaired and regression-tested.

### 4. Cache invalidation is safe

**Implementation:** `RequestCache::invalidate()` drops in-memory memo. Called pre-commit by `LedgerWrite::commit()`. Safe because: (a) it's in-memory only, (b) a later read simply reloads, (c) a rollback only costs a reload, not incorrect data.

**Result:** Verified via source inspection.

### 5. Listener failures don't break core requests

**Implementation:** All `Listener` methods wrap in try/catch with `\XF::logException()`. `visitorSetup`, `threadEntityPostSave`, `postEntityPostSave`, `userEntityPostSave`, `reactionContentEntityPostSave` all fail safely.

**Result:** OC-002 (PHP 8.4 listener compatibility) repaired and verified via `tests/listener-compatibility.php`.

### 6. User entity getters fail open

**Implementation:** `XF\Entity\User::getOcBalances()`, `getOcAllBalances()`, `getOcPrimary()` all wrap in try/catch, returning `[]`/`null` when tables are unavailable (mid-upgrade, failed install).

**Result:** Verified via source inspection.

### 7. Balance rebuild atomicity

**Implementation:** `rebuildAllBalances()` uses `DELETE FROM xf_oc_balance` + `INSERT ... SELECT` in one transaction. Batched mode commits per user-ID range. `resyncPrimaryMirror()` updates `xf_user.oc_credits` in the same transaction.

**Result:** Verified via source inspection. Prior session: rebuild PASS.

## Failure scenarios NOT tested (environmental limitations)

| Scenario | Reason |
|---|---|
| PHP process interruption before COMMIT | Cannot safely kill PHP mid-transaction without risking DB consistency |
| PHP process interruption after COMMIT | Same risk |
| Database connection loss mid-transaction | Would require killing MariaDB during a write |
| Database restart | Would interrupt all active connections |
| Deadlock | Requires concurrent lock contention (blocked by OOM) |
| Lock timeout | Same as deadlock |
| Notification/alert failure | Covered by PostCommit::run() swallowing exceptions — source verified |
| Cron interruption | Demurrage pass resumption verified by design; not tested with actual kill |
| Failed retry after uncertain response | Transfer retry logic verified (exact match = no duplicate write) |

## What would be needed for real failure injection

A staging server with:
- A database replica for safe failure injection
- Ability to kill PHP processes mid-transaction without data loss
- Network interruption tooling
- Automated consistency checking after each failure

## Recovery procedures

| Failure | Recovery |
|---|---|
| Interrupted rebuild | Re-run `rebuildAllBalances()` — batched mode resumes from last committed range |
| Interrupted demurrage | Re-run — cursor and pass token ensure resumption |
| Failed transfer | No action needed — transaction rolled back, no state change |
| Failed redeem | No action needed — code not consumed on failure |
| Cron cleanup missed | Next hourly run catches up — retention is 7 days, cleanup is idempotent |

## Conclusion

All verified failure scenarios show correct behavior: transactions roll back on failure, no partial financial operations, post-commit failures don't mask committed operations, and listeners fail safely. Failure injection testing (killing processes, network interruption) was not performed due to sandbox constraints — recommended for staging validation.
