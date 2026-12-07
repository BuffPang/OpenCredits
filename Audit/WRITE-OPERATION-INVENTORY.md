> Historical 1.0.0 baseline; current release scope, corrections and results: `../FOLLOW-UP-REPORT.md`. Earlier status claims below are not new verification.

# Write-operation inventory

Every balance-affecting write. "Lock" = what serializes concurrent writers.

| Operation | Code | Transaction | Lock | Ledger | Balance |
|---|---|---|---|---|---|
| Award (events, register, daily login, reactions, posts) | `Transact::awardByTrigger` -> `adjust` | yes | `xf_user` row `FOR UPDATE` + in-transaction guard | 1 row | upsert + mirror |
| Admin / integrator adjust | `Transact::adjust` | yes | `xf_user` row | 1 row | upsert + mirror |
| Transfer | `Transact::transfer` | yes | both `xf_user` rows, ascending id | 2 rows | 2 upserts + mirrors |
| Redeem | `Transact::redeem` | yes | `xf_oc_code` row, then `xf_user` row | 1 row | upsert + mirror + faucet |
| Content purchase | `ContentCharge::purchase` | yes | `xf_oc_charge` row `FOR UPDATE` | 2 rows | 2 upserts |
| Rebuild | `oc-credits:rebuild`, ACP tools | own transaction | full scan | reads only | recomputed |
| Demurrage | `DemurrageRunner` | yes, per batch | `xf_oc_balance` rows | 1 burn row per member | delta |
| Backfill | `BackfillRunner` | per item via `adjust` | `xf_user` row | rows | upserts |
| History prune | `HistoryPrune` | yes | — | delete only | none |
| Daily login stamp | `Transact::dailyLogin` | via `adjust` | `xf_user` row | 1 row | upsert |
| Currency / event / code config | admin controllers + entities | XF entity save | — | none | none |

Guard (REPAIR-1): inside `adjust()`, `awardConflictLocked()` reads
`xf_oc_transaction` with `FOR UPDATE` while the member row is already locked, so
the read is authoritative and cannot interleave with another award for the same
member. Different members never contend.

No write path was found that changes a balance without a ledger row, or writes a
ledger row without a balance change, in any executed path.
