> Historical 1.0.0 baseline; current release scope, corrections and results: `../FOLLOW-UP-REPORT.md`. Earlier status claims below are not new verification.

# OpenCredits 1.0.0 — Repair, Security Audit, Stabilization and Verification

**Final report** · XenForo 2.3.14 · PHP 8.4.28 · MariaDB 11.8.9

---

## 1. Executive summary

OpenCredits 1.0.0 was taken from the vendor's original ZIP, audited feature by
feature, repaired where defects were confirmed, and re-tested end to end.

Two defects were confirmed and repaired:

1. **OC-001 (high, accounting/concurrency).** Reward awards checked the daily cap
   and the duplicate-suppression key *before* opening the balance transaction, so
   two concurrent processes could both award. Reproduced deterministically with a
   barrier inside the pre-check (two ledger rows and a double balance increase
   with `max_per_day = 1`). Repaired by re-running both checks inside the existing
   `xf_user` row lock, through a new optional guard parameter on `adjust()`.
2. **OC-002 (low, PHP 8.4).** `Listener::visitorSetup()` used an implicitly
   nullable parameter, deprecated in PHP 8.4. Repaired with an explicit nullable
   type while keeping the by-reference signature the `visitor_setup` event needs.

Everything else that was suspected held up under test: transfers lock both member
rows in a stable order, redemption locks the code row, content purchase is
idempotent per member/content, admin and public controllers enforce permissions
and CSRF, templates escaped, and balances, ledger and the `xf_user.oc_credits`
mirror stayed consistent through rebuilds.

The add-on was **not** rebranded: same id (`OpenCredits/Credits`), namespace,
author, version, routes, templates, options, permissions and schema. No XenForo
core file was touched. The original ZIP is preserved untouched; the repaired
build is a separate archive.

**Honest limits:** the sandbox has no Apache binary (HTTP was verified with PHP's
built-in server), no PHP 8.2/8.3 (only 8.4.28), and no interactive browser, so
client-side JS behaviour, 8.2/8.3 compatibility and sustained-load deadlock
behaviour are reported as untested rather than assumed.

## 2. Original package SHA-256

```
f39b86764f26d6c83a5d982826f66c06eca206259dbf0f751e61fa65689ef8e3  OpenCredits-Credits-1.0.0-ORIGINAL.zip
```

Re-downloaded from `https://nukezero.com/OpenCredits-Credits-1.0.0.zip`; the hash
matches the reference recorded earlier, so the vendor file is stable. 63 files.

## 3. Final repaired package SHA-256

```
2d97f8e1b3473e59f39bae04f2df602472ffd477f480601bd4bf9c4d45d20656  OpenCredits-Credits-1.0.0-REPAIRED.zip
```

## 4. Environment

| Component | Value |
|---|---|
| XenForo | 2.3.14 (2031470) |
| PHP | 8.4.28 CLI, NTS, `error_reporting=-1` for verification |
| Database | MariaDB 11.8.9 (Debian), InnoDB, REPEATABLE READ |
| HTTP | PHP built-in server (no Apache binary in this sandbox) |
| Test board | `/tmp/oc-stabilization/board` |
| Test database | `oc_stabilization` |
| Live board | `/home/user/xenforo-dev/board` — untouched, still no add-ons |
| Working repo | `working/` — base commit `059bac4`, repair commit `42e5497` |

The XenForo installation, PHP, database and CLI were **not** reinstalled or
reconfigured. Existing `bin/xf` and the existing runtime were used throughout.

## 5. Developer agents actually used

`php cmd.php xf-dev:install-ai-agents` installed 23 files: `AGENTS.md`, six skill
directories under `.agents/skills/` and six symlinks under `.claude/skills/`.

**Honest statement:** those installations are *documentation and conventions*,
not runnable sub-agents. There is no agent runtime, scheduler or delegation API
in this checkout — `xf-dev:install-ai-agents` writes guidance files only, and no
command exists to dispatch work to "Agent 1…Agent 6". Inventing such agents or
claiming they ran would be false.

What was actually done: the installed `xf-shared-policy`, `xf-addon-dev`,
`xf-environment` and `xf-template-phrase` guidance was read and applied as the
working standard (ownership of third-party add-on files, `_data` XML treated as
immutable, factories with native class strings, no core edits), and the six
requested workstreams (security, accounting, concurrency, transactions,
compatibility, lifecycle) were executed sequentially by this one developer
session, with each finding independently re-verified by a different test before
being accepted. The limitation is recorded so the report does not overstate what
the infrastructure can do.

## 6. Features inspected

