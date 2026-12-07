> Historical 1.0.0 baseline; current release scope, corrections and results: `../FOLLOW-UP-REPORT.md`. Earlier status claims below are not new verification.

# Findings

Status values: **CONFIRMED DEFECT** (repaired), **OBSERVATION** (verified safe or
limitation, no code change), **NOT A DEFECT** (investigated, no action needed).

| ID | Severity | Status | Summary |
|---|---|---|---|
| OC-001 | High | CONFIRMED DEFECT — repaired | Duplicate award under concurrency: daily cap and dedupe key were checked outside the balance transaction, so two processes could both award |
| OC-002 | Low | CONFIRMED DEFECT — repaired | PHP 8.4 deprecation: implicitly nullable parameter in `Listener::visitorSetup()` |
| OC-003 | Medium | OBSERVATION | Transfer POST has no request-level idempotency token: two deliberate submissions both apply (accounting stays correct, no currency created) |
| OC-004 | Info | NOT A DEFECT | `Code::normalize()` strips `0/O/1/I`; codes containing them can never match, but the generator and the admin form use the same alphabet |
| OC-005 | Info | NOT A DEFECT | Transfers lock both member rows in ascending id order and verify standing/balance under the lock |
| OC-006 | Info | NOT A DEFECT | Redemption locks the code row before counting uses |
| OC-007 | Info | NOT A DEFECT | Content purchase is idempotent per (content, payer, currency) and locks the charge row |
| OC-008 | Info | NOT A DEFECT | Admin controllers all assert `ocCredits` admin permission and POST-only on writes |
| OC-009 | Info | NOT A DEFECT | Public controllers check `ocView`/`ocTransfer`, POST-only, flood limiting and account standing |
| OC-010 | Info | NOT A DEFECT | No `|raw` output in any of the 20 templates; no unescaped SQL interpolation found |
| OC-011 | Info | NOT A DEFECT | `xf_user.oc_credits` mirror stays equal to the primary-currency balance in every test |

## OC-001 detail

* **Files**: `Service/Transact.php`
* **Root cause**: `awardByTrigger()` ran `passesDailyLimit()` and
  `dedupeKeyUsed()` before calling `adjust()`. `adjust()` is the only place that
  takes the `xf_user` row lock, so both checks ran on unlocked, pre-transaction
  state (TOCTOU). Two concurrent processes both saw "no award yet" and both
  inserted a ledger row.
* **Reproduction before fix** (`Audit/reward-race.log` earlier run): two
  independent PHP processes, barrier at the dedupe check, `max_per_day=1`, same
  dedupe key → `ledger=2, balance delta=2`.
* **After fix**: `ledger=1, balance delta=1`, second worker returns `false`.

## OC-002 detail

* **File**: `Listener.php:155`
* **Root cause**: `\XF\Entity\User &$user = null` is an implicitly nullable
  parameter; deprecated in PHP 8.4 (removed in PHP 9). `php -l` reports it under
  `error_reporting=-1`.
* **After fix**: `?\XF\Entity\User &$user = null`; the by-reference signature
  required by the `visitor_setup` event is preserved and exercised by
  `tests/listener-compatibility.php`.

## OC-003 detail (limitation, no repair)

`actionTransferSave()` (`Pub/Controller/Credits.php`) performs a plain POST;
XenForo's CSRF token is session-wide and therefore not a duplicate-submission
guard. Two genuinely duplicated submissions are two legitimate transfers. The
service keeps this safe (no currency created or destroyed, no overdraw — proven
by `transfer-overdraw-race` and `transfer-opposing`), but a double-click can move
money twice.

Adding idempotency would require a new per-request token column, a template
change and a new unique constraint — an architectural change to intended
behavior, so it is reported rather than implemented unilaterally. Recommended
follow-up if the owner wants it: include a random token in the transfer form and
add a unique index on `(user_id, note)` with the token as note prefix.

---
## Follow-up status

OC-003 is now repaired for tokenized member-facing transfers in 1.0.1; the earlier "documented only" status is historical. OC-005 (post-commit side-effect exceptions) is repaired in the scoped interactive money paths and shared callbacks. See REPAIR-LOG.md, POST-COMMIT-REVIEW.md and ../FOLLOW-UP-REPORT.md for exact scope, test evidence and important remaining limitations. Neither change undoes OC-001 or OC-002.

---
## Final-local 1.0.2

OC-006 receipt retention and OC-007 completed-retry ordering are repaired and regression-tested. OC-001, OC-002, OC-003 and the earlier post-COMMIT fixes remain. Details and remaining limitations: REPAIR-LOG.md and ../FOLLOW-UP-REPORT.md. The old indefinite-retention limitation is superseded by seven-day, bounded hourly cleanup. New transfers still enforce standing/currency/visibility/funds rules; completed retries match token/user/recipient/currency/normalized amount before new-transfer eligibility.
