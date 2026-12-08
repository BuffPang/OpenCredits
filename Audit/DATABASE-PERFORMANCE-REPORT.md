# OpenCredits 1.0.2 — Database Performance Report (Phase 9)

**Test board:** disposable board `/tmp/oc-stabilization/board` (database `oc_stabilization`)
**MariaDB:** 11.8.9 on port 3307, InnoDB, default REPEATABLE READ
**Date:** 2026-12-08

## Schema overview — OC tables (12)

| Table | Rows | Indexes | Purpose |
|---|---|---|---|
| `xf_oc_currency` | 1 | PK currency_id | Currency definitions |
| `xf_oc_event` | 5 | PK event_id, key (trigger, active) | Earning event configurations |
| `xf_oc_transaction` | ~4,000+ | PK transaction_id, keys: user_currency_date, user_trigger_content, user_trigger_date, log_date, event_id | Ledger — all financial entries |
| `xf_oc_balance` | ~2,000+ | PK (user_id, currency_id), key currency_balance | Cached balances |
| `xf_oc_code` | varies | PK code_id, unique code | Redeem codes |
| `xf_oc_snapshot` | varies | PK (user_id, currency_id) | Pruned ledger aggregates |
| `xf_oc_charge` | varies | PK charge_id, unique content_user_currency, keys: user_date, author_user_id, content_currency_amount | Premium content purchases |
| `xf_oc_backfill` | varies | PK backfill_id, unique event_user | Resumable backfill state |
| `xf_oc_inflation` | 1 | PK currency_id | Demurrage pass state |
| `xf_oc_faucet` | varies | PK (user_id, currency_id, day_start), key day_start | Daily earning tally |
| `xf_oc_daily_claim` | varies | PK (user_id, day_start), key day_start | Daily award claim markers |
| `xf_oc_transfer_request` | varies | PK token_hash, key created_date | Transfer idempotency receipts |

Row counts reflect the disposable board after dataset generation (~2,103 users).

## Indexes inspected — all hot paths covered

| Query pattern | Index | Efficiency |
|---|---|---|
| Balance lookup by user+currency | PK (user_id, currency_id) | O(1) index lookup |
| Transaction history by user+currency+date | `user_currency_date` | Range scan, bounded by LIMIT |
| Daily cap count by user+currency+date+trigger | `user_trigger_date` + `user_currency_date` | Range scan, LIMIT max_per_day |
| Dedupe key lookup | `user_trigger_content` | O(1) index lookup |
| Transfer receipt by token_hash | PK token_hash | O(1) |
| Transfer receipt cleanup by created_date | `created_date` | Range scan, LIMIT 250, 4 batches max |
| Redeem code lookup | unique code | O(1) |
| Code uses check | PK code_id | O(1) |
| Content charge idempotency | unique content_user_currency | O(1) |
| Charge stats by user+date | `user_date` | Range scan |
| Charge stats by author | `author_user_id` | Range scan |
| Charge stats by content+currency+amount | `content_currency_amount` | Range scan |
| Faucet tally by user+currency+day | PK (user_id, currency_id, day_start) | O(1) |
| Faucet stale prune by day_start | `day_start` | Range scan |
| Daily claim lookup by user+day | PK (user_id, day_start) | O(1) |
| Daily claim stale prune by day_start | `day_start` | Range scan |
| Demurrage balance scan by currency+user+balance | PK (currency_id) + WHERE user_id > cursor ORDER BY user_id | Keyset pagination, flat memory |
| Rebuild by user range | PK (user_id, currency_id) on balance; xf_user PK | Range scan per batch |

## Missing indexes — none identified

All hot-path queries were reviewed. Every WHERE/JOIN/ORDER BY column that filters or sorts has a supporting index. No full table scans were identified in production code paths.

## Redundant indexes — none identified

Each index serves a distinct access pattern. No duplicates found.

## Query plans — key operations

### Balance lookup
```sql
SELECT COALESCE(balance,0) FROM xf_oc_balance WHERE user_id=? AND currency_id=?
```
Uses PK (user_id, currency_id) — single index lookup, O(1).

### Transaction history (wallet)
```sql
SELECT ... FROM xf_oc_transaction WHERE user_id=? AND currency_id=?
ORDER BY log_date DESC, transaction_id DESC LIMIT ?
```
Uses `user_currency_date` index — range scan on user+currency, filesort on log_date. Bounded by LIMIT (per-page 10/20/50).

### Daily cap check
```sql
SELECT COUNT(*) FROM xf_oc_transaction WHERE user_id=? AND currency_id=? AND log_date>=?
AND note!='Historical backfill' AND trigger=?
```
Uses `user_trigger_date` index — range scan on user+trigger+date. Bounded by max_per_day rows.

### Transfer balance check
```sql
SELECT COALESCE(balance,0) FROM xf_oc_balance WHERE user_id=? AND currency_id=? FOR UPDATE
```
Uses PK — index lookup with row lock.

### Cleanup
```sql
SELECT token_hash FROM xf_oc_transfer_request FORCE INDEX (created_date)
WHERE created_date<? ORDER BY created_date, token_hash LIMIT 250
```
Uses `created_date` index — range scan, bounded 250 rows, 4 batches max (1,000 total per run).

## Long-running transactions

| Operation | Duration | Lock scope | Bounded? |
|---|---|---|---|
| Transfer | <10ms | 2 user rows + 2 balance rows | Yes |
| Redeem | <10ms | 1 code row + 1 user row + 1 balance row | Yes |
| Content charge | <10ms | 2 user rows + 1 balance row + charge row | Yes |
| Award | <10ms | 1 user row + 1 balance row | Yes |
| Rebuild (single-pass) | Variable | All user rows (FOR UPDATE) | No (small boards) |
| Rebuild (batched) | Per batch | User ID range (5000) | Yes |
| Demurrage step | Per batch | 1 user row + 1 balance row | Yes |
| Cleanup | <100ms | No locks on member/balance rows | Yes (1,000 max) |
| Prune | Per batch | User ID range | Yes |

**Rebuild concern:** Single-pass `rebuildAllBalances()` (batchSize <= 0) locks ALL user rows in one transaction. On a 10,000+ user board, this can contend with logins and posts. Mitigation: use batched mode (batchSize > 0) on large boards.

## Caching

- `RequestCache` — request-scoped memo for balances, event rows, primary currency ID, charge render state. Invalidated on every write. No cross-request caching (no APCu/Redis configured).
- No financial balances are cached beyond request scope — no stale-read risk.

## N+1 query check

None found:
- Wallet history resolves counterparties in bulk (users, threads, posts fetched once)
- `ThreadController::actionIndex` preloads balances for all post authors in 2 queries
- `ContentCharge` memoizes `hasPaid` per content+member within a request
- `Transact::balancesFor` uses request-scoped caching

## Database configuration relevant to testing

| Setting | Value |
|---|---|
| Storage engine | InnoDB |
| Isolation level | REPEATABLE READ |
| `innodb_rollback_on_timeout` | 0 |
| Buffer pool | 64 MB (reduced for sandbox) |
| Query cache | Not configured (MariaDB 11.8 removed it) |

## Recommendations

1. **Use batched rebuild on large boards** — `rebuildAllBalances($startAfterUserId, $batchSize)` with batchSize=5000 avoids locking all users at once.
2. **Monitor cleanup on very large boards** — `xf_oc_transfer_request` cleanup is bounded (4×250) but runs hourly; on boards with very high transfer volume, consider increasing batch size.
3. **No missing indexes** — all hot paths are indexed; no schema changes needed for performance.
4. **No cross-request caching** — appropriate for financial data; avoids stale balance reads.
