# OpenCredits 1.0.2 — Environment Inventory (Phase 1)

**Assessment date:** 2026-12-08
**Local timezone:** America/New_York

## 1. Host system

| Item | Value |
|---|---|
| Operating system | Debian GNU/Linux 13 (trixie) |
| CPU cores | 2 |
| Total RAM | 1,982 MB |
| Available RAM (at inventory time) | ~344 MB free / ~550 MB available |
| Swap | 0 MB (none configured) |
| Root filesystem | /dev/root, 28 GB, 8.2 GB used, 19 GB available (31%) |
| /tmp filesystem | tmpfs, 992 MB, 854 MB used, 139 MB available (87%) — memory-constrained |

## 2. Runtime versions

| Component | Version | Path / source |
|---|---|---|
| PHP (CLI) | 8.4.28 (NTS) | `/tmp/xf-runtime/usr/bin/php8.4` |
| MariaDB server | 11.8.9-MariaDB-0+deb13u1 | `/tmp/xf-runtime/usr/sbin/mariadbd` |
| MariaDB client | 11.8.9-MariaDB, client 15.2 | `/tmp/xf-runtime/usr/bin/mysql` |
| XenForo | 2.3.14 | `/home/user/xenforo-dev/board` and `/tmp/oc-stabilization/board` |
| Playwright | 1.63.0 | `/usr/local/bin/playwright` |
| Playwright browser | Chromium | `/opt/playwright/browsers/chromium-*/chrome-linux64/chrome` |
| Python Playwright | available | `python3 -c "from playwright.sync_api..."` OK |

## 3. PHP configuration

Source `/home/user/opencredits/working/tests/env.sh` sets:
- `LD_LIBRARY_PATH=/tmp/xf-runtime/usr/lib/x86_64-linux-gnu` (required for PHP to load shared libraries including `libsodium.so.23`)
- `OC_PHP=/tmp/xf-runtime/usr/bin/php8.4`
- `XF_TEST_ROOT=/tmp/oc-stabilization/board`
- `OC_TEST_DB=oc_stabilization`

PHP modules (CLI): Core, ctype, curl, date, dom, exif, fileinfo, filter, gd, hash, iconv, intl, json, libxml, mbstring, mysqli, mysqlnd, openssl, pcntl, pcre, Phar, posix, random, Reflection, session, SimpleXML, sodium, SPL, standard, tokenizer, xml, xmlreader, xmlwriter, zip, zlib.

No APCu, no Redis, no Memcached, no XDebug, no OPcache (CLI-only build). No web server (Apache/nginx) installed or configured — testing is CLI-driven against XenForo's CLI app.

## 4. Database (disposable test board)

| Item | Value |
|---|---|
| MariaDB instance | Started on port 3307 via `start_process`; socket `/tmp/mysqld/mysqld.sock` |
| Host / port | 127.0.0.1:3307 |
| Username | root (no password) |
| Database name | `oc_stabilization` |
| Config file | `/tmp/oc-stabilization/board/src/config.php` (XF reads config from source dir) |
| XF users | 968 |
| OpenCredits add-on ID | `OpenCredits/Credits` |
| Add-on version | 1.0.2 (version_id 1000270), active |
| OC tables | 12: xf_oc_backfill, xf_oc_balance, xf_oc_charge, xf_oc_code, xf_oc_currency, xf_oc_daily_claim, xf_oc_event, xf_oc_faucet, xf_oc_inflation, xf_oc_snapshot, xf_oc_transaction, xf_oc_transfer_request |
| Sample data | 807 balances, 1 currency, 1,498 transactions |

**Important:** MariaDB is not a persistent service. It must be started manually before each test session. It is OOM-sensitive: under subprocess worker load it has been killed by the kernel OOM killer (8.5 TB virtual address space from io_uring plus concurrent PHP workers exceeds ~2 GB sandbox RAM). This is a known environmental limitation.

## 5. Workspace layout

| Path | Description |
|---|---|
| `/home/user/opencredits/` | Project root |
| `/home/user/opencredits/working/` | Authoritative Git repo (branch `opencredits/stabilization`, HEAD `d3330939`) |
| `/home/user/opencredits/working/upload/src/addons/OpenCredits/Credits/` | Add-on source tree (67 runtime files) |
| `/home/user/opencredits/working/tests/` | Test scripts and bootstrap |
| `/home/user/opencredits/working/Audit/` | Prior audit reports and raw logs |
| `/home/user/opencredits/working/Audit/final-local/` | Final regression raw logs |
| `/home/user/opencredits/releases/` | Release ZIPs (copies) |
| `/home/user/xenforo-dev/board/` | Reference XF 2.3.14 installation (framework source) |
| `/tmp/oc-stabilization/board/` | Disposable XenForo board with OC 1.0.2 installed |

## 6. Release artifacts

| File | SHA-256 | Notes |
|---|---|---|
| `OpenCredits-Credits-1.0.2-REPAIRED.zip` | `99def7793ffdf153198879e7c4adce3a9b28797c9e7506054a894cf79e8c21c7` | Current release package, 67 runtime files / 66 manifest entries |
| `OpenCredits-Credits-1.0.1-REPAIRED.zip` | — | Prior release |
| `OpenCredits-Credits-1.0.0-REPAIRED.zip` | — | Prior release |
| `OpenCredits-Credits-1.0.0-ORIGINAL.zip` | — | Original untouched 1.0.0 |
| `OpenCredits-1.0.2-Source-Audit.zip` | — | Source audit bundle |
| `OpenCredits-1.0.1-Source-Audit.zip` | — | Source audit bundle |
| `OpenCredits-1.0.2-History.bundle` | — | Git history bundle |
| `OpenCredits-History.bundle` | — | Git history bundle |

