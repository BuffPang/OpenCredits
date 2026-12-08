# OpenCredits — Known Limitations

**Version:** 1.0.2
**Date:** 2026-12-08

## Operational limitations

### L-01: Load testing not performed on production-scale hardware

**Description:** Load testing (RPS, latency percentiles, concurrent users) was not performed due to sandbox memory constraints (~2 GB RAM, no swap). MariaDB is OOM-killed under concurrent PHP worker load.

**Impact:** Unknown performance characteristics under sustained production load.

**Mitigation:** Perform load testing on a staging server with 4+ CPU, 8+ GB RAM before production deployment. See `LOAD-TEST-RESULTS.md`.

### L-02: Authenticated browser flows not tested

**Description:** Post-login browser flows (transfer form submission, redeem, content unlock, admin tool operations) were not tested through a real browser due to lack of test user credentials with known passwords.

**Impact:** Browser-level CSRF, form validation, and AJAX behavior for authenticated users not directly verified.

**Mitigation:** Service-level equivalents verified via PHP CLI tests (36 security assertions PASS, 18 financial integrity assertions PASS). Configure test users and run Playwright tests on staging.

### L-03: Failure injection not performed

**Description:** Controlled failure injection (PHP process kill mid-transaction, database restart, network interruption) was not performed due to risk of disposable database inconsistency.

**Impact:** Recovery behavior under real failure conditions not directly observed.

**Mitigation:** Source code verified — all transactions roll back on exception, post-commit side effects are exception-safe. Test on staging with database replicas.

### L-04: Large dataset not generated

**Description:** Datasets larger than 1,000 users were not generated due to memory constraints.

**Impact:** Behavior with 10,000+ users not directly tested.

**Mitigation:** Medium dataset (1,000 users) generated successfully. All queries are indexed and bounded. Test on staging with production-scale data.

## Design observations (informational, not defects)

### I-01: CSRF relies on XF framework

OpenCredits controllers do not call `assertValidCsrfToken()` explicitly. CSRF protection is inherited from XF core `preDispatch()` → `checkCsrfIfNeeded()`, which enforces CSRF on all non-GET/HEAD requests.

**Risk:** Low under XF 2.3. Optional defense in depth: add explicit CSRF calls.

### I-02: Balance rebuild locks all user rows

Single-pass `rebuildAllBalances()` (batchSize <= 0) locks every `xf_user` row in one transaction. On 10,000+ user boards, this can contend with logins and posts.

**Risk:** Medium for large boards during admin-initiated rebuilds.

**Mitigation:** Use batched mode (`rebuildAllBalances($startAfter, 5000)`) on large boards.

### I-03: Demurrage prunes stale rows every tick

`DELETE FROM xf_oc_faucet WHERE day_start < ?` and `DELETE FROM xf_oc_daily_claim WHERE day_start < ?` run on every demurrage cron tick (4x/hour). Bounded by `day_start` index but recurring cost.

**Risk:** Low — minor recurring write cost on large boards.

### I-04: Transfer token not bound to recipient/amount

Transfer tokens bind sender + expiry only. First use can be for any recipient/amount/currency (sender-driven by design). Changed-param retries are refused via receipt matching.

**Risk:** Low — CSRF prevents third-party forgery; receipt matching prevents replay with changed params.

## Not supported

- Multiple web servers (session affinity not addressed — uses XF session)
- Cross-server database replication
- Custom backup/restore (relies on standard database tools)
- Currencies with more than 2 decimal places (schema limit)
- Negative balances when `allow_negative` is disabled

## Support

Do not report issues to XenForo — this is a third-party add-on by techwiz18.
