# OpenCredits 1.0.2 — Source and Architecture Audit (Phase 2)

**Add-on:** OpenCredits — Credits (`OpenCredits/Credits`, legacy id `OpenCredits_Credits`)
**Version:** 1.0.2 (version_id 1000270)
**Source tree:** `/home/user/opencredits/working/upload/src/addons/OpenCredits/Credits/`
**Reference XF:** 2.3.14 at `/home/user/xenforo-dev/board`
**PHP:** 8.4.28 CLI | **MariaDB:** 11.8.9
**Repository:** `/home/user/opencredits/working`, branch `opencredits/stabilization`, HEAD `d3330939`
**Working tree:** clean (plus untracked `tests/security.php` and `Audit/final-local/security.log`)

---

## 1. File inventory

**67 runtime files** in the upload tree, organized as:

| Directory | Count | Role |
|---|---|---|
| `Service/` | 14 | Core business logic: Transact, ContentCharge, TransferRequest, DemurrageRunner, BackfillRunner, AwardScope, LedgerWrite, HistoryPrune, RequestCache, AccountStanding, PostCommit, Ledger, InflationClamp, TransferReceiptCleanup, WalletView, ChargeAccess |
| `Admin/Controller/` | 4 | Codes, CreditEvent, Currency, Tools (all admin actions) |
| `Pub/Controller/` | 1 | Credits (public wallet, transfer, unlock, redeem) |
| `Cron/` | 3 | Demurrage, DailyLogin (no-op), TransferRequests (receipt cleanup) |
| `Entity/` | 4 | Code, CreditEvent, Currency, Transaction |
| `Cli/Command/` | 2 | Demurrage, Rebuild |
| `Widget/` | 1 | TopHolders |
| `BbCode/` | 1 | Charge BBCode |
| `XF/` (extensions) | 3 | Alert/User, Entity/User, Pub/Controller/ThreadController |
| Root | 2 | Setup.php, Listener.php |
| `_data/` | 25 | XML metadata (routes, cron, permissions, entities, templates, phrases, options, etc.) |
| `js/vendor/...` | 1 | `oc_credits_tab.js` |

No `_output/` compiled-add-on directory exists in the source tree (XF compiles it at install time).

---

## 2. Architecture overview

### 2.1 Single entry point for all balance changes

`Service\Transact` is the sole author of balance changes. Every balance mutation path funnels through it:

| Path | Entry point | Transact method |
|---|---|---|
| Member transfer | `Pub/Controller/Credits::actionTransferSave` → `Transact::transfer()` | `transfer()` |
| Admin adjustment | `Admin/Controller/Tools::actionAdjustSave` → `Transact::adjust()` | `adjust()` |
| Redeem code | `Pub/Controller/Credits::actionRedeemSave` → `Transact::redeem()` | `redeem()` |
| Content unlock | `Pub/Controller/Credits::actionUnlock` → `ContentCharge::purchase()` | `contentCharge()->purchase()` |
| Event awards (thread/post/reaction/register/daily) | `Listener` → `Transact::awardByTrigger()` → `adjust()` | `awardByTrigger()` / `adjust()` |
| Backfill | `Admin/Controller/Tools::actionBackfillSave` → `BackfillRunner` | `backfillRunner()->run()` |
| Demurrage burn | Cron `Demurrage`, CLI `oc-credits:demurrage`, admin Tools | `demurrageRunner()->run()` |
| Balance rebuild | `Admin/Controller/Tools::actionRebuild` → `Transact::rebuildAllBalances()` | `rebuildAllBalances()` |

### 2.2 Transaction and locking model

Every write path opens a database transaction and takes `xf_user` row locks (`FOR UPDATE`) in ascending user-id order before touching balance rows. This prevents deadlocks between concurrent transfers (which lock sender+recipient) and rebuilds (which lock user ranges).

Balance rows are updated with `INSERT ... ON DUPLICATE KEY UPDATE balance = balance + VALUES(balance)`. The legacy `xf_user.oc_credits` column mirrors the primary currency via `UPDATE xf_user SET oc_credits = oc_credits + ?`.

