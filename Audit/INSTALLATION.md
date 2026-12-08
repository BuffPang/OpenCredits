# OpenCredits — Installation

**Version:** 1.0.2
**Requirements:** XenForo 2.3.0+, PHP 8.2.0+

## Installation steps

1. **Extract the package**
   Extract `OpenCredits-Credits-1.0.2-REPAIRED.zip` into your XenForo installation's `src/addons/` directory.
   The add-on files should be at `src/addons/OpenCredits/Credits/`.

2. **Install via AdminCP**
   Go to AdminCP → Add-ons → Install from uploaded file.
   Select `OpenCredits/Credits` and click Install.

3. **Verify installation**
   After installation, the add-on should show as "Active" with version 1.0.2.
   Twelve database tables will be created (prefix `xf_oc_*`).

4. **Configure options**
   Go to AdminCP → Options → OpenCredits and configure:
   - `ocSendEarnAlerts` — Enable "earned credits" alerts
   - `ocShowProfileTab` — Show Credits tab on member profiles
   - `ocProfileTabMode` — Wallet, member, or auto
   - `ocShowProfileStats` — Show credit balance in profile stats
   - `ocShowWalletRedeem` — Show redeem form in wallet
   - `ocShowTransfer` — Show transfer form in wallet
   - `ocShowPostbit` — Show balance in postbit
   - `ocHistoryRetentionDays` — Transaction prune retention (default 365)
   - `ocInflationEnabled` — Enable demurrage (balance decay)
   - `ocInflationDemurrageRate` — Demurrage rate percent
   - `ocInflationDemurrageDays` — Days between demurrage passes
   - `ocInflationBalanceCap` — Balance cap for earning
   - `ocInflationFaucetDaily` — Daily faucet allowance
   - `ocDayBoundary` — Day boundary mode (utc/board/fixed)

5. **Set permissions**
   Go to AdminCP → Users → Permissions → General Permissions:
   - `ocView` — View credits wallet and history
   - `ocTransfer` — Send credit transfers
   - `ocChargeFree` — Unlock premium content without paying
   - `ocCredits` — Admin permission (AdminCP → Credits tools)

6. **Configure earning events**
   Go to AdminCP → OpenCredits → Events to configure which activities award credits.

## Database tables

| Table | Purpose |
|---|---|
| `xf_oc_currency` | Currency definitions |
| `xf_oc_event` | Earning event configurations |
| `xf_oc_transaction` | Ledger — all financial entries |
| `xf_oc_balance` | Cached member balances |
| `xf_oc_code` | Redeem codes |
| `xf_oc_snapshot` | Pruned ledger aggregates |
| `xf_oc_charge` | Premium content purchases |
| `xf_oc_backfill` | Resumable backfill state |
| `xf_oc_inflation` | Demurrage pass state |
| `xf_oc_faucet` | Daily earning tally |
| `xf_oc_daily_claim` | Daily award claim markers |
| `xf_oc_transfer_request` | Transfer idempotency receipts |

## Uninstall

Go to AdminCP → Add-ons → OpenCredits/Credits → Uninstall. All tables and the `xf_user.oc_credits` column will be removed.

## Support

Do not report issues to XenForo — this is a third-party add-on by techwiz18.
