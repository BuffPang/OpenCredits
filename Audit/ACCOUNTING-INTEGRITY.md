> Historical 1.0.0 baseline; current release scope, corrections and results: `../FOLLOW-UP-REPORT.md`. Earlier status claims below are not new verification.

# Accounting integrity

## Rules found in the original code (preserved)

* Single write funnel: `Transact::adjust()` for credits/debits, `transfer()` for
  moves, `redeem()` for codes, `ContentCharge::purchase()` for unlocks.
* Amounts are quantized with `round($amount, currency.decimals)` before writing.
* `xf_oc_balance` is the cached balance, `xf_oc_transaction` is the ledger, and
  the primary currency mirrors into `xf_user.oc_credits` inside the same
  transaction.
* `allow_negative = 0` currencies floor at zero; positive deltas are always
  allowed so a legacy negative balance can recover.
* Transfers never overdraw, regardless of `allow_negative`.
* Inflation clamp (balance cap + daily faucet) applies only to member earning
  paths (`$respectInflation = true`), never to trusted admin/integrator calls.
* `oc-credits:rebuild` recomputes balances from the ledger and rewrites the
  mirror.

## Verifications

| Check | Method | Result |
|---|---|---|
| Balance == SUM(ledger) | SQL join `xf_oc_balance` x `xf_oc_transaction` | PASS (every test member, before and after rebuild) |
| Mirror == primary balance | SQL join with `xf_user.oc_credits` | PASS |
| Rebuild correctness | ran `oc-credits:rebuild`, re-compared | PASS — 9 balances rebuilt, identical within 0.0001 |
| Decimal precision | `SELECT COUNT(*) WHERE ROUND(amount,2) != amount` | PASS — 0 rows |
| No negative balances | `SELECT MIN(balance)` | PASS — 0.00 |
| Transfer conserves currency | sum of transfer ledger rows | PASS — 0.00 net in every scenario |
| Refusal paths leave no state | `no_funds`, `self`, overdraw, `already_paid`, `capped`, daily cap, dedupe | PASS (see `TRANSACTION-FAILURE-TESTS.md`) |
| Self-transfer refused | `transfer(a, a, x)` | PASS |
| Unknown recipient refused | `transfer(a, 999999, x)` | PASS |

## Documented edge cases (unchanged)

* Demurrage never burns below zero.
* `HistoryPrune` deletes ledger rows by retention; a later rebuild then reflects
  only surviving history. This is original behavior and is documented, not
  changed.
* `xf_oc_faucet` rows are upserted in the same transaction as the award, so the
  faucet summary cannot drift from the ledger rows it summarizes.
