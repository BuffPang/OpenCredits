# OpenCredits — Final Local Repair & Release Verification

## Executive summary

**Final release: OpenCredits 1.0.2 (version ID 1000270).** Verified locally on XenForo 2.3.14, PHP 8.4.28 and MariaDB 11.8.9. This continues commit `20e7213`, preserving base `059bac4`, OC-001/OC-002 repair commit `42e5497`, and all previous releases. No external repository was contacted, no environment dependency was reinstalled and no XenForo core file was modified.

This conservative pass fixes receipt retention and completed-transfer retry ordering. A version increment is necessary to migrate an already installed 1.0.1 schema safely. Existing branding, author `techwiz18`, add-on ID `OpenCredits/Credits`, namespaces, directory layout, templates, routes, permissions, features and previous repairs remain. Only one supported cleanup cron and its title phrase are added.

**Built and independently verified install ZIP:**
`/home/user/opencredits/working/releases/OpenCredits-Credits-1.0.2-REPAIRED.zip`

SHA-256:
```
99def7793ffdf153198879e7c4adce3a9b28797c9e7506054a894cf79e8c21c7
```

The ZIP has 67 real files and 66 valid manifest hashes. Original/prior releases are unchanged. The archive was extracted into a new temporary directory and every extracted file compared with release source. A separately built archive is byte-identical. The ZIP was installed and upgraded on the disposable board before the final regression run. This is not a claim of universal security or complete coverage of every supported platform.

## Findings and fixes

### OC-006: successful transfer receipts retained indefinitely — fixed

New `Service/TransferReceiptCleanup.php` and `Cron/TransferRequests.php` implement cleanup via XenForo's registered cron `ocTransferReceiptCleanup`, active hourly at minute **43**.

**Policy:** delete only when `created_date < current_time - 604800` (strictly older than seven days). Tokens are sender-bound, signed and valid for at most 86400 seconds after reservation time. Thus the retention period provides six additional days of safety margin. Receipts exactly at the threshold remain until a later run. Expired receipts within the seven-day retention window also remain. This assumes a normally progressing server clock; a major backwards clock reset requires operational review, not relaxing token validation.

Each invocation processes at most **four batches of 250 candidates**, at most **1,000 receipt deletions**. Batch sizes/counts are clamped even for direct callers. Candidate selection uses the new `created_date` index and is non-locking. Each deletion uses an exact primary key and rechecks the age predicate; no user, balance, ledger or currency row is locked or changed by cleanup. There is no long range-delete transaction. This avoids age-range/gap locks on new receipt inserts. Cleanup is repeatable, interruption-safe and safe when another cleaner already deleted a selected row. Large backlogs drain across runs; no unbounded catch-up loop was added.

Testing covered retained live receipts, one-hour-old receipts, expired-but-retained receipts, the exact cutoff, seven older candidates over multiple small batches, a 1001-row backlog proving the production 1000-row limit, repeated runs, the actual native `XF\Job\Cron` dispatcher, and cleanup while an independent transfer connection held its new receipt uncommitted. EXPLAIN confirmed `key=created_date`, access type `range`. These are functional/concurrency tests, not a production-scale throughput benchmark.

### OC-007: completed retries rejected by later account/currency changes — fixed

`Transact::transfer()` now:

1. Validates a provided token, sender binding and expiry before beginning a transaction.
2. Locks sender/recipient user rows in ascending ID order, as before.
3. Reads currency metadata to normalize amount, **without** treating inactive status as a rejection yet.
4. Performs the locking receipt lookup. Sender, recipient, currency and normalized amount must match. An exact completed request returns true with no second reservation, debit, credit, ledger row, event or notification. Changed parameters return false. The rollback in this read-only retry branch only releases the *new lookup transaction*; it does not attempt to undo the original committed transfer.
5. Only when there is no completed receipt, enforces account standing, active currency, member-visible currency and available funds, reserves the token, writes both ledger/balance legs and commits them atomically.

