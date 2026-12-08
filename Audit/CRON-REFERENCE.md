# OpenCredits — Cron Reference

**Version:** 1.0.2

## Scheduled tasks

### ocDemurrage

| Property | Value |
|---|---|
| Class | `OpenCredits\Credits\Cron\Demurrage` |
| Method | `run()` |
| Schedule | :07, :22, :37, :52 every hour (4x/hour) |
| Active | Yes |

**Purpose:** Apply inflation-control demurrage (balance decay) to the primary currency.

**Behavior:**
- Claims a pass atomically using a pass token; concurrent runners get `busy`
- Burns each positive balance at the configured rate, capped at the balance
- Processes in keyset batches of 500 for flat memory usage
- Pass can span multiple cron ticks (resumable via cursor)
- Stale passes (>1 hour without heartbeat) can be reclaimed
- Also prunes stale faucet and daily_claim rows (>7 days old) on every tick

**Configuration:** AdminCP → Options → OpenCredits → `ocInflationEnabled`, `ocInflationDemurrageRate`, `ocInflationDemurrageDays`

### ocTransferReceiptCleanup

| Property | Value |
|---|---|
| Class | `OpenCredits\Credits\Cron\TransferRequests` |
| Method | `run()` |
| Schedule | :43 every hour |
| Active | Yes |

**Purpose:** Delete expired transfer request receipts.

**Behavior:**
- Deletes receipts older than 7 days (7 × TransferRequest::TTL)
- Uses `FORCE INDEX (created_date)` for indexed range scan
- Bounded to 4 batches × 250 rows = max 1,000 deletions per run
- Exact primary-key deletes with cutoff recheck (no stale deletes)
- Never touches balances, ledger, or member rows
- Idempotent — second run deletes 0

**Configuration:** No options; retention is fixed at 7 days.

### ocDailyLogin

| Property | Value |
|---|---|
| Class | `OpenCredits\Credits\Cron\DailyLogin` |
| Method | `run()` |
| Schedule | Configured but intentionally no-op |
| Active | Yes |

**Purpose:** Kept as a silent no-op. Daily login awards are handled by the `visitor_setup` listener on every request, not cron.

## Cron dispatcher

OpenCredits uses XenForo's native `XF\Job\Cron` job dispatcher. Cron entries are triggered by XF's job system (via page views or `php cmd.php --run`).

## Manual execution

Demurrage can be run manually via CLI:
```
php cmd.php oc-credits:demurrage
```
Or with preview:
```
php cmd.php oc-credits:demurrage --preview
```

## Safety properties

| Property | ocDemurrage | ocTransferReceiptCleanup |
|---|---|---|
| Bounded | Yes (batch 500, time-budgeted) | Yes (4×250 max) |
| Indexed | Yes (keyset pagination) | Yes (created_date) |
| Non-locking candidate selection | N/A (row-level locks) | Yes (no FOR UPDATE on select) |
| Idempotent | Yes (pass token) | Yes (second run deletes 0) |
| Resumable | Yes (cursor + token) | N/A (each run independent) |
| Never touches balances/ledger | No (burns balances) | Yes (only receipts) |
