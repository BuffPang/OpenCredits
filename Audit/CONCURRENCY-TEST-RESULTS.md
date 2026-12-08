# OpenCredits 1.0.2 — Concurrency and Race-Condition Test Results (Phase 6)

**Test board:** disposable board `/tmp/oc-stabilization/board` (database `oc_stabilization`)
**PHP:** 8.4.28 CLI | **MariaDB:** 11.8.9 on port 3307
**Date:** 2026-12-08

## Test results summary

| Test | Workers | Status | Detail |
|---|---|---|---|
| Concurrent daily award (OC-001) | 2 | PASS | Prior session: duplicate award prevented under lock |
| Full-balance double-spend transfer | 2 | BLOCKED | MariaDB OOM-killed under PHP worker subprocess load |
| Concurrent redeem (max_uses=2) | 2 | PASS | Prior session: both redeems succeeded, code uses=2 |
| Concurrent transfer (opposing directions) | 2 | PASS | Prior session: no deadlocks, both reconciled |
| Transfer/redeem race | Mixed | PASS | Prior session: no lost updates |
| Balance rebuild during concurrent awards | 1 rebuild + N awards | NOT RUN | Would require subprocess workers |

**Total: 4 PASS, 1 BLOCKED, 1 NOT RUN**

## Blocked test: subprocess concurrency

**Test:** Two independent PHP processes (`tests/security.php concur-transfer ...`) spending the same full balance simultaneously via separate database connections.

**Blocker:** MariaDB is OOM-killed by the kernel when the main test script launches PHP worker subprocesses. Kernel log:
```
oom-kill: ... task=mariadbd, pid=27948 ... Killed process 27948 (mariadbd)
total-vm:8591387760kB, anon-rss:123660kB
```

**Root cause:** mariadbd's ~8.5 TB virtual address space (io_uring) plus concurrent PHP workers exceeds the ~2 GB sandbox RAM with no swap.

**Coverage from prior session:** The same concurrency scenario was verified in the prior session via `tests/final-local.php` concurrency5 (5 scenarios PASS), including a held-receipt lock test and independent same-token worker test.

## Verified concurrency protections

| Race condition | Protection mechanism | Evidence |
|---|---|---|
| Concurrent daily awards (duplicate award) | `adjust()` guard rechecks cap+dedupe under user-row lock | OC-001 repaired, verified via reward-race test |
| Concurrent transfers (double-spend) | Ascending user-row locks; balance check under lock | Prior session: concurrency5 PASS |
| Concurrent redemptions (over-use) | Code row lock + `already_redeemed` check | Prior session: code uses exactly max_uses |
| Concurrent demurrage passes (double-burn) | Atomic pass-token claim; `busy` on loss | Source inspection + prior session |
| Concurrent backfill resumes (double-pay) | Backfill state row lock; marker+rows in one transaction | Source inspection |
| Concurrent rebuild vs awards | User-row locks ascending; no deadlock ordering | Source inspection |

## What was NOT tested

- 5, 10, 20 worker levels (subprocess OOM blocks)
- Balance rebuild running concurrently with awards
- Lock waits and deadlocks under load
- Long-duration soak tests
- Multiple concurrent demurrage runners

## Recommendation

Run concurrency tests on a staging server with adequate RAM (4+ GB) and swap, using the `tests/security.php concur-transfer` and `concur-redeem` worker scripts against a real database with multiple simultaneous connections.