The public controller also had early currency/standing rejection, so fixing only the service was insufficient. It now validates the token early, resolves the currency without an active-only view filter and delegates new-transfer standing/visibility checks to the locked service path. A backwards-compatible sixth argument, `requireVisible`, is true for public requests and false by default for trusted callers. This preserves the old rule that a new public transfer cannot select a hidden currency while allowing recognition of a completed request after hiding/deactivation.

Tests verified recipient ban, sender ban at service level, currency deactivation/hiding, changed amount/recipient/currency, wrong sender, expired/malformed tokens, insufficient funds with no committed receipt, funding followed by successful retry of the same request/token, and duplicate retries without financial changes. Both public form modes were exercised through real controller action methods with actual permission and flood checks. Direct controller tests advance the test clock between retries to satisfy the existing flood interval.

## Entry-point review and security boundaries

- `credits_index` (wallet) and `credits_member` (profile-tab) both POST to `credits/transfer-save` and include the existing hidden `oc_transfer_token`. These templates and the JS asset are byte-identical to 1.0.1.
- Both forms use the same reviewed `actionTransferSave()` and tokenized service call. The POST-only assertion, logged-in view/transfer permissions, XenForo CSRF form/middleware mechanism and flood check remain. Tokenless public calls are rejected.
- The hidden token is generated at rendering, not regenerated by the submission handler. Retrying the same serialized form/input reuses its token; error responses do not replace it. A deliberate page/form reload produces a new request token and is a separate intended request. The add-on's tab JavaScript does not manufacture or rotate transfer tokens.
- The older `credits/transfer` action only redirects to the wallet; it does not write money. The public `credits` route and action naming are unchanged.
- Source search found no other runtime caller of `Transact::transfer()` inside this add-on. The service remains a trusted integration API: callers intentionally omitting the optional fifth token retain legacy non-idempotent behavior; callers outside this local add-on were not available for inspection. Tests explicitly use both trusted and tokenized APIs.
- Flood control still applies to HTTP/action requests, including duplicate submissions. A rapid retry can temporarily receive a flood rejection without changing money; retry the **same** token after the interval. Expired tokens fail closed, even if once successful. Do not automatically generate a replacement token to resolve an unknown outcome.

## Database changes and upgrade compatibility

`Setup::upgrade1000270Step1()` adds the ordinary `created_date` index only if absent. Fresh creation in `createTransferRequests()` includes the index. Running the migration twice was tested. The unique receipt primary key, fields and stored receipt format are unchanged. Native release import registers the cron and title phrase. There are no balance rewrites, receipt truncations or option/permission resets in the migration.

Two **real upgrade paths**, each seeded before overlaying the new release and invoking `xf:addon-upgrade`, passed:

- Previous repaired **1.0.0 → 1.0.2**: the existing 1000170 step first creates receipt storage, then the new index step runs safely.
- Existing **1.0.1 → 1.0.2**: the existing successful receipt survives and the new index is added.

Before/after hashes and row counts compare every pre-existing `xf_oc_*` table, all user primary mirrors, add-on option values and OpenCredits permission entries. Fixtures include financial history, balances, a custom secondary currency, a changed setting and a user-specific permission. All compared data was preserved, including the successful 1.0.1 receipt. The signed token issued before the 1.0.1 upgrade was also retried successfully afterwards, with the full data comparison proving no repeated financial write. Uninstall/clean-install/reinstall were additional isolated lifecycle tests, **not substitutes for these upgrades**. Source overlays in the harness replace only the disposable add-on directory, so old-version tests do not accidentally retain newer PHP files.

## Transaction handling and previous repairs

OC-001's locked dedupe/daily-cap guard and OC-002's nullable by-reference listener signature are unchanged. The original award race was reproduced again with independent workers: original service produces ledger=2/delta=2, repaired service ledger=1/delta=1. A separate daily-cap race without a dedupe key also passes. Actual registered `visitor_setup` dispatch for null and user passes on PHP 8.4.

