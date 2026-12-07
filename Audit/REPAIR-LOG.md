# Repair log

Only two source files changed (plus the file-health manifest). Full diff is
reproducible with `git -C working diff 059bac413c2d7d21e262ecd4394f851c39f6de08`.

## REPAIR-1 — OC-001 duplicate award under concurrency

| Field | Value |
|---|---|
| Finding | OC-001 |
| Defect | Daily cap and dedupe key checked without a lock, then written under a lock |
| Files | `upload/src/addons/OpenCredits/Credits/Service/Transact.php` |
| Root cause | Check-then-act across an unlocked boundary (`awardByTrigger()` -> `adjust()`) |
| Change 1 | `awardByTrigger()` (line 199) builds a `$guard` closure calling the new `awardConflictLocked()` and passes it as the new last argument of `adjust()` |
| Change 2 | New `protected function awardConflictLocked()` (line 252): dedupe lookup `... LIMIT 1 FOR UPDATE`; daily-limit read `... LIMIT {max_per_day} FOR UPDATE` |
| Change 3 | `adjust()` signature (line 381) gains `?callable $guard = null` as the **last** parameter; the guard runs at line 413, inside the transaction, immediately after the `xf_user` row lock, and aborts with `rollBack()` when it returns false |
| Justification | `adjust()` already serializes every write for a member on `SELECT ... FROM xf_user WHERE user_id = ? FOR UPDATE`. Re-running the two checks inside that critical section makes them exact with no new table, no new lock ordering and no change to accounting rules. The unlocked checks remain as a cheap early refusal. `FOR UPDATE` keeps the decision off the REPEATABLE READ snapshot. The guard is evaluated before any clamp or write, so a refused award leaves no ledger row, no faucet row and no balance change. |
| Backwards compatibility | Optional, appended parameter; all existing callers (controllers, cron, CLI, charge paths) are unaffected |
| Alternatives considered | (a) unique index — cannot express "N rows per day"; (b) named locks — extra failure mode, no benefit over the existing row lock; (c) letting `awardByTrigger()` own its transaction — larger change duplicating `adjust()` logic |
| Regression test | `tests/reward-race.php` (barrier inside the pre-check, two processes) |
| Result | FAIL before the fix (`ledger=2, delta=2`); PASS after (`ledger=1, delta=1`) |

## REPAIR-2 — OC-002 PHP 8.4 implicit nullable parameter

| Field | Value |
|---|---|
| Finding | OC-002 |
| Defect | `Implicitly marking parameter $user as nullable is deprecated` |
| File | `upload/src/addons/OpenCredits/Credits/Listener.php:155` |
| Root cause | `= null` default on a typed, by-reference parameter |
| Change | `\XF\Entity\User &$user = null` -> `?\XF\Entity\User &$user = null` |
| Justification | Explicit nullable type; identical runtime semantics, no deprecation on 8.4. The parameter stays by-reference because XenForo's `visitor_setup` event passes the user by reference |
| Regression test | `tests/listener-compatibility.php` — installs an `E_DEPRECATED`-throwing handler, loads the class, checks the reflection signature, then fires the real event with `null` and with a user entity |
| Result | PASS |

## REPAIR-3 — release metadata (`hashes.json`)

| Field | Value |
|---|---|
| Finding | none (release hygiene) |
| Change | Updated the two SHA-256 entries for `Listener.php` and `Service/Transact.php` |
| Why | `hashes.json` is the file-health manifest XenForo compares in the ACP; stale hashes would report two "modified" files on a clean release |
| Verification | Recomputed all 62 entries: 0 mismatches. Algorithm confirmed as plain SHA-256 of file bytes against every unchanged file |
| Note | No `_data/*.xml` file was created, edited or regenerated |

## Not changed (deliberately)

* Add-on id, namespace, author, version number, routes, templates, phrases,
  options, permissions, cron entry, CLI commands, database schema.
* Accounting rules, clamping, demurrage, backfill and pruning semantics.
* No XenForo core file.
