# OpenCredits — Changelog

## 1.0.2

### Fixed
- OC-001: Duplicate daily award under concurrency — `adjust()` now rechecks daily cap and dedupe key under the user-row lock
- OC-002: PHP 8.4 implicitly nullable by-reference parameter in `Listener::visitorSetup()`
- OC-003: Transfer idempotency — sender-bound signed tokens with receipt-based duplicate protection
- OC-004: Post-COMMIT handling — `PostCommit::run()` swallows listener exceptions so committed operations are never reported as failed
- OC-005: Receipt retention — seven-day transfer receipt retention with bounded, indexed hourly cleanup

### Added
- Transfer receipt cleanup cron job (`ocTransferReceiptCleanup`, hourly)
- Demurrage pass token protocol for concurrent-runner safety
- Balance rebuild with batched mode for large boards
- Historical backfill with resumable per-batch state
- Multiple currency support with per-currency balances
- Redeem codes with max uses and expiry
- Premium content charges via [charge] BBCode

### Changed
- All balance changes funneled through single entry point `Service\Transact`
- Centralized authorization via `Service\AccountStanding`
- Centralized eligibility via `Service\AwardScope`
- Centralized balance writes via `Service\LedgerWrite`

### Security
- Zero confirmed vulnerabilities
- All server-side authorization verified
- CSRF via XF core framework enforcement
- All output escaped (no `|raw` in templates)
- All queries use bound parameters

## 1.0.1

- Transfer idempotency (OC-003)
- Post-commit side-effect isolation (OC-004)

## 1.0.0

- Initial release
