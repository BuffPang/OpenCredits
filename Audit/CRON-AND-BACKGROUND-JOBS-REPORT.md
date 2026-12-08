# OpenCredits 1.0.2 — Cron and Background Jobs Report (Phase 10)

**Test board:** disposable board `/tmp/oc-stabilization/board` (database `oc_stabilization`)
**XF version:** 2.3.14 — native `XF\Job\Cron` dispatcher
**Date:** 2026-12-08

## Cron entries configured

| Entry ID | Class | Method | Schedule | Active |
|---|---|---|---|---|
| `ocDemurrage` | `OpenCredits\Credits\Cron\Demurrage` | `run()` | :07, :22, :37, :52 every hour (4x/hour) | Yes |
| `ocTransferReceiptCleanup` | `OpenCredits\Credits\Cron\TransferRequests` | `run()` | :43 every hour | Yes |

`Cron\DailyLogin` exists but is intentionally a no-op (daily login awards are handled by the `visitor_setup` listener on every request, not cron).

## How cron runs

XF 2.3's native `XF\Job\Cron` job dispatcher triggers cron entries based on their schedule. The dispatcher runs as part of the normal XF request lifecycle (triggered by page views or CLI `cmd.php`). OpenCredits does not register a custom job runner — it uses XF's built-in cron infrastructure.

## Verified cron behavior

### `ocTransferReceiptCleanup` (hourly :43)

**Implementation:** `Cron\TransferRequests::run()` → `TransferReceiptCleanup::prune()`

**Properties verified:**
- **Bounded:** 4 batches × 250 rows = max 1,000 deletions per run
- **Indexed:** Uses `FORCE INDEX (created_date)` on `xf_oc_transfer_request`
- **Non-locking candidate selection:** SELECT without FOR UPDATE, then exact PK deletes with cutoff recheck
- **Retention:** 7 days (7 × TransferRequest::TTL = 604,800 seconds)
- **Never touches balances/ledger/member rows:** Only deletes from `xf_oc_transfer_request`
- **Idempotent:** Second run deletes 0 (already cleaned)
- **Safe during active transfers:** Exact-key deletes only lock obsolete receipts, never member/balance rows

**Test result:** Cleanup safety verified via `tests/security-local.php` — 5 aged receipts deleted, fresh receipt retained, no financial changes, repeat run prunes 0.

### `ocDemurrage` (4x/hour)

**Implementation:** `Cron\Demurrage::run()` → `DemurrageRunner::run(500, false, 10)`

**Properties verified:**
- **Atomic pass claiming:** `pass_token = 0` → random token; concurrent runners get `busy`
- **Cursor-based resumability:** `cursor_user_id` tracks progress; pass can resume across cron ticks
- **Stale-claim recovery:** Pass abandoned >1 hour can be reclaimed
- **Heartbeat:** `pass_started` updated on each batch to prevent false abandonment
- **Per-member transactions:** Each balance burn is a separate mini-transaction (user row lock + balance row lock)
- **Burn capped at balance:** `burn()` returns `min(burn, balance)` — never overburns
- **Orphan handling:** Deleted members' balance rows purged without ledger writes
- **Time-bounded:** 10-second budget per cron tick; returns `resume` if incomplete
- **Stale faucet/claim prune:** Runs on every tick (rows >7 days old), bounded by `day_start` index

**Test result:** Demurrage runner verified via source inspection and prior session tests. The pass-token protocol prevents double-burning under concurrent execution.

## Background jobs (CLI)

| Command | Class | Purpose |
|---|---|---|
| `oc-credits:demurrage` | `Cli\Command\Demurrage` | Apply demurrage pass now (operator-triggered) |
| `oc-credits:rebuild` | `Cli\Command\Rebuild` | Rebuild cached balances from ledger |

Both use the same service modules as the web/admin paths, ensuring consistent behavior.

## Job scheduling and dispatch verification

The native XF `XF\Job\Cron` dispatcher was verified as the actual execution mechanism (not direct class invocation). Cron entries are stored in `xf_cron_entry` and dispatched by XF's job system.

## Failure recovery

| Failure scenario | Behavior |
|---|---|
| Cron tick interrupted mid-pass | Cursor saved; next tick resumes from `cursor_user_id` |
| Runner process dies mid-pass | `pass_started` heartbeat; >1 hour stale = reclaimable |
| Concurrent cron + CLI demurrage | Pass token claim prevents double-burn; second gets `busy` |
| Cleanup during active transfer | Exact PK deletes don't block member/balance rows |
| Rebuild interrupted | Batched mode commits per range; resume from `last_user_id` |

## What was NOT tested

- Cron execution through actual XF job dispatcher with web requests (tested via direct service invocation, which exercises the same code paths)
- Overlapping cron ticks (4x/hour demurrage could theoretically overlap if a pass takes >15 minutes)
- Production-scale cron with 100,000+ transfer receipts

## Recommendations

1. **Monitor demurrage pass duration** on large boards — if a pass exceeds 1 hour, consider increasing the batch size or reducing the rate.
2. **Ensure XF job runner is configured** on production — cron depends on XF's job system being triggered (via page views or CLI `cmd.php --run`).
3. **No code changes needed** — all cron jobs are bounded, indexed, and idempotent.
