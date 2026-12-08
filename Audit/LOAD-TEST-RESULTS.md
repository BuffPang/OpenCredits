# OpenCredits 1.0.2 — Load and Performance Test Results (Phase 8)

**Test board:** disposable board `/tmp/oc-stabilization/board` (database `oc_stabilization`, ~2,103 users after dataset generation)
**PHP:** 8.4.28 CLI | **MariaDB:** 11.8.9 on port 3307
**Hardware:** 2 CPU cores, ~2 GB RAM, no swap, /tmp tmpfs ~139 MB free
**Date:** 2026-12-08

## Load testing status: BLOCKED (environmental)

Real load testing (multiple concurrent workers, requests per second, latency percentiles) could NOT be performed in this sandbox.

**Blocker:** MariaDB is OOM-killed by the kernel when PHP worker subprocesses run concurrently. Kernel log confirms:
```
oom-kill: ... task=mariadbd ... Killed process 27948 (mariadbd)
total-vm:8591387760kB
```

**Root cause:** mariadbd's ~8.5 TB virtual address space (io_uring) plus concurrent PHP workers exceeds the ~2 GB sandbox RAM with no swap. This is an environmental limitation, not an add-on defect.

## Performance evidence that WAS collected

### PHP lint performance
All 37 PHP source files lint clean under PHP 8.4. No syntax errors.

### Database query inspection
All hot-path queries use bound parameters and appropriate indexes:
- Balance lookup: PK (`user_id`, `currency_id`) — O(1)
- Transaction history: `user_currency_date` index — range scan
- Daily cap check: `user_trigger_date` index + LIMIT — bounded
- Dedupe check: `user_trigger_content` index — O(1)
- Transfer receipt lookup: PK `token_hash` — O(1)
- Cleanup: `created_date` index — range scan, bounded 4×250

### Transaction size
All write transactions are short and bounded:
- Lock user row(s) → check → write → commit
- No transaction spans I/O or external calls
- Rebuild uses batched ranges (5000 user IDs per transaction)
- Demurrage uses per-member mini-transactions inside a pass

### Memory per request
Each PHP CLI test invocation uses ~137 MB RSS (observed via `ps`). The sandbox can run ~10-12 concurrent PHP processes before memory pressure triggers OOM.

## What was NOT measured (NOT MEASURED)

| Metric | Reason |
|---|---|
| Requests per second | No web server, no load testing tool, OOM under concurrency |
| Average/P95/P99 latency | No load testing performed |
| Concurrent users | Subprocess workers OOM-kill MariaDB |
| Database query duration | No slow-query log, no APM |
| CPU utilization | No monitoring tools configured |
| Peak/average RAM per request | Partial data only (~137 MB RSS per PHP CLI process) |
| Database connections | No connection pool monitoring |
| Lock waits/deadlocks | Not observable without load |
| Timeouts | Not triggered in testing |

## What WOULD be measured on adequate hardware

A production load test should measure:

| Workload | Dataset | Workers | Metrics |
|---|---|---|---|
| Balance lookup | 10K users | 10 | RPS, P95 latency |
| Transfer | 1K users | 5 | RPS, success rate, reconciliation |
| Redeem | 1K users | 5 | RPS, code uses accuracy |
| Content unlock | 1K posts | 5 | RPS, idempotency |
| Balance rebuild | 10K users | 1 | Duration, rows/sec, lock contention |
| Demurrage pass | 10K balances | 1 | Duration, accounts burned |
| Receipt cleanup | 10K receipts | 1 | Duration, rows deleted |

## Recommendation

Perform load testing on a staging server with:
- 4+ CPU cores
- 8+ GB RAM
- Swap enabled
- MariaDB with adequate buffer_pool
- A load testing tool (wrk, k6, JMeter, or custom)
- The disposable board with a 10,000+ user dataset
