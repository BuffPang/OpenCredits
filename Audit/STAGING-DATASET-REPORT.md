# OpenCredits 1.0.2 — Staging Dataset Report (Phase 5)

**Test board:** disposable board `/tmp/oc-stabilization/board` (database `oc_stabilization`)
**Test script:** `tests/generate-dataset.php`
**PHP:** 8.4.28 CLI | **MariaDB:** 11.8.9 on port 3307
**Date:** 2026-12-08

## Datasets generated

| Dataset | Target users | Actually created | Total users after | Total balances | Total transactions | Total balance sum |
|---|---|---|---|---|---|---|
| Base (existing) | — | — | 968 | 807 | 1,498 | ~50,000 |
| Small | 100 | 100 | 1,068 | 907 | 1,698 | ~53,000 |
| Medium | 1,000 | 1,000 | 2,103 | 1,942 | 3,781 | 313,477.12 |
| Large | 10,000 | NOT RUN | — | — | — | — |
| Extended | 25,000 | NOT RUN | — | — | — | — |

## Dataset characteristics

**User states:** All generated users are `valid`, user_group_id=2 (Registered), not banned.
**Balance distribution:** Random between -50.00 and 500.00 (some negative, some zero, some positive).
**Currency:** Single currency (currency_id=1, "Credits", 2 decimals, $ prefix).
**Transactions:** One `adjust()` transaction per user with non-zero balance.

## Generation script

`tests/generate-dataset.php` — accepts target user count as argument, creates users with unique usernames (`ds_<run>_<index>`), assigns random balances via `Transact::adjust()`. Skips existing usernames (idempotent re-runs). Logs exceptions via XF's exception logger.

## Environmental constraints

| Constraint | Impact |
|---|---|
| RAM ~2 GB, no swap | Large (10,000) and Extended (25,000) datasets not attempted — would likely OOM |
| /tmp tmpfs ~139 MB free | Limits large data copies and export files |
| MariaDB OOM under subprocess load | Concurrent dataset generation with workers not attempted |

## What was NOT generated

- Multiple currencies (only the default "Credits" currency exists)
- Transfer activity between users (only balance adjustments)
- Redemption codes
- Content charges
- Demurrage records
- Transfer receipts
- Forum-scoped or group-scoped earning events
- Thread/post/reaction content (no content triggers for awards)

## Recommendation for production staging

A production-equivalent staging dataset should include:
- Multiple currencies with varying decimals and allow_negative settings
- Transfer activity (sender+recipient pairs with tokens)
- Redemption codes (active, expired, exhausted, max_uses)
- Content charges (purchase history for [charge] BBCode content)
- Demurrage pass history
- Thread/post/reaction content with earning events
- Users across all states (valid, banned, email_confirm, moderated, etc.)
- Realistic balance distributions (not uniform random)

These were not generated due to sandbox memory constraints. The existing disposable board (968 users, 807 balances, 1,498 transactions) provides a baseline for testing.
