> Historical 1.0.0 baseline; current release scope, corrections and results: `../FOLLOW-UP-REPORT.md`. Earlier status claims below are not new verification.

# File-by-file review

Legend for review depth:

* **line** — code read line by line and exercised at runtime.
* **section** — the security-, accounting- or lifecycle-relevant sections were read; the rest was linted and loaded.
* **static** — not read in full; verified by PHP 8.4 lint, class autoload, `xf-dev:class-lint`, template recompilation and (where exercised) the functional/concurrency suites.

| File | Role | Depth | Notes |
|---|---|---|---|
| `[js] oc_credits_tab.js` | Profile tab switching on the credits tab | static |  |
| `Admin/Controller/Codes.php` | Admin code CRUD, ocCredits permission, POST-only | static |  |
| `Admin/Controller/CreditEvent.php` | Admin earn-event CRUD | static |  |
| `Admin/Controller/Currency.php` | Admin currency CRUD | static |  |
| `Admin/Controller/Tools.php` | Admin rebuild/backfill/adjust/demurrage/prune | static |  |
| `BbCode/Charge.php` | [charge] BBCode render + unlock form | static |  |
| `Cli/Command/Demurrage.php` | CLI oc-credits:demurrage | static |  |
| `Cli/Command/Rebuild.php` | CLI oc-credits:rebuild | static |  |
| `Cron/DailyLogin.php` | Cron daily login award | static |  |
| `Cron/Demurrage.php` | Cron demurrage run (ocDemurrage) | static |  |
| `Entity/Code.php` | Redemption code entity, normalize/generate | line | `normalize()`/`generate()` reviewed (OC-004 cleared as not a defect) |
| `Entity/CreditEvent.php` | Earn event entity | static |  |
| `Entity/Currency.php` | Currency entity, precision | static |  |
| `Entity/Transaction.php` | Ledger row entity | static |  |
| `Listener.php` | Code-event listeners: visitor setup, entity saves, criteria, cleanup | line | Source of OC-002/REPAIR-2; event wiring reviewed, event fired in test |
| `Pub/Controller/Credits.php` | Wallet, member card, transfer, unlock, redeem controllers | line | Permission, CSRF, filter and ownership checks reviewed; pages rendered over HTTP |
| `Service/AccountStanding.php` | Banned/disabled/confirm state policy | static |  |
| `Service/AwardScope.php` | Forum/usergroup/visibility scoping for events | static |  |
| `Service/BackfillRunner.php` | Historical backfill driver | static |  |
| `Service/ChargeAccess.php` | Who pays for premium content | static |  |
| `Service/ContentCharge.php` | Price parsing, purchase, idempotency | line | Purchase idempotency and price rules reviewed; race-tested |
| `Service/DemurrageRunner.php` | Demurrage burn calculation and writes | static |  |
| `Service/HistoryPrune.php` | Ledger pruning by retention | static |  |
| `Service/InflationClamp.php` | Balance cap + daily faucet clamp | static |  |
| `Service/Ledger.php` | Ledger constants, labels, day boundary | static |  |
| `Service/LedgerWrite.php` | Ledger insert helper | static |  |
| `Service/RequestCache.php` | Per-request balance/charge cache | static |  |
| `Service/Transact.php` | Single write funnel: adjust, transfer, redeem, awards | line | Source of OC-001/REPAIR-1; lock order and refusal paths reviewed in detail |
| `Service/WalletView.php` | View-model helpers for wallet UI | static |  |
| `Setup.php` | Install/uninstall schema, columns, permissions | line | Schema/column/permission creation reviewed and verified by install/uninstall |
| `Widget/TopHolders.php` | Top holders widget | static |  |
| `XF/Alert/User.php` | Alert handler for oc_earn | static |  |
| `XF/Entity/User.php` | User entity extension: oc_credits column + getters | static |  |
| `XF/Pub/Controller/ThreadController.php` | Thread view hook: balance preload | static |  |

## `_data` artifacts

27 XML files were treated as immutable release artifacts: not edited, not regenerated. They were validated by installing the add-on (routes, templates, phrases, permissions, cron, options, listeners, extensions) and by `xf:addon-uninstall` removing every one of them.

| Artifact | Count / content | Verification |
|---|---|---|
| `templates.xml` | 20 templates | recompiled (1237 total) + rendered over HTTP |
| `template_modifications.xml` | 17 modifications | applied on install, pages render |
| `phrases.xml` | 221 phrases | imported on install, removed on uninstall |
| `routes.xml` | 5 routes (4 admin, 1 public) | all resolved over HTTP |
| `permissions.xml` / `admin_permission.xml` | 3 user + 1 admin | enforced (guest 403) |
| `code_event_listeners.xml` | 9 listeners | registered; `visitor_setup` fired in test |
| `class_extensions.xml` | 3 extensions | class-lint clean, runtime exercised |
| `cron.xml` | 1 entry (`ocDemurrage`) | created on install, removed on uninstall |
| `options.xml` / `option_groups.xml` | 32 options | present in `xf_option` |
| `navigation.xml`, `admin_navigation.xml`, `bb_codes.xml`, `widget_definitions.xml`, `permission_interface_groups.xml`, `code_events.xml`, `activity_summary_definitions.xml`, `advertising_positions.xml`, `api_scopes.xml`, `bb_code_media_sites.xml`, `content_type_fields.xml`, `help_pages.xml`, `member_stats.xml`, `style_properties.xml`, `style_property_groups.xml`, `widget_positions.xml` | remaining registrations (several empty) | imported on install, removed on uninstall |