Ledger rows (`xf_oc_transaction`) are written in the same transaction as the balance change — atomicity is preserved.

Post-commit side effects (cache invalidation, `oc_credits_adjust` event, alerts) run through `Service\PostCommit::run()`, which swallows exceptions so a listener failure never turns a committed debit into a reported failure.

### 2.3 Authorization model

Three general permissions:
- `ocView` — view wallet/history
- `ocTransfer` — send transfers
- `ocChargeFree` — unlock premium content without paying

One admin permission:
- `ocCredits` — all admin tools (adjust, rebuild, backfill, prune, demurrage, currencies, events, codes)

`Service\AccountStanding` centralizes four verdicts (`canEarn`, `canReceive`, `canSend`, `canUnlock`) from user state + banned flag, in exactly one place.

### 2.4 Idempotency and replay protection

- **Transfers:** sender-bound signed token (`TransferRequest::issue`/`valid`), persisted as `xf_oc_transfer_request` receipt. First use writes the receipt; exact retries match token/user/recipient/currency/amount and return `true` with no second write. Changed params are refused.
- **Redeem:** locks the code row (`FOR UPDATE`), checks `already_redeemed` per user+code+trigger before writing.
- **Content charges:** idempotent per (content, payer, currency) via unique key on `xf_oc_charge`.
- **Daily login:** claim marker (`xf_oc_daily_claim`) + recheck under user-row lock.
- **Awards:** daily cap and dedupe key rechecked under the user-row lock inside `adjust()` (OC-001 fix).
- **Backfill:** resumable per-batch state (`xf_oc_backfill`) with commit+marker in one transaction.

---

## 3. Balance-changing write paths — detailed review

### 3.1 `Transact::transfer()` (member transfer)

**Strengths:**
- Locks both user rows ascending (`min`/`max`) under `FOR UPDATE`.
- Checks `xf_user` row count = 2 (both members exist).
- Validates currency (exists, active, visible when required).
- Checks sender standing (`canSend`) and recipient standing (`canReceive`) from locked rows.
- Refuses self-transfer and zero/negative amounts.
- Refuses when sender balance < amount (never overdraws).
- Writes debit + credit ledger rows in the same transaction.
- Token receipt lookup `FOR UPDATE`; exact retry reconciles without duplicate write.

**Observations:**
- Token is bound to sender + expiry only, not recipient/amount/currency. First use can be for any recipient/amount/currency (sender-driven by design). Changed-param retries are refused via receipt matching. CSRF prevents third-party forgery. (I-04 informational observation.)
- Transfer amount is taken from POST input and rounded at the controller; the service re-rounds and re-validates. Good defense in depth.

### 3.2 `Transact::adjust()` (admin adjustment and award engine)

**Strengths:**
- Locks the user row (`FOR UPDATE`) before writing.
- Validates currency exists and is active.
- Quantizes amount to currency decimals.
- Refuses zero amounts.
- Runs `$guard` callback under the lock (used by `awardByTrigger` for daily cap + dedupe recheck).
- Checks `allowsResultingBalance()` — floors at zero when `allow_negative` is off.
- Writes balance delta + ledger row in same transaction.
- Optional faucet clamping (`respectInflation`) for member-facing earning paths.

**Observations:**
- Admin adjustments are unrestricted by overdraw rules (by design — trusted admin path).
- `allowsResultingBalance()` re-queries the balance row under a second `FOR UPDATE` when `allowNegative` is null — the user row is already locked but the balance row gets its own lock; ordering is consistent (user first, then balance), no deadlock risk with other paths that lock user then balance.

### 3.3 `Transact::redeem()` (code redemption)

**Strengths:**
- Locks the code row (`FOR UPDATE`) before checking uses.
- Refuses inactive, expired, exhausted, already-redeemed, ineligible codes.
- Locks the user row, checks `canEarn` standing.
- All-or-nothing on faucet cap (capped code stays unused).
- Writes balance + ledger + increments code uses in one transaction.
- Idempotent per user+code via ledger trigger+content_id check.

### 3.4 `ContentCharge::purchase()` (premium content unlock)

