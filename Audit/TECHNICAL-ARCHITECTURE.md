# OpenCredits — Technical Architecture

**Version:** 1.0.2

## Design principles

1. **Single entry point for all balance changes** — `Service\Transact` is the only service that can modify balances. Every path (transfer, adjust, redeem, charge, award, backfill, demurrage, rebuild) funnels through it.

2. **Transactional consistency** — Every balance change and its corresponding ledger row(s) are written in the same database transaction. No partial financial operations.

3. **Row-level locking** — User rows are locked (`FOR UPDATE`) in ascending ID order before balance writes, preventing deadlocks between concurrent operations.

4. **Centralized authorization** — `Service\AccountStanding` contains all standing verdicts (canEarn, canReceive, canSend, canUnlock) in one place.

5. **Centralized eligibility** — `Service\AwardScope` contains all earning eligibility rules shared by live awards and historical backfill.

6. **Idempotency by design** — Transfers use sender-bound tokens + receipt matching. Redemptions are per-user+code. Content charges are per content+payer+currency.

7. **Post-commit isolation** — Side effects (alerts, cache invalidation, events) run after COMMIT through `PostCommit::run()`, which swallows exceptions.

## Core services

| Service | Responsibility |
|---|---|
| `Transact` | Single entry point for all balance changes |
| `LedgerWrite` | Single author of balance movements and ledger rows |
| `ContentCharge` | Premium content pricing, purchase, access verdicts |
| `TransferRequest` | Sender-bound signed transfer tokens |
| `DemurrageRunner` | Resumable demurrage pass with atomic token claiming |
| `BackfillRunner` | Resumable historical backfill with per-batch state |
| `HistoryPrune` | Batched transaction history pruning with snapshots |
| `AwardScope` | Earning eligibility verdict (shared by live + backfill) |
| `AccountStanding` | Account state verdicts (earn/send/receive/unlock) |
| `RequestCache` | Request-scoped memo for balance/event reads |
| `PostCommit` | Exception-safe post-commit side effects |
| `InflationClamp` | Balance cap and daily faucet clamping |
| `WalletView` | Currency selection and balance answers |
| `ChargeAccess` | Premium content access verdicts |
| `Ledger` | Trigger labels and marker strings |

## Data flow

```
Member action → Controller → Service → LedgerWrite → DB transaction
                                                    ↓
                                              Balance update + Ledger row
                                                    ↓
                                              COMMIT
                                                    ↓
                                              Post-commit: cache invalidation,
                                              event fire, alert
```

## Entry points

| Action | Controller | Service method |
|---|---|---|
| View wallet | `Pub\Credits::actionIndex` | `balancesFor()` |
| Transfer | `Pub\Credits::actionTransferSave` | `Transact::transfer()` |
| Unlock content | `Pub\Credits::actionUnlock` | `ContentCharge::purchase()` |
| Redeem code | `Pub\Credits::actionRedeemSave` | `Transact::redeem()` |
| Admin adjust | `Admin\Tools::actionAdjustSave` | `Transact::adjust()` |
| Backfill | `Admin\Tools::actionBackfillSave` | `BackfillRunner::run()` |
| Rebuild | `Admin\Tools::actionRebuild` | `Transact::rebuildAllBalances()` |
| Prune | `Admin\Tools::actionPruneSave` | `HistoryPrune::run()` |
| Demurrage | `Admin\Tools::actionDemurrageSave` | `DemurrageRunner::run()` |
| Awards | `Listener` (various events) | `Transact::awardByTrigger()` |

## Extensions

| XF class | Extension | Purpose |
|---|---|---|
| `XF\Entity\User` | `OpenCredits\Credits\XF\Entity\User` | Adds `oc_balances`, `oc_all_balances`, `oc_primary`, `oc_transfer_token` getters |
| `XF\Alert\User` | `OpenCredits\Credits\XF\Alert\User` | Alert integration |
| `XF\Pub\Controller\ThreadController` | `OpenCredits\Credits\XF\Pub\Controller\ThreadController` | Balance preload for thread views |

## Event listeners

| Event | Handler | Purpose |
|---|---|---|
| `visitor_setup` | `Listener::visitorSetup` | Daily login award |
| `entity_post_save` (Thread) | `Listener::threadEntityPostSave` | Thread creation award |
| `entity_post_save` (Post) | `Listener::postEntityPostSave` | Reply award (skips first post) |
| `entity_post_save` (ReactionContent) | `Listener::reactionContentEntityPostSave` | Reaction received award |
| `entity_post_save` (User) | `Listener::userEntityPostSave` | Registration award |
| `entity_post_delete` (Post) | `Listener::postEntityPostDelete` | Charge cleanup on hard delete |
| `user_delete_clean_init` | `Listener::userDeleteCleanInit` | Cleanup on member deletion |
| `criteria_user` | `Listener::userCriteria` | Trophy/promotion criteria |
| `entity_structure` (User) | `Listener::userEntityStructure` | Entity getters |

## Security model

- All state-changing actions require POST
- CSRF enforced by XF core on all non-GET/HEAD
- Server-side authorization on every money action (UI hiding is not sufficient)
- Guest access blocked for all money actions
- Banned members cannot send, receive, earn, or unlock
- All user input validated and sanitized
- All output escaped (no `|raw` in templates)
- All queries use bound parameters
