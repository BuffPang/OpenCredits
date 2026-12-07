> Historical 1.0.0 baseline; current release scope, corrections and results: `../FOLLOW-UP-REPORT.md`. Earlier status claims below are not new verification.

# OpenCredits 1.0.0 — Stabilization Audit (master document)

## Subject

| Item | Value |
|---|---|
| Add-on | OpenCredits (`OpenCredits/Credits`), legacy id `OpenCredits_Credits` |
| Version | 1.0.0 (version_id 1000070), author `techwiz18` (unchanged) |
| Original package | `https://nukezero.com/OpenCredits-Credits-1.0.0.zip` |
| Original SHA-256 | `f39b86764f26d6c83a5d982826f66c06eca206259dbf0f751e61fa65689ef8e3` (re-downloaded this session, byte-identical to the earlier reference copy) |
| Original file count | 63 files (`upload/`, 62 of them listed in `hashes.json`) |
| Working copy | `working/` — git repo, branch `opencredits/stabilization`, base commit `059bac413c2d7d21e262ecd4394f851c39f6de08` |
| Reference copy | `reference/` — untouched extraction of the original ZIP |
| Final package | `OpenCredits-Credits-1.0.0-REPAIRED.zip` |
| Final SHA-256 | `2d97f8e1b3473e59f39bae04f2df602472ffd477f480601bd4bf9c4d45d20656` |

## Environment

| Component | Value |
|---|---|
| XenForo | 2.3.14 (version id 2031470), development + debug enabled |
| PHP | 8.4.28 CLI (NTS), `error_reporting=-1` during verification |
| Database | MariaDB 11.8.9 (Debian), InnoDB, default REPEATABLE READ, `innodb_rollback_on_timeout=0` |
| HTTP | PHP built-in server for HTTP smoke tests (no Apache binary is installed in this sandbox; `apache.conf` is a leftover config artifact, not a running service) |
| Test board | `/tmp/oc-stabilization/board` — full copy of the installed XF 2.3.14 board |
| Test database | `oc_stabilization` — dump of the installed `xenforo` database |
| Live board | `/home/user/xenforo-dev/board` — **not modified**, still has no add-ons installed |

Disposable test area only: every test asserts that it is running against a
`/tmp/oc-*/board` root and an `oc_*` database; `tests/bootstrap.php` refuses the
live installation.

## Method

1. Preserve the original package, checksum it, extract a reference copy and a
   separate git-tracked working copy.
2. Inspect the community-provided agent guidance actually installed by
   `xf-dev:install-ai-agents` and follow it (see `Compatibility` section of
   `REPORT.md` for the honest limits of that infrastructure).
3. Inventory every file, trace each feature from entry point to SQL.
4. Audit security, accounting, concurrency, transfers, PHP/XF compatibility and
   lifecycle; repair only confirmed defects.
5. Build regression tests that reproduce the defect before the fix and pass
   after it; re-run everything against files extracted from the final ZIP.

## Outcome

* 2 confirmed defects repaired (1 concurrency/accounting, 1 PHP 8.4
  compatibility). Both have regression tests.
* 1 behavioral limitation documented, not "fixed" because it is not a defect in
  the accounting sense (transfer POST idempotency).
* 62/63 files verified by SHA-256, full PHP lint, template recompilation,
  class lint, add-on JSON validation, install/uninstall/reinstall, functional,
  accounting, concurrency and HTTP rendering tests.
* Final ZIP installs from its own extracted files on XF 2.3.14 / PHP 8.4.28 and
  passes the complete test battery.

## Documentation map

| File | Contents |
|---|---|
| `FINDINGS.md` | All findings with defect/observation status |
| `REPAIR-LOG.md` | Exact changes, root cause, justification, regression test |
| `TEST-RESULTS.md` | Every command run and its actual result |
| `SECURITY-MATRIX.md` | Authorization, CSRF, injection, IDOR review |
| `FEATURE-INVENTORY.md` | Features traced from entry point to database |
| `SOURCE-VERIFICATION.md` | Package provenance and hash verification |
| `WRITE-OPERATION-INVENTORY.md` | Every write path, lock and transaction |
| `FILE-BY-FILE-REVIEW.md` | Per-file review depth and notes |
| `ACCOUNTING-INTEGRITY.md` | Precision, mirroring, rebuild, ledger rules |
| `CONCURRENCY-TESTS.md` | Race tests, setup, results |
| `TRANSACTION-FAILURE-TESTS.md` | Rollback/error-path tests |
| `COMPATIBILITY.md` | PHP 8.4 / XF 2.3.14 findings |
| `INSTALLATION-TESTS.md` | Lifecycle and package install results |
| `../REPORT.md` | Final report delivered with the package |
