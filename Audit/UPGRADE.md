# OpenCredits — Upgrade

**Version:** 1.0.2
**Supported upgrade paths:** 1.0.0 → 1.0.2, 1.0.1 → 1.0.2

## Before upgrading

1. **Back up your database** — `mysqldump --single-transaction`
2. **Back up your add-on files** — `src/addons/OpenCredits/Credits/`
3. **Test on staging first** — Never upgrade production without a staging test

## Upgrade steps

1. **Extract the new package**
   Extract `OpenCredits-Credits-1.0.2-REPAIRED.zip` over your existing `src/addons/OpenCredits/Credits/` directory.

2. **Install via AdminCP**
   Go to AdminCP → Add-ons. OpenCredits/Credits will show an upgrade available.
   Click "Upgrade" and follow the prompts.

3. **Verify after upgrade**
   - Check that all balances are preserved
   - Check that transaction history is intact
   - Check that transfer receipts are preserved
   - Test a transfer to confirm the system works

## What is preserved

- Member balances (`xf_oc_balance`)
- Transaction history (`xf_oc_transaction`)
- Transfer receipts (`xf_oc_transfer_request`)
- Redeem codes (`xf_oc_code`)
- Currency configurations (`xf_oc_currency`)
- Earning events (`xf_oc_event`)
- User settings and permissions
- `xf_user.oc_credits` mirror column

## Upgrade steps by version

### 1.0.0 → 1.0.2

Multiple upgrade steps run in sequence:
- Signed amount support for events and transactions
- Balance table creation and backfill from ledger
- Code table creation
- Snapshot table creation
- Balance leaderboard index
- Charge table creation
- Editor button sync
- Backfill table creation
- Inflation table creation
- Faucet table creation
- Daily claim table creation
- Transfer requests table creation
- `created_date` index on transfer requests

### 1.0.1 → 1.0.2

Single upgrade step: `upgrade1000270Step1()` — adds `created_date` index to `xf_oc_transfer_request` if absent. Idempotent.

## Troubleshooting

**Upgrade fails:** Check the XenForo error log and server error log. Restore from backup if needed.

**Balances missing after upgrade:** Run AdminCP → Credits → Tools → Rebuild balances.

**Transfer receipts not recognized:** The `created_date` index upgrade is required for retry matching. Ensure upgrade completed successfully.

## Support

Do not report issues to XenForo — this is a third-party add-on by techwiz18.