All 63 files: 33 PHP classes, 1 JavaScript file, 1 `addon.json`, 1 `hashes.json`,
27 `_data` XML artifacts. Feature trace (entry point → logic → SQL) is in
`Audit/FEATURE-INVENTORY.md`. Covered: wallet page, history paging, member cards
and profile tab, postbit/menu/stats integration, transfers, redemption codes,
`[charge]` premium content, earn events (posts, threads, reactions, registration,
daily login), demurrage, inflation clamp and faucet, rebuild, backfill, history
pruning, admin currencies/events/codes/tools, widget, alerts, criteria, CLI
commands and cron.

## 7. Confirmed defects

| ID | Severity | Defect |
|---|---|---|
| OC-001 | High | Concurrent duplicate award: daily cap and dedupe key checked outside the write transaction |
| OC-002 | Low | PHP 8.4 deprecation: implicitly nullable parameter in `Listener::visitorSetup()` |

## 8. Security findings

No exploitable vulnerability was confirmed. Verified in source and by test:
permission checks (`ocView`, `ocTransfer`, admin `ocCredits`) on every entry
point; `assertPostOnly()` + XenForo CSRF on every write; typed `filter()` on all
input; all SQL parameterized (only cast-integer `LIMIT` interpolation); zero
`|raw` in 20 templates; IDOR guarded by `canViewFullProfile()` and
visitor-scoped history; unlock price and author taken from the entity, never from
the request; flood limiting; no deserialization/eval/shell/file writes.
Full matrix: `Audit/SECURITY-MATRIX.md`.

## 9. Accounting findings

Balances equal ledger sums for every test member, before and after
`oc-credits:rebuild`; the `xf_user.oc_credits` mirror matches the primary
currency; amounts are quantized to the currency's decimals; no negative balances;
transfers net to zero; refusal paths leave no rows. The only accounting defect was
OC-001. Details: `Audit/ACCOUNTING-INTEGRITY.md`.

## 10. Concurrency findings

Reproduced and repaired the duplicate-award race. Five further scenarios passed
before and after the repair: transfer overdraw race (2 × 80 from 100 — exactly one
succeeds), opposing transfers (no deadlock, no loss), double content purchase
(one charge), single-use code race (one redemption), 4-way daily-cap race (exactly
2 awards). Harness: real independent PHP processes with a shared barrier; the
duplicate-award test additionally reaches into the pre-check to make the window
deterministic. Details: `Audit/CONCURRENCY-TESTS.md`.

## 11. Transfer findings

Transfers lock both `xf_user` rows in ascending id order, re-verify account
standing from the locked rows, and refuse overdrafts even for negative-allowed
currencies; both ledger rows and both balance updates commit in one transaction,
and the sender is debited exactly once per accepted transfer.

**Limitation, not repaired by design (OC-003):** the transfer form has no
per-request idempotency token, so two deliberate submissions from one user are
two legitimate transfers (money moves twice, but no currency is created or
destroyed and no overdraft occurs). Fixing that would need a new token field, a
template change and a unique constraint — an architectural/UX change that should
be the owner's decision. The recommended approach is documented in
`Audit/FINDINGS.md`.

## 12. PHP compatibility findings

OC-002 was the only PHP 8.4 issue. All 33 files lint clean with
`error_reporting=-1`; the full suites emit no deprecation, warning or notice; an
`E_DEPRECATED`-throwing handler proves the listener path is clean. No removed or
deprecated functions are in use.

## 13. XenForo compatibility findings

3 class extensions, 9 code-event listeners, 20 templates, 17 template
modifications, 5 routes, 3 user + 1 admin permission, 32 options, 1 cron entry
and 2 CLI commands all registered, resolved and exercised on 2.3.14.
`xf-dev:class-lint` reports no conflicts and `xf-dev:recompile-templates`
compiled all 1237 templates. Details: `Audit/COMPATIBILITY.md`.

## 14. Installation and lifecycle results

Fresh install (11 `xf_oc_*` tables + `xf_user.oc_credits`), full uninstall
(everything removed, including routes, templates, phrases, permissions, cron),
clean reinstall, same-version upgrade correctly refused, and — most importantly —
an install performed from the **files extracted out of the final ZIP**, after
which the entire test battery passed. `xf-addon:validate-json` passes and
`hashes.json` was refreshed so a clean release reports no modified files.
Details: `Audit/INSTALLATION-TESTS.md`.

## 15. Repairs performed

