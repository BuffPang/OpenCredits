# Test results — preliminary baseline

Commands run from `/home/user/opencredits-audit`, unless stated otherwise:

- `curl -fL --retry 2 https://nukezero.com/OpenCredits-Credits-1.0.0.zip -o OpenCredits-Credits-1.0.0.zip`: PASS (download).
- `sha256sum OpenCredits-Credits-1.0.0.zip`: PASS (recorded in AUDIT.md).
- `unzip -t OpenCredits-Credits-1.0.0.zip`: PASS (archive integrity).
- `find working -name '*.php' -print0 | xargs -0 -n1 /tmp/xf-runtime/usr/bin/php8.4 -l` with `LD_LIBRARY_PATH=/tmp/xf-runtime/usr/lib/x86_64-linux-gnu`: PASS, 33 files; emitted one PHP 8.4 deprecation, preserved in `php-lint.log`.
- Python `xml.etree.ElementTree.parse` on each XML file: PASS, 27 parsed. This is well-formedness only, not XF schema/import validation.
- `git -C working diff --check`: PASS for unchanged working tree; does not verify application behavior.
- `/tmp/xf-runtime/usr/bin/php8.4 -v` without library path: FAIL due to missing `libsodium.so.23`; environment issue, not add-on result.

Executed checks: **6 PASS, 1 FAIL, 0 BLOCKED** (environment command failure included). Functional areas in SECURITY-MATRIX are NOT TESTED; no numeric count of all possible unperformed cases is meaningful. The full requested suite does not exist yet. No security, lifecycle, installed-schema, HTTP, browser, concurrency, deadlock or failure-injection tests have been run. None should be inferred from lint or XML parsing.
