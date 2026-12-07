> Historical 1.0.0 baseline; current release scope, corrections and results: `../FOLLOW-UP-REPORT.md`. Earlier status claims below are not new verification.

# Installation and lifecycle tests

Target: `/tmp/oc-stabilization/board` (XF 2.3.14) and database `oc_stabilization`.
The live board was not touched.

| Step | Command | Result |
|---|---|---|
| Initial install | `xf:addon-install OpenCredits/Credits` | PASS — 11 `xf_oc_*` tables + `xf_user.oc_credits`, 5 routes, 20 templates, 221 phrases, 17 template modifications, 7 permissions rebuilt |
| Uninstall | `xf:addon-uninstall OpenCredits/Credits` | PASS — tables 11->0, column 1->0, add-on row 0, routes 0, phrases 0, templates 0, permissions 0, cron 0 |
| Reinstall | `xf:addon-install` | PASS — tables 11, column 1, routes 5, cron 1 |
| Upgrade on same version | `xf:addon-upgrade` | Correctly refused; no partial work |
| Install from the released ZIP | uninstall -> remove add-on dirs -> `unzip` final ZIP -> copy `upload/` -> `xf:addon-install` | PASS — extracted files identical to the working tree; all suites pass on them |
| Rebuild after reinstall | `oc-credits:rebuild` | PASS |
| Add-on metadata | `xf-addon:validate-json` | PASS |
| File health manifest | recomputed all 62 hashes | PASS — no modified-file warnings |

## Schema created on install

`xf_oc_balance`, `xf_oc_currency`, `xf_oc_event`, `xf_oc_transaction`,
`xf_oc_code`, `xf_oc_charge`, `xf_oc_faucet`, `xf_oc_demurrage_run`,
`xf_oc_backfill_run`, `xf_oc_history_prune_run`, `xf_oc_log` — 11 tables — plus
the `xf_user.oc_credits` column. Uninstall removes all of them.

## Not covered

* Upgrading from an earlier OpenCredits release (none supplied).
* MySQL 8 or non-InnoDB schemas.