Post-COMMIT protection introduced in 1.0.1 remains unchanged. The transfer's financial try/catch ends at COMMIT; notification/event/cache work is guarded outside it. Completed receipt retries return before these side effects. The regression suite again injects transaction, before-COMMIT, post-COMMIT, event and notification faults and independently checks money and receipt state. Committed operations retain caller-visible success when notification/event handling fails; failed pre-commit work leaves no committed money or token reservation. Notifications remain best effort, with no durable outbox.

## Exact commands and final results

Run from `/home/user/opencredits/working` using the existing runtime configured by `tests/env.sh`:

```bash
bash tests/final-lifecycle.sh > Audit/final-local/lifecycle.log 2>&1
bash tests/run-final-local.sh
```

The executable index check is:
```bash
source tests/env.sh
"$OC_PHP" tests/cleanup-index.php > Audit/final-local/cleanup-index.log 2>&1
python3 tests/verify-release.py > Audit/final-local/package.log
python3 tests/build-release.py /tmp/oc-independent-release.zip
cmp releases/OpenCredits-Credits-1.0.2-REPAIRED.zip /tmp/oc-independent-release.zip
```

`run-final-local.sh` invokes the following real scripts/commands, storing each result under `Audit/final-local/`:

| Verification | Result | Evidence |
|---|---|---|
| Existing functional/accounting suite | PASS, 16 checks | functional.log |
| Previous idempotency and transaction fault suite | PASS, 81 assertions, including four independent same-token workers | followup.log |
| New cleanup/retry/accounting suite | PASS, 67 assertions, including held-transfer worker | final-local.log |
| Wallet/profile direct controller actions, permission/flood/POST checks | PASS, 19 assertions | transfer-controller.log |
| Actual XF cron job dispatch and rescheduling | PASS, 3 assertions | cron-job.log |
| Existing concurrency scenarios | PASS, all five | concurrency.log |
| Original/repaired award race | PASS; original failure is intentional reproduction | oc001-before.log, oc001-after.log, reproduction.log |
| Registered PHP 8.4 listener dispatch | PASS | listener-compatibility.log |
| Both server-rendered forms: token and CSRF field | PASS | form-render.log |
| PHP syntax, JSON validation, class lint, template compilation, rebuild | PASS: 37 PHP files, 1237 templates | static.log |
| All-account/all-currency balance, snapshot, ledger and mirror reconciliation; transfer conservation | PASS | reconciliation.log |
| True upgrades with preservation, repeated migration, uninstall, clean install, reinstall | PASS | lifecycle.log |
| Indexed cleanup lookup | PASS, actual EXPLAIN | cleanup-index.log |
| Archive extraction/source/manifest/structure/identity checks | PASS, 67 files / 66 hashes | package.log |
| Independently rebuilt archive bytes | PASS, cmp identical | reproducible.log |
| Previous-fix and source-diff preservation | PASS | diff-review.log |

Static commands include `find upload -name '*.php' ... php -l`, `xf-addon:validate-json OpenCredits/Credits`, **`xf-dev:class-lint` with no positional argument**, `xf-dev:recompile-templates` and `oc-credits:rebuild`. The full shell invocation is preserved in `tests/run-final-local.sh`. Native cron creation and release export/build logs are `cron-authoring.log` and `native-build.log`; generated XML was produced by XenForo tooling, not hand-edited.

### Harness corrections, not hidden successes

A first upgrade fixture omitted required `permission_value_int`; fixed and both upgrade paths rerun. XenForo's default CLI exception renderer could return exit status zero for uncaught test errors, so the disposable bootstrap now installs a test-only nonzero exception handler. A floating-point exact-equality assertion was replaced with the same decimal tolerance used by the existing accounting tests. Cleanup tests now drain their own obsolete timestamp fixtures before exact batch-count assertions, making repeated runs independent. The initial class-lint command used an unsupported positional argument; corrected to the documented argument-free command and rerun. Final authoritative logs listed above contain the completed verification; early ad-hoc logs are not substitutes for those results.

