> Historical 1.0.0 baseline; current release scope, corrections and results: `../FOLLOW-UP-REPORT.md`. Earlier status claims below are not new verification.

# Security matrix

Reviewed against XenForo conventions; every entry confirmed in source.

| Area | Control | Location | Verdict |
|---|---|---|---|
| Authentication | Wallet requires a logged-in visitor | `Pub/Controller/Credits.php::actionIndex` | OK |
| Authorization (view) | `general/ocView` | `actionIndex`, `actionMember`, `actionTransfer`, `actionRedeem`, `actionRedeemSave` | OK |
| Authorization (send) | `general/ocTransfer` + `AccountStanding::canSend`, re-checked inside `transfer()` from the locked row | controller + `Service/Transact.php` | OK (defense in depth) |
| Authorization (unlock) | `ChargeAccess` verdict; authors, staff and `ocChargeFree` never pay | `actionUnlock` | OK |
| Admin authorization | `assertAdminPermission('ocCredits')` in all four admin controllers | `Admin/Controller/*` | OK |
| CSRF | `assertPostOnly()` on every state-changing action | all controllers | OK |
| SQL injection | Adapter with `?` placeholders throughout; the only interpolations are cast integers (`LIMIT`) | `Transact.php:252-284` | OK |
| XSS | 0 `|raw` occurrences in 20 templates; no unescaped output | `_data/templates.xml` | OK |
| IDOR (member card) | `actionMember` resolves the user then enforces `canViewFullProfile()` | `Pub/Controller/Credits.php:187-250` | OK |
| IDOR (ledger) | History always filtered by `$visitor->user_id`, never a request value | `buildWalletParams()` | OK |
| Privilege escalation | Adjust/backfill/demurrage/prune only via admin permission | `Admin/Controller/Tools.php` | OK |
| Unlock ownership | Content resolved to an entity, `canView()` re-checked, author from the entity, price recomputed server-side (submitted amount ignored) | `actionUnlock` | OK |
| Input validation | `filter()` typed accessors; amounts rounded to currency precision; codes trimmed/normalized | controllers | OK |
| Account standing | Banned/disabled/email-confirm gated via `AccountStanding` for earn, send, receive, unlock | `Service/AccountStanding.php` | OK |
| Flooding | `assertNotFlooding('oc_transfer' / 'oc_unlock' / 'oc_redeem')` | controllers | OK |
| Sensitive data | Ledger exposes only the visitor's rows; other members' balances only for `visible` currencies | `Service/WalletView.php` | OK |
| Open redirect | All redirects via `buildLink()` on known routes; no user URLs | controllers | OK |
| Deserialization / eval / shell / file writes | none present | full-tree grep | OK |

## Notes

* `actionUnlock` intentionally does not require `ocView`; access is decided by
  `ChargeAccess`, so members without the wallet permission can still pay for
  premium content. Documented in the source, not a bypass.
* No custom security system was added; only native XenForo facilities are used.