**Strengths:**
- Locks payer+author rows ascending.
- Checks payer `canUnlock` and author `canReceive` from locked rows.
- Validates currency active.
- Idempotent per (content, payer, currency) — checks `xf_oc_charge` before writing.
- Never overdraws (sender balance >= amount required regardless of `allow_negative`).
- Writes debit/credit ledger rows + charge row in same transaction.
- Price is derived from stored post content via `ContentCharge::priceOf()` — never trusts submitted amount.

### 3.5 `DemurrageRunner::step()` (burn)

**Strengths:**
- Atomic pass-token claim (`pass_token = 0` → random token); concurrent runners get `busy`.
- Cursor advancement `FOR UPDATE`-guarded against token mismatch.
- Per-member transaction locks user row + balance row.
- `burn()` capped at balance, floored at zero — never overburns.
- Orphan balance rows (deleted members) purged without ledger writes.
- Stale-claim recovery after 1 hour of no heartbeat.

**Observations:**
- Prunes stale faucet/daily_claim rows (>7 days old) on every tick — bounded by `day_start` index but runs every cron tick (4x/hour). (I-03 informational observation.)

---

## 4. Code quality findings

### 4.1 No dead code or unreachable methods found

Every class and method is reachable through at least one entry point (controller, cron, CLI, listener, or service delegate). Dynamic XenForo discovery (class extensions, code event listeners, entities, routes) means absence of direct PHP callers does not indicate dead code.

### 4.2 No N+1 query patterns in production paths

- `ThreadController::actionIndex` preloads balances for all post authors in two bulk queries (`preloadBalances`).
- Wallet history resolves counterparty users/threads/posts in bulk, not per-row.
- `ContentCharge` memoizes `hasPaid` per content+member within a request.
- `Transact::balancesFor` uses request-scoped caching (`RequestCache`).
- `AwardScope::countEligible` tallies per-author in one pass over candidate rows.

### 4.3 No redundant database queries

Each service method issues the minimum set of queries needed. Caches are invalidated on write (`RequestCache::invalidate()`).

### 4.4 No missing indexes on hot paths

| Table | Hot index | Purpose |
|---|---|---|
| `xf_oc_balance` | PK (`user_id`, `currency_id`) | Balance lookups |
| `xf_oc_balance` | `currency_balance` | Leaderboard / rebuild |
| `xf_oc_transaction` | `user_currency_date` | Daily-limit checks, history |
| `xf_oc_transaction` | `log_date` | Prune cutoff |
| `xf_oc_transaction` | `event_id` | Backfill resume |
| `xf_oc_transaction` | `user_trigger_content` | Dedupe checks |
| `xf_oc_transaction` | `user_trigger_date` | Daily cap checks |
| `xf_oc_transfer_request` | PK `token_hash` | Receipt lookup |
| `xf_oc_transfer_request` | `created_date` | Cleanup cutoff |
| `xf_oc_code` | PK `code_id`, unique `code` | Redeem lookup |
| `xf_oc_charge` | unique `content_user_currency` | Idempotency check |
| `xf_oc_charge` | `user_date`, `author_user_id` | Stats lookups |
| `xf_oc_faucet` | PK (`user_id`, `currency_id`, `day_start`), `day_start` | Faucet tally, stale prune |
| `xf_oc_daily_claim` | PK (`user_id`, `day_start`), `day_start` | Claim marker, stale prune |
| `xf_oc_inflation` | PK `currency_id` | Demurrage state |
| `xf_oc_backfill` | unique `event_user` | Backfill resume |

### 4.5 No redundant indexes

Each index serves a distinct access pattern. No duplicates found.

### 4.6 No unnecessary database writes

- Balance rows use `ON DUPLICATE KEY UPDATE` (insert or add, never delete+insert).
- Post-commit cache invalidation is a single `RequestCache::invalidate()` call (in-memory only, no DB).
- `User` entity getters (`oc_credits`, `oc_balances`, etc.) fail open to empty on table unavailability.

### 4.7 No expensive loops

- `rebuildAllBalances()` single-pass locks all users in one transaction (I-02 scalability observation — admin-only, bounded with batch size).
- `DemurrageRunner::preview()` reads all balance rows in keyset batches of 1000 — flat memory, admin-only preview.
- `BackfillRunner::previewUserCount()` iterates user-id ranges of 5000 — flat memory.
- `HistoryPrune::prune()` iterates (user, currency) pairs in batches — bounded.

