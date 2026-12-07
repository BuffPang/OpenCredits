# Findings — preliminary, incomplete

Line paths are relative to `working/upload/src/addons/OpenCredits/Credits/` at baseline commit `12ff776e8d5fca4745756f42042a19216f493f50`. No security severity totals should be treated as final. Only the PHP deprecation was reproduced so far.

## OC-001 — PHP 8.4 implicitly nullable parameter deprecation
- Severity: LOW; confirmed compatibility warning, not demonstrated exploit.
- Location: `Listener.php:155`, visitor setup listener.
- Reproduction: run PHP 8.4 with deprecation reporting enabled, `php -l Listener.php`; the actual lint run emitted `Implicitly marking parameter $user as nullable is deprecated`. This does not imply a syntax failure.
- Impact: noisy error logs or displayed warnings in debug mode; future PHP compatibility is not established.
- Recommended remediation: after broader audit, use an explicit nullable parameter if compatible with the actual XF event signature; regression: lint with E_DEPRECATED and invoke the registered listener under XF.
- Status: unfixed.

## OC-002 — potential award deduplication and daily-limit race
- Severity: HIGH (provisional); **theoretical until synchronized reproduction**.
- Locations: `Service/Transact.php:192-200`, `:230`, `:332-341`, `:1015` and `Setup.php:51-67`.
- `awardByTrigger` checks the daily count and dedupe key before `adjust()` begins its transaction and locks the user. The transaction-history indexes listed at setup are non-unique. Concurrent callers may both pass prechecks before either obtains the user lock, then each apply an award; exact behavior depends on caller and transaction context. Daily-login has an additional outer user lock and must not be conflated with other triggers.
- Reproduction to perform: use independent database connections with barriers after both prechecks for an eligible configured non-daily-login event, then let both adjustments proceed and inspect balance and ledger from a third connection.
- Impact if confirmed: cap or duplicate-reward bypass and excess credits. Recommendation: determine semantics for each event and serialize dedupe and limit checks with the write, including uniqueness and retention considerations. Regression: forced real concurrent duplicates and cap boundary; test multiple event configurations and currencies.
- Status: not fixed; no exploit or production reachability claimed.

## OC-003 — transfer replay and uncertain outcomes
- Severity: HIGH (provisional); code observation confirmed, operational exploit scenario untested.
- Locations: `Service/Transact.php:497-503, 552-588`; `Pub/Controller/Credits.php:278-322`.
- Transfer API and ledger inserts have no obvious request idempotency key; each accepted call can execute again. Controller returns “Please try again” after any exception, including an exception whose commit outcome may not be known. XF transaction-command error behavior and post-commit errors require dedicated reproduction for this code. Flood checking is not a durable request identity.
- Reproduction to perform: first submit the same legitimate transfer twice with sufficient funds, then inject connection failure at commit and independently inspect sender, recipient and history before attempting any reconciliation.
- Impact: an accidental replay or retry after unknown outcome may cause an unintended second transfer; not proof of unauthorized transfer or money creation. Recommendation: design a durable exact-request identity and explicit reconciliation of uncertain outcomes without blindly retrying. Regression: exact replay, altered replay, concurrent duplicate and lost-response tests.
- Status: not fixed.
