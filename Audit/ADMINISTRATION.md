# OpenCredits — Administration

**Version:** 1.0.2

## Admin tools

All admin tools are under AdminCP → OpenCredits → Tools. The `ocCredits` admin permission is required.

### Balance adjustment

Manually credit or debit a member's balance. Positive amounts grant, negative amounts remove. Follows the currency's `allow_negative` setting.

### Historical backfill

Award credits retroactively for existing content based on earning events. Can be run site-wide or per-member. Resumable — interrupted runs resume from the last committed batch.

### Balance rebuild

Recompute cached balances from the transaction ledger. Use batched mode (5000 users per batch) on large boards to avoid lock contention.

### History prune

Prune old transaction history beyond the retention window. Deleted rows are snapshotted to `xf_oc_snapshot` so totals stay exact. Redeem rows, backfill markers, and reaction dedupe markers are never deleted.

### Demurrage

Run an inflation-control demurrage pass immediately (instead of waiting for cron). Can be previewed first to see estimated burn.

## Currency management

Under AdminCP → OpenCredits → Currencies:

- Create, edit, or delete currencies
- Set title, prefix, suffix, decimals (0-2)
- Set `allow_negative` — whether balances can go below zero
- Set `active` — inactive currencies cannot earn or transfer
- Set `is_primary` — exactly one primary currency; its balance mirrors to `xf_user.oc_credits`
- Set `visible` — whether the currency shows in wallets

## Event management

Under AdminCP → OpenCredits → Events:

- Configure earning events for threads, posts, reactions, registration, daily login
- Set amount, currency, max per day, active status
- Scope to specific forums or user groups
- Enable/disable earn alerts

## Code management

Under AdminCP → OpenCredits → Codes:

- Create redeem codes with amount, currency, max uses, expiry
- Codes use an unambiguous alphabet (no 0/O/1/I)
- Track uses and active status

## Cron tasks

| Task | Schedule | Purpose |
|---|---|---|
| Demurrage | :07, :22, :37, :52 hourly | Balance decay (inflation control) |
| Transfer receipt cleanup | :43 hourly | Delete receipts older than 7 days |

## Monitoring

- Check AdminCP → OpenCredits → Currencies for balance and transaction counts
- Monitor demurrage pass completion in the demurrage tool
- Review the XenForo error log for OpenCredits exceptions

## Support

Do not report issues to XenForo — this is a third-party add-on by techwiz18.
