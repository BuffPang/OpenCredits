> Historical 1.0.0 baseline; current release scope, corrections and results: `../FOLLOW-UP-REPORT.md`. Earlier status claims below are not new verification.

# Transaction failure tests

| Case | How exercised | Observed | Verdict |
|---|---|---|---|
| Award refused by daily cap | `tests/functional.php` | returns `false`, no ledger row, balance unchanged | PASS |
| Award refused by dedupe key | `tests/functional.php` | returns `false`, no duplicate row | PASS |
| Award refused by concurrency guard | `tests/reward-race.php` | second worker returns `false` after `rollBack()`, no row | PASS |
| Transfer with insufficient funds | `functional.php` (1e6), `concurrency.php` (2 x 80 from 100) | refused before any write; the loser leaves nothing | PASS |
| Self-transfer | `functional.php` | refused | PASS |
| Transfer to unknown member | `functional.php` | refused (`count($locked) !== 2`) | PASS |
| Transfer to banned/disabled member | `AccountStanding::canReceive` on the locked row | refused; code-reviewed, no banned fixture executed | PARTIAL |
| Redeem: exhausted / already redeemed / ok / max uses | `functional.php` | each returns its status, correct balance | PASS |
| Redeem: inactive / expired / ineligible / capped | code paths reviewed | not executed (needs inactive/expired rows) | PARTIAL |
| Content purchase twice | `functional.php`, `concurrency.php` | `already_paid`, no second debit | PASS |
| Content purchase without funds | `ContentCharge` returns `no_funds` before debit | code-reviewed, not executed with a depleted payer | PARTIAL |
| Inactive/unknown currency | `adjust()` refuses and rolls back | code-reviewed, not executed | PARTIAL |
| Database failure mid-transaction | no fault injection available | `try/catch` -> `rollBack()` -> rethrow in `adjust()`, `transfer()`, `redeem()`; InnoDB atomicity | NOT TESTED (design-reviewed) |
| Deadlock | not exercised | no retry loop; a deadlock surfaces as an exception after rollback | NOT TESTED |