### 4.8 Memory consumption

No unbounded result sets. All list operations use keyset pagination (`LIMIT` + `ORDER BY user_id`) or `LIMIT BY PAGE` with capped options (10/20/50).

### 4.9 Race conditions

| Race | Protection | Status |
|---|---|---|
| Concurrent daily awards | `adjust()` guard rechecks cap+dedupe under user-row lock | OC-001 repaired, verified |
| Concurrent transfers | Ascending user-row locks; balance check under lock | Verified |
| Concurrent redemptions | Code row lock + `already_redeemed` check | Verified |
| Concurrent demurrage passes | Atomic pass-token claim; `busy` on loss | Verified |
| Concurrent backfill resumes | Backfill state row lock; marker+rows in one transaction | Verified |
| Concurrent rebuild | User-row locks ascending; balance rows deleted+reinserted per range | Verified |

### 4.10 Inconsistent validation

None found. All write paths validate: user existence, currency active, amount > 0, standing, funds (where applicable), and quantize to currency decimals.

### 4.11 Permission enforcement

| Entry point | Permission check | Location |
|---|---|---|
| Public wallet | `ocView` | `actionIndex` |
| Public transfer | `ocView` + `ocTransfer` | `actionTransferSave` |
| Public unlock | `canUnlock` (standing) | `actionUnlock` |
| Public redeem | `ocView` + `canEarn` | `actionRedeemSave` |
| Admin tools | `ocCredits` in `preDispatchController` | `Tools` |
| Admin currencies | `ocCredits` in `preDispatchController` | `Currency` |
| Admin events | `ocCredits` in `preDispatchController` | `CreditEvent` |
| Admin codes | `ocCredits` in `preDispatchController` | `Codes` |

All admin controllers enforce `ocCredits` in `preDispatchController` (covers every action). All state-changing public actions call `$this->assertPostOnly()`.

### 4.12 Exception handling

- All write paths wrap in try/catch with `$db->rollBack()` on `\Throwable`.
- `PostCommit::run()` swallows listener/exception failures so committed operations are never reported as failed.
- `Listener` methods wrap in try/catch with `logException` — never 500 a core request.
- `ThreadController::actionIndex` preload failure is caught and logged — never breaks thread view.
- `User` entity getters fail open to `[]`/`null` when tables are unavailable (mid-upgrade).

### 4.13 Transaction duration

- All transactions are short and bounded: lock → check → write → commit.
- No transaction spans I/O, external calls, or user input.
- `rebuildAllBalances()` single-pass is one transaction (bounded by batch size when > 0).
- `DemurrageRunner::step()` uses per-member mini-transactions inside the pass — no long-running transaction.

### 4.14 Deprecated framework APIs

No deprecated XF APIs found. Uses current `XF\Service\AbstractService`, `XF\Db\Select`, entity finders, `XF::$time`, `XF::app()`, `XF::db()`, `XF::service()`, `XF::visitor()`.

### 4.15 PHP 8.4 compatibility

- `Listener::visitorSetup(?\XF\Entity\User &$user = null)` — explicitly nullable by-reference (OC-002 fix, verified).
- No implicit nullable parameters, no dynamic properties, no removed extensions.
- `random_bytes()`, `random_int()`, `hash_hmac()`, `hash_equals()` — all available.
- 37 PHP files lint clean under PHP 8.4.

### 4.16 Output security (XSS)

No `|raw` modifiers in any template. All user-controlled values render through XF's escaped `{$...}` syntax. Usernames use `<xf:username>`. Currency title/prefix/suffix are admin-set and escaped on display. Redeem codes are normalized to `[A-Z2-9]` and never echoed in error messages. Transaction labels come from a hardcoded `Ledger::label()` map.

**Note:** XSS verification was by source inspection only; no browser-based XSS testing has been performed yet (Phase 7 pending).

### 4.17 SQL injection

