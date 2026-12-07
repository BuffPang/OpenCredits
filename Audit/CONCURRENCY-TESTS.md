> Historical 1.0.0 baseline; current release scope, corrections and results: `../FOLLOW-UP-REPORT.md`. Earlier status claims below are not new verification.

# Concurrency tests

## Harness

* Real independent PHP processes (`proc_open`), each bootstrapping its own
  XenForo app and database connection.
* Shared start barrier: every worker writes `ready-<pid>`, then waits for `go`.
* The duplicate-award test adds a barrier **inside** the unlocked pre-check
  (`dedupeKeyUsed()` / `passesDailyLimit()` overrides), which makes the race
  deterministic instead of probabilistic.
* Disposable board/database only; `tests/bootstrap.php` refuses anything else.
* Files: `tests/reward-race.php`, `tests/concurrency.php`.

## Scenarios and results

| Scenario | Setup | Expectation | Result |
|---|---|---|---|
| S1 duplicate award (pre-fix) | 2 procs, `max_per_day=1`, same dedupe key, barrier at the dedupe check | exactly 1 ledger row | FAIL — 2 rows, +2 balance (defect reproduced) |
| S1 duplicate award (post-fix) | same | exactly 1 ledger row | PASS — 1 row, +1, second proc returns `false` |
| S2 transfer overdraw race | sender 100, 2 x 80 concurrently | exactly one succeeds | PASS — sender 20, recipient 80, net 0 |
| S3 opposing transfers | both 50, A->B 20 and B->A 20 concurrently | both apply, no deadlock, no loss | PASS — balances unchanged, 4 rows, net 0 |
| S4 content purchase race | payer 50, author 0, two purchases of post 777 at 20 | payer charged once | PASS — one `ok`, one `already_paid`, 1 charge row |
| S5 redemption race | code `max_uses=1`, amount 5, two members | one redemption | PASS — one `ok`, one `exhausted`, `uses=1`, +5 total |
| S6 daily cap race | `max_per_day=2`, 4 procs clearing the early check together | exactly 2 awards | PASS — 2 ledger rows, balance 2.00 |

## Interpretation

* S1 is the repaired defect; failure before and success after were both observed
  in this session.
* S2-S6 confirm the original lock design (member/code/charge rows locked in a
  stable order) is sound: no lost updates, no overdraw, no currency created.
* S6 shows the repaired code still enforces per-day caps when several processes
  clear the early check simultaneously.

## Not covered

* Sustained load/soak testing, deadlock retry, MySQL 8.
