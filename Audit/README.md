# OpenCredits — Credits

**Version:** 1.0.2
**Author:** techwiz18
**Add-on ID:** OpenCredits/Credits (legacy: OpenCredits_Credits)
**Platform:** XenForo 2.3.0+, PHP 8.2.0+

## What is OpenCredits?

OpenCredits is a XenForo 2 add-on that adds a configurable credit currency system to your forum. Members can earn credits through activity (threads, posts, reactions, registration, daily login), transfer credits to other members, redeem codes, and unlock premium content.

## Key features

- **Multiple currencies** — Create and manage multiple credit currencies with custom titles, prefixes, suffixes, and decimal precision
- **Earning events** — Award credits for threads, posts, reactions, registration, and daily login (with per-event amounts, daily caps, and forum/usergroup scoping)
- **Member transfers** — Send credits between members with sender-bound idempotency tokens and receipt-based duplicate protection
- **Redeem codes** — Create single-use or multi-use codes with optional expiry and max uses
- **Premium content** — [charge] BBCode for paywalled posts; one purchase per content item per member
- **Demurrage** — Optional balance decay (inflation control) with resumable passes and atomic pass-token claiming
- **Administrative tools** — Balance adjustments, historical backfill, balance rebuild, history pruning, demurrage management
- **Wallet** — Member-facing balance display, transaction history, transfer and redeem forms

## Installation

1. Extract `OpenCredits-Credits-1.0.2-REPAIRED.zip` into your XenForo installation's `src/addons/` directory
2. Go to AdminCP → Add-ons → Install from uploaded file
3. Select `OpenCredits/Credits` and click Install
4. Configure options under AdminCP → Options → OpenCredits
5. Set permissions under AdminCP → Users → Permissions → General Permissions

See `INSTALLATION.md` for detailed instructions.

## Upgrading

See `UPGRADE.md` for upgrade instructions from 1.0.0 and 1.0.1.

## Administration

See `ADMINISTRATION.md` for admin tool usage.

## Technical documentation

- `TECHNICAL-ARCHITECTURE.md` — System design and data flow
- `DATABASE-REFERENCE.md` — Schema and indexes
- `CRON-REFERENCE.md` — Scheduled tasks
- `KNOWN-LIMITATIONS.md` — Known limitations and operational notes

## Security

A comprehensive security audit was performed on 1.0.2. Zero confirmed vulnerabilities were found. See `SECURITY-FINDINGS.md` and `SECURITY-AUDIT-REPORT.md`.

## License

See the package for license information.

## Support

- Author: techwiz18
- Do not report issues to XenForo — this is a third-party add-on
