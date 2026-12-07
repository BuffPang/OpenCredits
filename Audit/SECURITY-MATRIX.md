# Security matrix — preliminary

| Area | State | Evidence / remaining work |
|---|---|---|
| Authentication, member/admin permissions | NOT TESTED | Controllers contain checks; alternate routes, stale permissions, real requests and races not assessed. |
| Input validation / overflow | NOT TESTED | Floating point/decimal existing design; extremes not exercised. |
| SQL injection, XSS, CSRF, IDOR | NOT TESTED | No comprehensive source or HTTP coverage. |
| Awards and caps | NOT TESTED | OC-002 is a source-based concurrency hypothesis, not reproduced. |
| Transfers and accounting | NOT TESTED | Locks and transaction code exist; conservation, failures, replay and authorization not verified; see OC-003. |
| Database concurrency and failure | NOT TESTED | No forced deadlocks, timeouts, rollback or unknown commit tests. |
| PHP 8.4 syntax | PASS with warning | All 33 PHP files linted; see OC-001. |
| XF 2.3.14 lifecycle | NOT TESTED | No install, upgrade, uninstall, rendering or runtime test. |
| Performance | NOT TESTED | No scale tests, query plans or runtime metrics. |
