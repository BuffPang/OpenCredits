> Historical 1.0.1 report. Superseded by ../FOLLOW-UP-REPORT.md for the final local 1.0.2 release.

# OpenCredits — follow-up repair and verification

Date: 2026-12-07. Release: **1.0.1**. Add-on ID, namespace, author, routes, database prefix, design and features preserved. Base: `059bac4`; prior repairs: `42e5497`. This report supersedes initial claims only where explicitly stated below.

## Outcome

OC-001 and OC-002 are retained and independently re-exercised. OC-003 is repaired for member-facing transfers. OC-005 (post-commit exceptions incorrectly entering financial rollback/failure handling) is repaired for the examined money-operation side-effect paths. The package passed extraction, upgrade from the previous repaired 1.0.0, uninstall, clean installation, reinstallation and the regression suites on XenForo 2.3.14 / PHP 8.4.28 / MariaDB 11.8.9.

This is **not complete verification of every feature, failure mode or supported platform**. See limitations below. No production deployment or modification of XenForo core was performed. The original and prior repaired ZIPs are unchanged.

## Release

`OpenCredits-Credits-1.0.1-REPAIRED.zip`

SHA-256:
```
8035d0ee72e554dd959dc444a3a94f68afe4c04d42043d4d4f5a88e3f613911a
```

65 real files, 64 SHA-256 manifest entries. Every original package file remains. The two additional runtime files are `Service/TransferRequest.php` and `Service/PostCommit.php`. No tests, logs, credentials, audit documents or build configuration are included in the install ZIP. Version ID 1000170 provides a real upgrade path for the new receipt table; the identity is otherwise unchanged.

## Transfer request idempotency (OC-003)

- Each rendering obtains a 256-bit `random_bytes()` nonce, sender ID and expiry, signed with domain-separated HMAC-SHA-256 using XenForo's server-side global salt. Tokens live for 24 hours. Raw tokens and signing secrets are not persisted or logged.
- Both wallet and profile-tab transfer forms include `oc_transfer_token`. A noncached User getter produces the token. Both templates were edited via XenForo entities and exported with its native release tool, not hand-edited XML.
- The public POST controller requires a valid token. Existing POST/CSRF behavior, view/transfer permissions, flood check and account-standing checks remain in place.
- `transfer()` accepts an optional fifth token argument for backwards compatibility with trusted integrations. **Public requests cannot omit the token.** Integrations omitting it retain their previous non-idempotent semantics.
- A dedicated `xf_oc_transfer_request` table has a database primary/unique key on `token_hash` (SHA-256 of the entire token). Sender, recipient, currency and quantized amount are immutable receipt fields, not a user-editable note.
- Under the existing ascending member-row locks, a locking receipt read either recognizes an identical completed request, refuses a changed payload, or reserves the token. Reservation, balance updates, mirrored primary balance and both ledger legs commit together. A rejection or exception rolls them all back.
- Same-token retries return true without new ledger entries or repeated notifications. Distinct tokens represent intentional separate transfers. A failed attempt does not consume its token, so its amount/recipient can be corrected while still valid.
- Expired tokens fail closed, even if previously successful: reload the form rather than silently issuing a new transfer. A change of signing salt similarly invalidates forms. Another member cannot replay a sender-bound token.

Four workers synchronized at a common start barrier used four independent MariaDB connections. All received success for the same request, but SQL showed exactly **one debit and one credit**. This is one transfer, not four. Amount, ledger, balance and primary mirror assertions run after every scenario.

## Post-commit exceptions (OC-005)

Previously `adjust()`, `transfer()`, `redeem()` and `ContentCharge::purchase()` performed side effects after COMMIT while still inside a catch that called rollback and rethrew. `fireAdjustEvent()` already caught event errors, but its error logger could itself throw. Notifications/entity lookups/callbacks could also escape.

The financial try/catch now ends at COMMIT. Post-commit invalidation, events and transfer notifications are separately guarded by `PostCommit::run()`. Content-charge callbacks are guarded independently for both legs. Award alerts, demurrage callbacks and rebuild/prune cache clearing are protected. Event-error logging and backfill diagnostic logging cannot ordinarily escape into a financial failure response; logging failure has a minimal PHP error-log fallback. No rollback is attempted from these post-commit side-effect paths. Notification delivery is best effort, not guaranteed.

Controlled test-only DB proxies throw after a ledger insertion and immediately before COMMIT. All four money methods roll back and expose an exception; SQL independently confirms no amount/ledger change. Transfer token reservations also roll back. Test-only overrides throw at the first post-commit event boundary and notification boundary: the transfer still returns true and the committed SQL state is unchanged by retry. An actual XenForo `oc_credits_adjust` listener throws on both legs; dispatch is counted, the service returns success and both financial legs persist. Adjust/redeem event faults and content-charge callback faults likewise preserve success and accounting.

These are controlled application faults, **not** simulated server crashes, deadlocks or an actual lost COMMIT acknowledgement. See the full transaction inventory in `Audit/POST-COMMIT-REVIEW.md`.

## Independent verification of prior repairs

`tests/reproduce-oc001.sh` temporarily substitutes only the pristine original Transact service into the disposable board and restores it using a shell trap. Independent worker processes stop in the unlocked dedupe check before release. Original: ledger=2, balance delta=2 with max_per_day=1 (expected reproduction failure). Repaired: ledger=1, delta=1. The existing daily-cap race separately runs without a dedupe key, preventing dedupe from masking a cap failure. Sequential tests also verify a dedupe key with no daily cap. The guarded locking-read implementation and the PHP 8.4 nullable by-reference signature were not rewritten.

