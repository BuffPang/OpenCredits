> Historical 1.0.0 baseline; current release scope, corrections and results: `../FOLLOW-UP-REPORT.md`. Earlier status claims below are not new verification.

# Compatibility — XenForo 2.3.14 / PHP 8.4

## Declared requirements (unchanged)

`addon.json`: XF >= 2.3.0, PHP >= 8.2.0.

## PHP 8.4

| Item | Detail |
|---|---|
| Confirmed defect | `Listener::visitorSetup(\XF\Entity\User &$user = null)` — implicitly nullable parameter (deprecated in 8.4). Repaired to `?\XF\Entity\User` (OC-002) |
| Lint sweep | 33 PHP files clean with `error_reporting=-1` after the repair |
| Runtime sweep | Functional, concurrency and lifecycle suites on PHP 8.4.28 produced no deprecation/warning/notice; the listener test installs an `E_DEPRECATED`-throwing handler to prove it |
| Deprecated/removed functions | none in use |
| Type declarations | consistent; no type errors observed |

## XenForo 2.3.14

| Area | Verification |
|---|---|
| Class extensions (3) | `XF\Alert\User`, `XF\Entity\User`, `XF\Pub\Controller\ThreadController`; `xf-dev:class-lint` clean; new columns added via `entity_structure` |
| Code-event listeners (9) | all registered; `visitor_setup` fired explicitly, `entity_post_save` paths exercised through fixture entity saves |
| Templates (20) + modifications (17) | `xf-dev:recompile-templates` compiled 1237 templates with no errors; wallet, member and admin pages rendered over HTTP |
| Routes (5) | 4 admin + 1 public; all resolved |
| Permissions (3 user, 1 admin) | registered and enforced |
| Options (32) | present; defaults used in tests |
| Cron (1) | `ocDemurrage`, minutes 7/22/37/52 every hour |
| CLI (2) | `oc-credits:rebuild` executed; `oc-credits:demurrage` registered |
| Database | InnoDB, utf8mb4_general_ci, no foreign keys in the original schema (unchanged) |

## Not verified

* PHP 8.2 / 8.3 — no binaries available. The repair uses syntax valid since PHP
  7.1, so no regression is expected, but it was not executed.
* MySQL 8 — only MariaDB 11.8 available; SQL used is standard.
* Apache — no binary in the sandbox; HTTP verified with PHP's built-in server.
