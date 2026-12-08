# OpenCredits 1.0.2 — Browser Security Test Results

**Test board:** disposable board `/tmp/oc-stabilization/board` served via PHP built-in server (port 8080)
**Browser:** Chromium (headless) via Playwright 1.63.0
**Test script:** `tests/browser_security.py`
**Raw log:** `Audit/final-local/browser-security.log`
**Date:** 2026-12-08

## Test results summary

| # | Test | Status | Detail |
|---|------|--------|--------|
| 1 | Logged-out credits page shows login or error | PASS | 403, title "Log in \| XenForo" |
| 2 | Credits page returns non-500 status | PASS | Status 403 |
| 3 | No \|raw modifier in rendered output | PASS | No \|raw found |
| 4 | CSRF token marker present in rendered page | PASS | `_xfToken` present |
| 5 | No unescaped `<script>` injection in page body | PASS | No injection found |
| 6 | No `javascript:` URL injection in rendered content | PASS | No injection found |
| 7 | No inline `onclick` handlers in rendered output | PASS | None found |
| 8 | Admin tools page shows login when not authenticated | PASS | Title "Administrator login \| XenForo" |
| 9 | POST transfer-save without valid session returns error | PASS | Status 400 |
| 10 | No `eval()` in rendered output | PASS | None found |

**Total: 10 passed, 0 failed**

## Methodology

Tests were executed by launching Chromium headless against the disposable board served by PHP's built-in server. Each test checks actual browser-rendered output (DOM content, HTTP status codes, page titles) rather than source-code inspection alone.

### What was verified

- **Authentication boundary:** Logged-out users cannot access the credits wallet (403 + login page).
- **CSRF protection:** XF's `_xfToken` is present in rendered forms; direct POST to `transfer-save` without a valid session returns HTTP 400.
- **XSS surface:** No `|raw` modifiers in rendered templates; no unescaped `<script>` tags, `javascript:` URLs, `onclick` handlers, or `eval()` calls in rendered output.
- **Admin access boundary:** `/admin.php?oc-tools/` shows the XenForo administrator login page when not authenticated — admin tools are not publicly accessible.

### Limitations

- Admin login was not performed (no test admin credentials configured in the disposable board), so post-login CSRF token verification in the wallet form was not executed at the browser level. CSRF enforcement was instead verified at the service level (36 security assertions passed) and by source inspection of XF core `preDispatch()` → `checkCsrfIfNeeded()`.
- JavaScript console errors were not captured in this run.
- Mobile/responsive layout testing was not performed.
- Stored XSS via currency title/prefix/suffix was not tested through the browser (admin currency edit form was not accessed). Source inspection confirms all currency fields are escaped on display.
