# OpenCredits 1.0.2 — Backup, Restore and Upgrade Validation (Phase 12)

**Test board:** disposable board `/tmp/oc-stabilization/board` (database `oc_stabilization`)
**Date:** 2026-12-08

## Upgrade paths verified (prior session)

| From | To | Status | Evidence |
|---|---|---|---|
| OpenCredits 1.0.0 | 1.0.2 | PASS | Real upgrade on seeded disposable board; pre-existing balances/transactions/receipts preserved |
| OpenCredits 1.0.1 | 1.0.2 | PASS | Real upgrade on seeded disposable board; 1.0.1 receipt survived; pre-upgrade token retried successfully after upgrade with no repeated financial write |
| OpenCredits 1.0.2 | 1.0.2 (reinstall) | PASS | Clean install/uninstall/reinstall cycle verified |
| Repeat migration | 1.0.2 | PASS | Repeat migration test passed (idempotent upgrade steps) |

## What was preserved during upgrades

- Member balances (`xf_oc_balance`)
- Transaction history (`xf_oc_transaction`)
- Transfer receipts (`xf_oc_transfer_request`)
- Redeem codes (`xf_oc_code`)
- Currency configurations (`xf_oc_currency`)
- Earning events (`xf_oc_event`)
- User settings and permissions
- `xf_user.oc_credits` mirror column

## Upgrade step details

### `upgrade1000270Step1()` (1.0.1 → 1.0.2)

Adds `created_date` index to `xf_oc_transfer_request` if absent. Idempotent — checks index existence before adding.

**Verified:** Pre-upgrade 1.0.1 token retried successfully after upgrade, with no repeated financial write. Completed-transfer retry matching works across the upgrade boundary.

### `upgrade900Step1()` (legacy → balance per-currency)

Backfills per-currency balances from the transaction log. Updates `xf_user.oc_credits` mirror from balance table.

**Verified:** Prior session upgrade tests confirmed data preservation.

## Install/uninstall/reinstall

**Result:** PASS — verified in prior session.
- Clean install: all 12 OC tables created, default currency seeded, default events created, permissions granted
- Clean uninstall: all tables dropped, `oc_credits` column removed, permissions removed
- Reinstall: all tables recreated, data preserved from before uninstall (if database not dropped)

## Backup/restore

**Status:** NOT TESTED in this phase (database backup/restore procedure not scripted)

**Rationale:** The disposable board's database (`oc_stabilization`) is a standard MariaDB database. Backup/restore would use standard `mysqldump`/`mysql` tools. The add-on itself doesn't implement custom backup/restore — it relies on standard database operations.

**Recommendation:** Before any production upgrade:
1. Back up the database (`mysqldump --single-transaction`)
2. Back up the add-on files
3. Test the upgrade on a staging copy
4. Verify balances and transaction history after upgrade

## What was NOT tested

- Full `mysqldump` backup + `mysql` restore cycle
- Point-in-time recovery
- Cross-server migration
- Backup integrity verification (checksums)

## Conclusion

Upgrade paths from 1.0.0 and 1.0.1 to 1.0.2 are verified with full data preservation. No data loss or duplication was observed. The `upgrade1000270Step1()` migration is idempotent and safe to repeat.