The original 1.0.2 release ZIP is **never modified**.

## 7. Existing test scripts (under `working/tests/`)

| Script | Purpose |
|---|---|
| `security.php` | Adversarial security suite (25 assertions; subprocess concurrency blocked by OOM) |
| `final-local.php` | Full regression suite (functional, followup, cleanup/retry, controller, concurrency, static, reconciliation, package) |
| `concurrency.php` | Concurrency test scenarios |
| `reconcile.php` | Balance vs ledger reconciliation |
| `functional.php` | Functional tests |
| `followup.php` | Follow-up tests |
| `transfer-controller.php` | Transfer controller tests |
| `reward-race.php` | Reward race condition test |
| `cron-job.php` | Cron job test |
| `form-render.php` | Form rendering test |
| `listener-compatibility.php` | Listener compatibility test |
| `schema-check.php` | Schema check |
| `bootstrap.php` | XF CLI bootstrap for tests |
| `env.sh` | Environment configuration |
| `fixtures.php` / `fixtures-lib.php` | Test fixtures |
| `run-final-local.sh` / `final-lifecycle.sh` / `lifecycle.sh` | Test runners |
| `verify-release.py` / `build-release.py` | Release verification / build |
| `cleanup-index.php` | Cleanup index check |
| `update-templates.php` | Template update |
| `upgrade-data.php` | Upgrade data verification |
| `repeat-migration.php` | Repeat migration test |
| `reproduce-oc001.sh` | OC-001 reproduction |

## 8. Existing audit reports (under `working/Audit/`)

ACCOUNTING-INTEGRITY.md, AUDIT.md, COMPATIBILITY.md, CONCURRENCY-TESTS.md, FEATURE-INVENTORY.md, FILE-BY-FILE-REVIEW.md, FILE-INVENTORY.txt, FINDINGS.md, FOLLOW-UP-1.0.1.md, INITIAL-REPORT.md, INSTALLATION-TESTS.md, POST-COMMIT-REVIEW.md, REPAIR-LOG.md, SECURITY-MATRIX.md, SOURCE-VERIFICATION.md, TEST-RESULTS.md, TRANSACTION-FAILURE-TESTS.md, TRANSFER-ENTRY-POINTS.md, WRITE-OPERATION-INVENTORY.md

## 9. Browser automation availability

Playwright 1.63.0 is installed with Chromium browser binaries. Python Playwright binding is available. This enables real browser-based HTTP testing (CSRF, XSS, form submission, AJAX, session behavior). No browser testing has been performed yet in this assessment.

## 10. HTTP testing tools

No curl/wget HTTP test harness configured. No dedicated API testing tool (Postman, Insomnia, etc.). Browser automation via Playwright is the primary HTTP testing mechanism available.

## 11. Monitoring utilities

- `free -m` — memory
- `ss -ltn` — listening ports
- `ps aux` — process inspection
- `dmesg` — kernel OOM/kill events
- `df -h` — disk usage
- No APM, no slow-query log, no `perf`, no `strace` configured.

## 12. Environmental restrictions summary

| Restriction | Impact |
|---|---|
| No web server (Apache/nginx) | Cannot test through a real HTTP server stack; tests use XenForo CLI app directly |
| /tmp tmpfs only 139 MB free | Limits large copies, dataset generation, parallel workers |
| ~2 GB RAM, no swap | MariaDB OOM-killed under concurrent PHP worker load; limits concurrency testing scale |
| MariaDB not a persistent service | Must be manually started before each test session |
| No production data/credentials | All testing on disposable board with synthetic data only |
| No GitHub / external repos | All work local; user handles uploads manually |

## 13. Add-on source inventory (from `upload/src/addons/OpenCredits/Credits/`)

```
Admin/           Admin controllers and tools
BbCode/          BB code media sites
Cli/             CLI commands
Cron/            Cron jobs (TransferReceiptCleanup, Demurrage)
Entity/          Entities (Balance, Currency, Transaction, etc.)
Listener/        Event listeners
Pub/             Public controllers (Credits)
Service/         Services (Transact, ContentCharge, DemurrageRunner, TransferRequest, BackfillRunner, AwardScope, LedgerWrite, etc.)
Widget/          Widgets
XF/              XF class extensions (entity extensions, repository extensions)
_data/           XML schema and add-on metadata
addon.json       Add-on metadata (v1.0.2, requires XF 2.3.0+, PHP 8.2.0+)
build.json       Build configuration
hashes.json      File integrity hashes
Setup.php        Install/upgrade/uninstall logic
Listener.php     Main event listener
```

## 14. Current branch state

- Branch: `opencredits/stabilization`
- HEAD: `d33309399aff84e0cbf8320530fd5886b3b69df7`
- Working tree: clean except untracked `tests/security.php` and `Audit/final-local/security.log`
- No uncommitted changes to tracked files

## 15. Phase 1 conclusion

The environment is functional but constrained. The disposable board boots successfully, the OC 1.0.2 add-on is installed and active, and XF CLI bootstrap works. The primary constraints are limited RAM (no swap), tmpfs disk limits, and MariaDB OOM sensitivity under subprocess load — these will affect Phases 6 (concurrency), 8 (load testing), and 11 (failure injection). Browser automation via Playwright is available for Phase 7.

**Next:** Phase 2 — Complete Source and Architecture Audit.
