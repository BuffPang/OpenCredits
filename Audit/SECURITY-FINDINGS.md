# OpenCredits 1.0.2 — Security Findings

**Methodology:** complete source inventory, execution-path tracing, adversarial scenario construction, and real database tests on a disposable board. Passing prior tests was NOT treated as evidence of security. No finding was reported unless it was actually reproduced or verified by code inspection. No vulnerability was exaggerated or downgraded.

## Classification summary

| Severity | Count |
|---|---|
| CRITICAL | 0 |
| HIGH | 0 |
| MEDIUM | 0 |
| LOW | 0 |
| INFORMATIONAL / design observations | 4 |

No confirmed vulnerabilities exist in the reviewed version. All existing repairs (OC-001, OC-002, OC-003, post-commit handling, seven-day receipt retention, bounded cleanup, completed-retry ordering, upgrade migration) were preserved and re-verified.

---

## INFORMATIONAL — I-01: CSRF relies entirely on framework auto-enforcement

**Affected:** `Pub/Controller/Credits.php` (all POST actions), `Admin/Controller/*`
**Description:** OpenCredits' state-changing controllers never call `$this->assertValidCsrfToken()` explicitly. They rely on XenForo 2.3 `Mvc/Controller::preDispatch()` → `checkCsrfIfNeeded()` → `assertValidCsrfToken()`, which runs on every non-GET/HEAD request because OpenCredits does not override `preDispatch`.
**Attack scenario:** None demonstrated. If a future XenForo version changed or disabled automatic CSRF enforcement, OpenCredits' POST endpoints would have no defense-in-depth CSRF check of their own.
**Required attacker privileges:** None (would depend on framework behavior).
**Actual impact:** None under current XenForo 2.3.14 (CSRF is enforced).
**Reproduction:** Framework source inspection: `XF/Mvc/Controller.php` `preDispatch()` calls `checkCsrfIfNeeded()`, which asserts CSRF for all non-GET/HEAD requests. OpenCredits controllers do not override `preDispatch`.
**Evidence:** Installed XF source at `/home/user/xenforo-dev/board/src/XF/Mvc/Controller.php`.
**Recommended remediation:** Add an explicit `$this->assertValidCsrfToken()` (or rely on `<xf:form>` + framework) as defense in depth in `actionTransferSave`, `actionRedeemSave`, `actionUnlock`, and admin save actions. This is optional under XF 2.3.
**Implemented remediation:** None (redundant with framework enforcement; adding it is a future hardening option).
**Regression test:** None added (covered by existing form-render and controller tests).
**Status:** INFORMATIONAL — no code change required.

---

## INFORMATIONAL — I-02: `rebuildAllBalances()` locks every user row (scalability)

**Affected:** `Service/Transact::rebuildAllBalances()` (admin balance-rebuild tool)
**Description:** The single-batch rebuild executes `SELECT user_id FROM xf_user ORDER BY user_id FOR UPDATE`, locking every user row for the duration of the rebuild transaction. On a 10,000+ member board this can contend with logins, posts, and other member writes. It is admin-only (`ocCredits` permission) and run in bounded ranges when a batch size is supplied.
**Attack scenario:** Not an attacker scenario; an availability/concern for large boards during admin-initiated rebuilds.
**Required attacker privileges:** Administrator (`ocCredits`).
**Actual impact:** Potential transient lock contention on `xf_user` during full balance rebuilds.
**Reproduction:** Code inspection of `rebuildAllBalances()` (no production-scale test performed).
**Evidence:** `upload/src/addons/OpenCredits/Credits/Service/Transact.php`, `rebuildAllBalances()`.
**Recommended remediation:** Keep rebuilds range-based (batch size > 0) on large boards and run them in low-traffic windows; consider smaller ranges.
**Implemented remediation:** None (batch-range support already exists).
**Regression test:** None.
**Status:** INFORMATIONAL — scalability observation, admin-only.

---

## INFORMATIONAL — I-03: Demurrage prune of stale faucet/claim rows runs on every tick

**Affected:** `Service/DemurrageRunner::step()`
**Description:** `step()` executes `DELETE FROM xf_oc_faucet WHERE day_start < ?` and `DELETE FROM xf_oc_daily_claim WHERE day_start < ?` on every demurrage tick (four times per hour by default cron). These are bounded by the `day_start` index but scan potentially many stale rows on large boards.
**Attack scenario:** Not an attacker scenario; background maintenance cost.
**Required attacker privileges:** None (cron is system-driven).
**Actual impact:** Minor recurring write cost; bounded by index and 7-day cutoff.
**Reproduction:** Code inspection.
**Evidence:** `upload/src/addons/OpenCredits/Credits/Service/DemurrageRunner.php`, `step()`.
**Recommended remediation:** None required; monitor on large boards.
**Implemented remediation:** None.
**Status:** INFORMATIONAL — maintenance observation.

---

## INFORMATIONAL — I-04: Transfer token is bound to sender + expiry, not to recipient/amount/currency at issue time

**Affected:** `Service/TransferRequest::issue()`, `Pub/Controller/Credits::actionTransferSave()`
**Description:** The transfer request token encodes only the sender user ID and expiry (signed). It does not bind the recipient, amount, or currency. The FIRST use of a token can therefore be for any recipient/amount/currency the sender chooses (which is the intended sender-driven flow). After first use, the persisted receipt enforces exact matching, so replays with changed parameters are refused.
**Attack scenario:** None demonstrated — the sender is the actor authorizing the transfer, and CSRF prevents a third party from forging the submission. The token's purpose is idempotent retry, not operation binding.
**Required attacker privileges:** Member (own account).
**Actual impact:** None under current CSRF protection.
**Reproduction:** Code inspection of `TransferRequest::issue()` / `valid()` and `Transact::transfer()` receipt matching.
**Evidence:** `upload/src/addons/OpenCredits/Credits/Service/TransferRequest.php`; `Transact::transfer()`.
**Recommended remediation:** None required. Binding the token to recipient/amount/currency at issue time would be optional defense in depth but would complicate the legitimate "edit form then submit" flow.
**Implemented remediation:** None.
**Regression test:** `tests/security.php` — changed recipient/amount/currency/sender retries refused; cross-user token refused.
**Status:** INFORMATIONAL — design observation, mitigated by CSRF + receipt matching.

---

## Confirmed vulnerabilities

None.

## Preserved protections (re-verified)

OC-001 concurrent daily-award duplication protection, OC-002 PHP 8.4 nullable compatibility, OC-003 transfer idempotency via sender-bound tokens, post-commit side-effect isolation, seven-day receipt retention, bounded indexed cleanup, completed-retry-after-status-change, and 1.0.0/1.0.1 upgrade migration were all re-exercised and passed.
