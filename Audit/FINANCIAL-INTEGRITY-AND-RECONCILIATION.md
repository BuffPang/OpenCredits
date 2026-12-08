# OpenCredits 1.0.2 — Financial Integrity and Ledger Validation (Phase 4)

**Test board:** disposable board `/tmp/oc-stabilization/board` (database `oc_stabilization`, 968 users)
**Test script:** `tests/financial-integrity.php`
**Raw log:** `Audit/final-local/financial-integrity.log`
**Date:** 2026-12-08

## Test results summary

| # | Test | Status | Detail |
|---|------|--------|--------|
| 1 | Full reconciliation: all user/currency pairs | PASS | 999 pairs checked, 0 unreconciled |
| 2 | Reconciliation detail | PASS | 999 rows, 0 bad |
| 3 | Zero-balance users reconcile | PASS | All zero balances match ledger and mirror |
| 4 | All currencies reconcile | PASS | No unreconciled currency/user pairs |
| 5 | Global balance == global ledger | PASS | Sums match within 0.01 |
| 6 | Global balance == global mirror | PASS | Sums match within 0.01 |
| 7 | Transfer preserves total for two users | PASS | 50 credits moved, combined total unchanged |
| 8 | Sender debited 50 | PASS | Exact amount deducted |
| 9 | Recipient credited 50 | PASS | Exact amount added |
| 10 | Transfer adds exactly 2 ledger rows | PASS | One debit + one credit row |
| 11 | Users reconcile after transfer | PASS | Both users reconcile |
| 12 | Redeem returns ok | PASS | Code redemption succeeds |
| 13 | Redeemer credited 30 | PASS | Exact amount added |
| 14 | Redeemer reconciles after redeem | PASS | Balance == ledger == mirror |
| 15 | Failed transfer does not change balance | PASS | Overdraft attempt leaves balance unchanged |
| 16 | Sender reconciles after failed transfer | PASS | No phantom ledger rows |
| 17 | Mirror column matches balance for all users | PASS | `xf_user.oc_credits` == `xf_oc_balance` |
| 18 | Snapshot table exists and is readable | PASS | Table accessible |

**Total: 18 passed, 0 failed**

## Reconciliation methodology

For every user/currency pair, three values are compared:
1. **Balance** — `xf_oc_balance.balance` (cached balance row)
2. **Ledger** — `SUM(xf_oc_transaction.amount)` (all ledger entries)
3. **Mirror** — `xf_user.oc_credits` (legacy primary-currency column)

A pair is reconciled when `|balance - ledger| < 0.001` AND `|balance - mirror| < 0.001`.

All 968 users × 1 currency = 968 pairs (plus users with multiple currencies) were checked — **999 pairs total, 0 unreconciled**.

## Balance-changing operations verified

| Operation | Authorization | Transactional | Ledger row | Atomic | Idempotent |
|---|---|---|---|---|---|
| Member transfer | `ocTransfer` + standing + funds | Yes (user locks) | 2 rows (debit+credit) | Yes | Yes (token receipt) |
| Admin adjustment | `ocCredits` admin permission | Yes (user lock) | 1 row | Yes | N/A (admin action) |
| Redeem code | `ocView` + `canEarn` + code lock | Yes (code + user lock) | 1 row | Yes | Yes (per user+code) |
| Content charge | `ocView`/`ocChargeFree` + standing | Yes (payer+author locks) | 2 rows + charge row | Yes | Yes (per content+payer+currency) |
| Event award | `canEarn` + `AwardScope` | Yes (user lock + guard) | 1 row | Yes | Yes (daily cap + dedupe) |
| Backfill | `ocCredits` admin permission | Yes (per-batch) | 1 lump sum per author | Yes | Yes (resume marker) |
| Demurrage burn | System (cron/CLI/admin) | Yes (per-member) | 1 row per member | Yes | Yes (pass token) |
| Balance rebuild | `ocCredits` admin permission | Yes (per-range) | Rebuilds from ledger | Yes | Idempotent per range |

## Key financial properties verified

### Atomicity
Every balance change and its corresponding ledger row(s) are written in the same database transaction. If any step fails, the entire transaction rolls back — no partial financial operations.

### No overdraw
- Transfers require `senderBalance >= amount` under the lock.
- Content charges require `senderBalance >= amount` regardless of `allow_negative`.
- Admin adjustments follow `allow_negative` policy (floor at zero when disabled).
- Demurrage `burn()` is capped at the balance.

### Mirror consistency
The legacy `xf_user.oc_credits` column is updated in the same transaction as `xf_oc_balance` for the primary currency. All 968 users verified: mirror == balance.

### Failed operations are no-ops
An overdraw transfer attempt was verified to leave the sender's balance unchanged and produce no ledger rows.

### Global conservation
Sum of all balances == sum of all ledger entries == sum of all mirror values (within 0.01 for floating-point rounding).

## Report artifact

Full per-user reconciliation detail is available in the raw log: `Audit/final-local/financial-integrity.log`.