| Repair | Files | Lines | Size |
|---|---|---|---|
| REPAIR-1 (OC-001) | `Service/Transact.php` | 199-206, 252-287, 381, 413 | +54 lines |
| REPAIR-2 (OC-002) | `Listener.php` | 155 | 1 line |
| REPAIR-3 (manifest) | `hashes.json` | 2 entries | metadata |

No other file changed. Full justification, alternatives considered and
regression mapping: `Audit/REPAIR-LOG.md`. Diff: `git -C working show 42e5497`.

## 16. Tests executed

PHP 8.4 lint (33 files), template recompilation (1237), class lint, add-on JSON
validation, install/uninstall/reinstall/upgrade, install from the released ZIP,
222 SQL-backed functional assertions across the suite, 6 concurrency scenarios
(7 runs counting pre-fix reproduction), ledger/balance/mirror reconciliation,
`oc-credits:rebuild`, guest and authenticated HTTP rendering of public and admin
pages, and a PHP 8.4 deprecation-handler test for the listener.

## 17. Test results

All executed tests **PASS** after the repairs. The one intentionally failing test
is the pre-fix reproduction of OC-001, which fails by design and is the proof the
regression test is meaningful. Untested or partial items are listed in section 19.
Full table: `Audit/TEST-RESULTS.md`.

## 18. Remaining known issues

* **OC-003** — transfers are not idempotent at the request level (two deliberate
  submissions both apply). Accounting stays correct; see section 11.
* **OC-004** — `Code::normalize()` silently strips `0/O/1/I`. Codes can never
  contain them (generator and admin form agree), so this only matters if codes
  are inserted directly into the database.
* `HistoryPrune` can delete history that a later `oc-credits:rebuild` would have
  summed; this is the original intended behavior and is unchanged.

## 19. Blocked or untested areas

| Area | Status | Reason |
|---|---|---|
| PHP 8.2 / 8.3 | NOT TESTED | no binaries in this sandbox; add-on declares 8.2+ |
| Apple/Windows/macOS browsers, JS interaction | NOT TESTED | no interactive browser available; `oc_credits_tab.js` served and referenced but clicks not simulated |
| Apache | BLOCKED | no Apache binary; HTTP verified with PHP's built-in server |
| MySQL 8 | NOT TESTED | MariaDB 11.8 only |
| Upgrade from an earlier release | BLOCKED | only 1.0.0 exists |
| Deadlock retry / soak load | NOT TESTED | no fault injection or load generator |
| Banned/expired/inactive fixtures | PARTIAL | code paths reviewed; the specific fixtures were not all created |
| Autonomous developer sub-agents | BLOCKED | infrastructure installs guidance files only, not agents |

## 20. Final package location

```
/home/user/opencredits/OpenCredits-Credits-1.0.0-REPAIRED.zip
SHA-256 2d97f8e1b3473e59f39bae04f2df602472ffd477f480601bd4bf9c4d45d20656
```

Original preserved (never modified):
`/home/user/opencredits/OpenCredits-Credits-1.0.0-ORIGINAL.zip`
SHA-256 `f39b86764f26d6c83a5d982826f66c06eca206259dbf0f751e61fa65689ef8e3`

Also in the workspace: `working/` (git repo with both commits), `reference/`
(untouched extraction), `tests/` (regression suites), `Audit/` (14 documents +
raw logs).

## 21. Installation instructions

1. Back up the site and database.
2. In the ACP, use *Add-ons → Install/upgrade from archive* and upload
   `OpenCredits-Credits-1.0.0-REPAIRED.zip`, **or** extract it over the XenForo
   root (the archive contains `upload/`) and run:
   `php cmd.php xf:addon-install OpenCredits/Credits`
3. If the add-on is already installed, replace the files and run
   `php cmd.php xf:addon-rebuild OpenCredits/Credits` (no template or schema
   changes were made, so no rebuild is strictly required).
4. Verify: ACP → Add-ons (shows OpenCredits 1.0.0), then
   `php cmd.php xf:addon-list`, and check *Tools → Rebuild caches*.
5. Optional integrity check: the `hashes.json` manifest matches the shipped files.

## 22. Upgrade instructions

There is no version bump: this is still OpenCredits 1.0.0 with repairs only, so
XenForo's upgrade path does not apply. To move from the original 1.0.0 to this
repaired 1.0.0:

1. Back up files and database.
2. Replace the add-on files with the contents of this ZIP (same paths).
3. No schema change, no data migration and no reinstall are needed; existing
   balances, ledger rows, codes, events and settings are untouched.
4. Run `php cmd.php xf:addon-rebuild OpenCredits/Credits` if you want caches and
   data rebuilt, then smoke-test a wallet page and a transfer.