The PHP 8.4 compatibility test now explicitly requires a registered visitor_setup listener before actual null/user event dispatch. This avoids mistaking an empty event dispatch for compatibility coverage.

## Final verification and evidence

Authoritative current logs are under `Audit/followup/`:

| Area | Status | Evidence |
|---|---|---|
| Functional operations, ledger sums, mirror, precision | PASS, 16 checks | `functional.log` |
| Idempotency, four-worker race, faults and accounting | PASS, 81 assertions | `followup.log` |
| Existing five concurrency scenarios | PASS | `concurrency.log` |
| Original OC-001 reproduction, repaired behavior | PASS (original intentionally fails) | `oc001-before.log`, `oc001-after.log` |
| Actual PHP 8.4 listener dispatch | PASS | `listener-compatibility.log` |
| Wallet/profile forms: valid token and retained CSRF | PASS, server-side template rendering | `form-render.log` |
| Upgrade 1.0.0 → 1.0.1, uninstall/install/reinstall | PASS | `lifecycle.log` |
| Schema / persisted UI and event data | PASS: 12 tables, column, 9 listeners, 3 extensions, 5 routes, 20 templates; removed on uninstall | `lifecycle.log` |
| PHP lint, JSON validation, class lint, 1237 templates, rebuild | PASS | `static.log` |
| CRC, manifest, file coverage, exact source and preservation | PASS | `package.log` |
| Byte-identical rebuild from committed release artifacts | PASS | `reproducible.log` |

Native release XML was exported with XenForo tooling. Deterministic final packaging stores entries uncompressed, sorted, with fixed timestamps and permissions; this removes zip compressor/version and wall-clock variability. Source and exported artifacts are included, so packaging can be reproduced without distributing XenForo core.

### Harness/release issues encountered and resolved

The old functional suite's global nonnegative assertion included unrelated intentional admin-negative fixtures; it now examines its own four fixtures. Random redeem fixtures are normalized using the production normalizer, avoiding failures from stripped 0/1 characters. The suite now exits nonzero on failed assertions. A missing concurrency barrier directory caused an early failed attempt; the runner now creates it with mktemp.

Saving templates generated a *partial* `_output` directory on the disposable development board. Development-mode installation then imported only those files, omitting other add-on data. The partial output was moved aside, and lifecycle verification was strengthened to check persisted listeners, extensions, routes and templates, not merely tables. The final tests use release XML, with no partial `_output` override. XenForo's default builder omitted the external JS asset; `build.json` now declares it explicitly. Native build hashes come from the generated archive, not the old installed manifest. Final ZIP bytes and all 64 manifest entries were checked after these corrections.

## Documentation and repository

The repository now includes current and historical reports, all fourteen required audit documents (including the previously missing `SOURCE-VERIFICATION.md`), test scripts, setup and reproduction instructions, raw evidence and releases. `FILE-MANIFEST.txt` enumerates repository deliverables. `Audit/INITIAL-REPORT.md` and the earlier audit bodies are historical records, not new test claims. Current addenda point to this report. No database dumps, XenForo core, runtime config, credentials, sessions or raw request tokens are published.

Independent verification here means fresh reproductions and independent worker connections plus source/diff review in this session. The installed agent files provide guidance, not a delegation runtime; no separate reviewer agents or external auditor are claimed.

## Remaining limitations

- NOT TESTED: browser JavaScript interaction and full HTTP POST/controller/flood UX in this follow-up. Both templates are server-rendered and both public actions share the reviewed handler, but this does not prove browser behavior. Historical HTTP smoke tests are not represented as newly rerun tests.
- NOT TESTED: real connection loss during COMMIT, database crash/recovery, deadlock retry, long soak/load, notification transport failures, failing database logger infrastructure, PHP 8.2/8.3, MySQL 8 and Apache runtime. Only PHP 8.4.28 / MariaDB 11.8.9 / XF 2.3.14 was exercised here.
- Important: if the COMMIT acknowledgement itself is lost, the native adapter may not know whether the transaction committed. No code promises otherwise. Retrying the **same valid token** resolves the transfer without duplicate debit; do not generate a fresh token automatically. Unknown outcomes for non-idempotent adjustments remain an integration concern.
- Nested XenForo transactions are savepoints. Events/cache/alerts in a service called inside an outer transaction are not durably deferred to the outermost COMMIT. This pre-existing lifecycle constraint remains; durable notification delivery/deferred dispatch would require an agreed transaction-aware outbox or equivalent design. Financial writes still belong to the outer transaction.
- Post-commit side effects are best effort and have no persistent retry/outbox. One failed side effect can skip later work within the same guarded transfer callback, but cannot turn the completed transfer into a failure. Successful token retries do not replay alerts.
- Receipts are retained indefinitely (one row per successful tokenized transfer); no retention scheduler is added. Tokens expire after 24 hours; expired retries are refused without writes.
- Existing partial coverage for banned/disabled/inactive fixture variants, some backfill/demurrage/admin paths and older-version upgrades remains partial. The new schema upgrade is tested only from the prior repaired 1.0.0 package.

No claim of universal security, exact-once external notifications or complete verification is made.
