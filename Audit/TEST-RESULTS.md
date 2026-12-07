> Historical 1.0.0 baseline; current release scope, corrections and results: `../FOLLOW-UP-REPORT.md`. Earlier status claims below are not new verification.

# Test results

Statuses: PASS / FAIL / BLOCKED / NOT TESTED / PARTIAL. Every PASS below comes
from a command actually executed in this session; raw output is in the
`Audit/*.log` files.

| # | Test | Command (abridged) | Status | Evidence |
|---|---|---|---|---|
| T01 | Original package integrity | `unzip -t`, `sha256sum` | PASS | `SOURCE-VERIFICATION.md` |
| T02 | Working copy provenance | `git diff` against base commit | PASS — 3 files changed | `working/` |
| T03 | Add-on JSON validation | `xf-addon:validate-json OpenCredits/Credits` | PASS | `static-verification.log` |
| T04 | PHP 8.4 lint, 33 files | `php -d error_reporting=-1 -l` | PASS after REPAIR-2 | `static-verification.log` |
| T05 | Template compilation | `xf-dev:recompile-templates` (1237 templates) | PASS | `static-verification.log` |
| T06 | Class loading | `xf-dev:class-lint` | PASS — no conflicts | `lifecycle.log` |
| T07 | PHP 8.4 listener/event compatibility | `tests/listener-compatibility.php` | PASS | `final-verification.log` |
| T08 | Install | `xf:addon-install OpenCredits/Credits` | PASS | `lifecycle.log` |
| T09 | Uninstall | `xf:addon-uninstall` | PASS — 11 tables, `oc_credits` column, add-on row, 5 routes, 20 templates, 221 phrases, 7 permissions, cron entry all removed | `lifecycle.log` |
| T10 | Reinstall | `xf:addon-install` | PASS — schema, 5 routes, 1 cron entry restored | `lifecycle.log` |
| T11 | Upgrade on same version | `xf:addon-upgrade` | N/A — refused ("cannot be upgraded"), correct | `lifecycle.log` |
| T12 | Functional API suite | `tests/functional.php` | PASS — 16 checks | `functional.log` |
| T13 | Duplicate-award race | `tests/reward-race.php` | PASS after REPAIR-1 (FAIL before) | `reward-race.log` |
| T14 | Concurrency suite | `tests/concurrency.php` | PASS — 5 scenarios | `concurrency.log` |
| T15 | Balance rebuild | `oc-credits:rebuild` | PASS | `static-verification.log` |
| T16 | Balance / ledger / mirror consistency | SQL comparison | PASS | `static-verification.log` |
| T17 | Guest HTTP rendering | PHP built-in server + HTTP client | PASS — `/` 301, `/credits/` 403 no-permission, `/login/` 200 | session log |
| T18 | Member wallet rendering | HTTP with session | PASS — `/credits/` 200 (~40 KB), transfer and redeem controls present | session log |
| T19 | Admin rendering | HTTP with admin session | PASS — `oc-codes`, `oc-currencies`, `oc-events`, `oc-tools`, add/adjust forms 200; `oc-tools/rebuild` 405 (POST-only, correct) | session log |
| T20 | Install from released ZIP + full battery | uninstall -> extract ZIP -> install -> all suites | PASS | `package-verification.log`, `final-verification.log` |
| T21 | PHP 8.2 / 8.3 | — | NOT TESTED | no 8.2/8.3 binary available |
| T22 | Apache serving | — | BLOCKED | no Apache binary in the sandbox; HTTP tested with PHP's built-in server |
| T23 | Browser JS interaction | — | NOT TESTED | `oc_credits_tab.js` is served and referenced, but no interactive browser was available |
| T24 | Upgrade from an earlier release | — | BLOCKED | only 1.0.0 exists |
| T25 | MySQL 8 | — | NOT TESTED | MariaDB 11.8 only |
| T26 | Deadlock/retry, soak load | — | NOT TESTED | single-shot concurrency only |

---
## Current follow-up results

The table above is historical 1.0.0 evidence, not a fresh HTTP/browser test. Current release 1.0.1 results and limitations are in `../FOLLOW-UP-REPORT.md`. Authoritative logs: `followup/functional.log` (16 PASS), `followup/followup.log` (81 PASS assertions), `followup/concurrency.log` (five scenarios), `followup/listener-compatibility.log`, `followup/form-render.log`, `followup/lifecycle.log`, `followup/static.log`, `followup/package.log`, `followup/reproducible.log` and both OC-001 reproduction logs. Final release was installed from its ZIP before rerunning these regressions. Some earlier in-progress logs in this folder are superseded by those filenames.

Browser JS and full HTTP POST UX: NOT TESTED in follow-up. Real commit-ack loss, deadlock/soak/crash recovery, logger-backend failure, PHP 8.2/8.3, MySQL 8 and Apache: NOT TESTED. Some historical edge-case matrices remain partial. Fault injection is not a substitute for actual network/storage failure testing.

---
## Superseding final-local 1.0.2 results

See `../FOLLOW-UP-REPORT.md` for commands and scope. All current raw results are under `final-local/`: functional 16 PASS; prior fault/idempotency suite 81 PASS; cleanup/retry suite 67 PASS; direct controller actions 19 PASS; native XF cron job 3 PASS; five concurrency scenarios PASS; original/repaired award reproduction PASS; PHP 8.4 registered dispatch PASS; both rendered forms PASS; 37 PHP lints, JSON, actual class-lint, 1237 templates, rebuild and global reconciliation PASS; real upgrades from 1.0.0/1.0.1 with data preservation, clean install, uninstall/reinstall, repeat migration PASS; clean extraction/67 files/66 manifest hashes and independent byte rebuild PASS. Browser/full HTTP middleware and real COMMIT loss/crash/deadlock/soak remain NOT TESTED.
