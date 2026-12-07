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