## Modified files

Runtime changes relative to `20e7213`:

- `upload/src/addons/OpenCredits/Credits/Pub/Controller/Credits.php`
- `upload/src/addons/OpenCredits/Credits/Service/Transact.php`
- `upload/src/addons/OpenCredits/Credits/Service/TransferReceiptCleanup.php` (new)
- `upload/src/addons/OpenCredits/Credits/Cron/TransferRequests.php` (new)
- `upload/src/addons/OpenCredits/Credits/Setup.php`
- `upload/src/addons/OpenCredits/Credits/addon.json`
- Native-generated `_data/cron.xml`, `_data/phrases.xml` and `hashes.json` in the same add-on directory.

Tests, current documentation, raw evidence, checksums and package inventories are also updated. Exact complete added/modified-file inventory: `Audit/final-local/CHANGED-FILES.txt`. Original templates, JS, routes, permissions, existing listener code and the previous post-commit helper modules were checked unchanged.

## Upgrade instructions

1. Back up the board files and database. Use staging before production.
2. Use **1.0.2**, not a relabelled 1.0.1, so XenForo applies the schema migration.
3. Extract `OpenCredits-Credits-1.0.2-REPAIRED.zip` and merge its `upload/` contents into the forum root using the normal XenForo procedure; do not uninstall the existing add-on.
4. Upgrade OpenCredits in the ACP or run the existing PHP CLI: `php cmd.php xf:addon-upgrade OpenCredits/Credits`.
5. Verify `xf_oc_transfer_request` retains its primary key and now has `created_date` index; confirm the active `ocTransferReceiptCleanup` cron entry, hourly at :43. Normal XenForo cron execution requires its usual traffic/job runner.
6. Existing receipts and money stay intact. Old form tokens remain valid until their normal expiry (provided the existing signing salt is unchanged). Cleanup only removes receipts older than seven days. For a large pre-existing backlog, let bounded hourly runs drain it; do not truncate the table.

Do not copy tests, reference packages, reports, logs or development output into a live forum. The install ZIP excludes these. Do not leave a partial `_output` override on a development board during release-XML lifecycle tests.

## Remaining limitations

- Browser JavaScript interaction and complete HTTP dispatch/CSRF middleware were not browser-tested in this final pass. Direct controller action tests are explicitly distinguished from full HTTP tests; both rendered forms retain the real CSRF field and the existing middleware path is unchanged.
- No real network-loss-at-COMMIT, crash/recovery, forced deadlock/retry or long load/soak test. A lost COMMIT acknowledgement can remain an unknown outcome; retry the same still-valid token rather than minting a new one.
- No PHP 8.2/8.3, MySQL, Apache or other XF version verification. Actual tested versions are given above and recorded by the database-backed reconciliation script.
- No deferred outermost-transaction notifications or durable outbox. Existing nested-transaction/savepoint semantics remain; financial writes belong to their outer transaction. Notification errors do not reverse committed money.
- Completed retries use current currency precision to normalize submitted amount; changing precision or deleting/renaming destination entities is outside the tested ban/deactivation scenarios. Rapid public retries can still be flood-limited as required by the preserved security control.
- Cleanup throughput is bounded, not promised to outrun every traffic level; an extremely large backlog or disabled cron can leave old rows longer, never shorten the safety window. No production-scale benchmark or clock-rollback recovery test was performed.
- Earlier partial coverage of some admin/backfill/demurrage/edge-state paths remains partial. No independent external auditor or separately delegated agent is claimed.

Historical 1.0.1 report: `Audit/FOLLOW-UP-1.0.1.md`. Previous packages and Git commits remain recoverable locally. Exact final commit is supplied with delivery and can be obtained from `git rev-parse HEAD` in the repository.