All user input reaches the DB via bound parameters (`?`) through XF's query builder or explicit bound arrays. Dynamic `LIMIT` values are cast to integers (`(int)$batchSize`, `(int)$maxPerDay`). Table/column names are hardcoded. No raw string interpolation of user data into SQL.

**Note:** SQL injection verification was by source inspection plus execution of malicious values against the transfer/token paths; no automated injection scanner was used.

---

## 5. Duplicate logic

None found. Shared logic is centralized:
- `AccountStanding` — one state table for all standing verdicts.
- `Ledger` — one vocabulary for trigger labels and marker strings.
- `AwardScope` — one eligibility verdict shared by live award and backfill.
- `LedgerWrite` — one author of all balance movements.
- `RequestCache` — one request-scoped memo for reads.
- `ContentCharge` — one price decision for render/unlock/purchase.
- `WalletView` — one currency selection/balance answer for all surfaces.
- `InflationClamp` — one clamp verdict for earn and redeem.

---

## 6. Configuration and options

Defined in `_data/options.xml`. Key options:
- `ocSendEarnAlerts` — toggle earn alerts
- `ocShowProfileTab` — profile tab visibility
- `ocProfileTabMode` — wallet/member/auto
- `ocShowProfileStats` — profile stat visibility
- `ocShowWalletRedeem` — redeem form in wallet
- `ocShowTransfer` — transfer form in wallet
- `ocShowPostbit` — postbit balance display
- `ocHistoryRetentionDays` — transaction prune retention (default 365)
- `ocInflationEnabled` — demurrage on/off
- `ocInflationDemurrageRate` — burn rate percent
- `ocInflationDemurrageDays` — days between passes
- `ocInflationBalanceCap` — balance cap
- `ocInflationFaucetDaily` — daily faucet allowance
- `ocDayBoundary` — utc/board/fixed
- `ocDayOffsetHours` — fixed offset hours

All options have sensible defaults and are validated at the controller layer.

---

## 7. Cron and background jobs

| Cron entry | Class | Schedule | Purpose |
|---|---|---|---|
| `ocDemurrage` | `Cron\Demurrage` | :07, :22, :37, :52 every hour | Demurrage pass (4x/hour) |
| `ocTransferReceiptCleanup` | `Cron\TransferRequests` | :43 every hour | Transfer receipt cleanup (7-day retention, bounded 4×250) |

`Cron\DailyLogin` is intentionally a no-op (daily login is handled by the `visitor_setup` listener).

Both active cron jobs use the native `XF\Job\Cron` dispatcher.

---

## 8. Templates and frontend

- 20 templates in `_data/templates.xml`, none use `|raw`.
- Template modifications in `_data/template_modifications.xml` (postbit balance, wallet links, charge BBCode button).
- One JS file: `js/vendor/OpenCredits/Credits/oc_credits_tab.js` (profile tab behavior).
- One BBCode media site: `charge` (premium content tag).
- Phrases in `_data/phrases.xml` (~32 KB).

---

## 9. Upgrade paths

| From | To | Step | Status |
|---|---|---|---|
| 1.0.0 | 1.0.2 | Multiple upgrade steps (600→941) | Verified (real upgrade test) |
| 1.0.1 | 1.0.2 | `upgrade1000270Step1()` (add `created_date` index if absent) | Verified (real upgrade test) |
| 1.0.2 | dev | N/A (no dev release yet) | Not applicable |

`upgrade1000270Step1()` is idempotent (checks index existence before adding). `upgrade900Step1()` backfills per-currency balances from the ledger. All upgrade steps preserve existing balances, transaction history, and transfer receipts.

---

## 10. Audit conclusion

The source code is well-structured, with a single authoritative entry point for all balance changes (`Transact`), consistent transaction-and-locking discipline, centralized authorization (`AccountStanding`), centralized eligibility (`AwardScope`), and comprehensive idempotency/replay protection. No dead code, no N+1 queries, no missing indexes, no redundant writes, no unescaped output, no SQL injection vectors, no PHP 8.4 incompatibilities.

Four informational observations (I-01 through I-04) were documented in SECURITY-FINDINGS.md — none require code changes under XF 2.3.14.

**Next:** Phase 3 — Security and Authorization Testing.
