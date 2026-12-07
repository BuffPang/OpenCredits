> Historical 1.0.0 baseline; current release scope, corrections and results: `../FOLLOW-UP-REPORT.md`. Earlier status claims below are not new verification.

# Feature inventory

Entry point -> logic -> storage. Paths relative to
`upload/src/addons/OpenCredits/Credits/`.

| Feature | Entry point | Logic | Writes |
|---|---|---|---|
| Wallet page | `GET /credits/` -> `Pub\Controller\Credits::actionIndex` | `WalletView`, `Transact::balancesFor` (request-cached) | reads only |
| Transaction history + paging | `actionIndex` finder | finder on `OpenCredits\Credits:Transaction` | reads only |
| Member credits card / profile tab | `GET /credits/member/{id}` -> `actionMember` | `WalletView::showFlags`, `AccountStanding` | reads only |
| Postbit, menu, profile stats | `Listener`, `XF/Entity/User.php`, template modifications | request-cached balance getters, `preloadBalances()` | reads only |
| Transfer | `POST /credits/transfer` -> `actionTransferSave` | `Transact::transfer` (two-row lock, standing, overdraw) | `xf_oc_balance` x2, mirror x2, 2 ledger rows |
| Redeem code | `POST /credits/redeem` -> `actionRedeemSave` | `Transact::redeem` (code row lock, uses cap, once per member) | `xf_oc_code.uses`, balance, ledger, faucet |
| Premium content `[charge]` | BBCode render + `POST /credits/unlock` -> `actionUnlock` | `BbCode\Charge`, `ContentCharge` (price = highest valid block, idempotent) | `xf_oc_charge`, both balances, 2 ledger rows |
| Earn events | listeners (`entity_post_save` x4, `entity_post_delete`, `criteria_user`, `visitor_setup`) | `Transact::awardByTrigger`, `AwardScope` | balance, ledger, faucet, optional alert |
| Daily login | `visitor_setup` -> `Transact::dailyLogin`, `Cron\DailyLogin` | once per calendar day, day-boundary option | balance, ledger |
| Registration bonus | `Listener` user save | `awardByTrigger('register')` | balance, ledger |
| Demurrage | cron `ocDemurrage` (:07/:22/:37/:52) and `oc-credits:demurrage` | `DemurrageRunner` | burn ledger rows, balance |
| Inflation clamp / faucet | inside `adjust()` and `redeem()` | `InflationClamp`, `xf_oc_faucet` | faucet row, balance |
| Rebuild balances | `oc-credits:rebuild`, ACP tools | ledger sum -> balance + mirror | `xf_oc_balance`, `xf_user.oc_credits` |
| History pruning | ACP tools -> `HistoryPrune` | retention option | deletes ledger rows |
| Backfill | ACP tools -> `BackfillRunner` | replays content through `adjust()` | balance, ledger |
| Admin currencies | `oc-currencies` | `Entity\Currency` | `xf_oc_currency` |
| Admin events | `oc-events` | `Entity\CreditEvent` | `xf_oc_event` |
| Admin codes | `oc-codes` | `Entity\Code` (normalize/generate) | `xf_oc_code` |
| Admin tools | `oc-tools` (rebuild, backfill, adjust, demurrage, prune) | services above | as above |
| Widget: top holders | `Widget\TopHolders` | aggregate query | reads only |
| Alerts | `XF/Alert/User.php`, content type `user`, action `oc_earn` | post-commit, never blocks earning | `xf_alert` |
| Criteria | `Listener::userCriteria` | member criteria by balance | reads only |
| API scopes | `_data/api_scopes.xml` (0 scopes); no API controllers | — | none |

No unused or missing registration was found: every `_data` artifact maps to
existing code, and every listener/extension target class loaded under
`xf-dev:class-lint`.
