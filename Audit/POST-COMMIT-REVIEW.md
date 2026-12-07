# Transaction and post-commit review (follow-up)

Scope: every explicit `commit()` in add-on PHP and the modules that perform callbacks afterwards. Financial catch blocks end at COMMIT for the four interactive money methods. No side-effect catch attempts to undo committed money.

| Owner | After COMMIT | Failure semantics / treatment |
|---|---|---|
| Transact::adjust | credited output, cache invalidation, adjust event, true | output set; guarded side effects outside transaction catch |
| Transact::transfer | invalidation, two events, sender/currency entity loads, earn alert, true | guarded outside catch; receipt retries skip all these effects |
| Transact::redeem | invalidation, event, granted output, ok | guarded outside catch; code-use rows and ledger already committed |
| ContentCharge::purchase | paid memo unset, each leg callback, ok | callbacks guarded separately outside catch; memo unset is local memory |
| awardByTrigger | next event, alert when configured | alert guarded; multi-event awards still consist of separate adjustments |
| awardDailyLoginIfNeeded | returns awarded or false | calls awardByTrigger within an outer transaction; nested event timing limitation applies |
| rebuildAllBalances (whole/batch) | cache invalidation, result | invalidation guarded; full rebuild loops batches, so earlier committed ranges survive a later range failure |
| HistoryPrune::prune | cache invalidation, next cursor calculation, result | guarded invalidation; snapshots and deletion committed together |
| BackfillRunner::runBatch | result/count/cursor | no external post-commit callback in batch; early empty batches return after commit |
| BackfillRunner::run | next batch/event, completion metadata, rebuild callback, diagnostic logging | explicitly partial operation: awarded count plus done/incomplete/rebuild_failed verdict; logging guarded; prior completed batches are not rolled back |
| DemurrageRunner batch | counters, afterBurn callback, progress/lease/finish metadata, next iteration | callback guarded; a later DB/lease/progress failure may still terminate a multi-batch job after earlier commits, not falsely undo them |
| LedgerWrite | caller owns transaction; cache invalidation occurs with writes, no own COMMIT | local request-cache changes cannot be transactional; next read reloads on success |
| fireAdjustEvent | dispatch then error logging on failure | event error caught, error logger itself guarded |
| sendEarnAlert | entity/query/alert repository work and logging | existing internal catch retained; outer guarded callback also catches a failing logger or options/entity load |

No mail/network call is directly made by these money methods. XenForo listeners may themselves perform external side effects; they cannot be reversed by database rollback. There is no durable outbox.

## Fault evidence

`tests/followup.php` uses a test-only forwarding DB proxy: throw after the first transaction-ledger insert, or before forwarding commit. Each of adjust, transfer, redeem and purchase rolls back with independently queried balance/ledger/mirror unchanged. Transfer receipt absence is asserted. Post-commit injection at event/notification boundaries preserves success and committed writes; same-token retries do not change state. An actual registered XF event callback throws; both dispatches are counted. See `followup/followup.log`.

NOT TESTED: killing MariaDB during COMMIT, real lost acknowledgement, logger backend failure, nested-transaction deferred notification semantics, every batch-runner fault branch. A commit transport exception can represent an unknown outcome. Tokens prevent duplicate member transfers on retry, not universal distributed exactly-once execution. Outer-transaction/savepoint callbacks remain immediate; no claim of durable deferred events is made.

Final-local 1.0.2: previous financial/post-commit boundaries are byte-preserved; current regression results are under final-local/. The completed-receipt branch closes only its own read transaction before returning true; this is not an attempted undo of the original transfer. New cleanup touches receipt metadata only and performs no financial transaction or notification. See ../FOLLOW-UP-REPORT.md.
