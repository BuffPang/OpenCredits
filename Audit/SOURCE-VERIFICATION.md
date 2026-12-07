# Current 1.0.2 release verification

Current archive: `releases/OpenCredits-Credits-1.0.2-REPAIRED.zip`.
SHA-256: `99def7793ffdf153198879e7c4adce3a9b28797c9e7506054a894cf79e8c21c7`.
67 real runtime files / 66 matching manifest hashes. Native-generated cron.xml and phrases.xml add exactly one cleanup entry/title. Two new PHP files implement the cleanup. All older package hashes below remain unchanged. Current evidence: `final-local/package.log`, `final-local/reproducible.log`, `final-local/diff-review.log`. The current verifier extracts to a separate new directory and compares file sets and bytes. Current final report: `../FOLLOW-UP-REPORT.md`.

---

## Historical 1.0.1 provenance

# Source verification and release provenance

Original vendor archive: https://nukezero.com/OpenCredits-Credits-1.0.0.zip . No new download, alternate source or third-party add-on code was used for this follow-up.

| Package | SHA-256 |
|---|---|
| OpenCredits-Credits-1.0.0-ORIGINAL.zip | f39b86764f26d6c83a5d982826f66c06eca206259dbf0f751e61fa65689ef8e3 |
| OpenCredits-Credits-1.0.0-REPAIRED.zip | 2d97f8e1b3473e59f39bae04f2df602472ffd477f480601bd4bf9c4d45d20656 |
| OpenCredits-Credits-1.0.1-REPAIRED.zip | 8035d0ee72e554dd959dc444a3a94f68afe4c04d42043d4d4f5a88e3f613911a |

The existing Git base 059bac4 and prior repaired commit 42e5497 remain ancestors. Original and prior repaired packages are under `releases/` in the repository; the untouched original extraction is under `reference/`. Current runtime source is under `upload/`. The install ZIP has 65 real files and 64 matching hashes. No original file was removed; the JS asset is included unchanged. The build-only build.json is excluded.

Run `python3 tests/verify-release.py` and `python3 tests/build-release.py /tmp/oc-rebuilt.zip`, then compare the output with the released archive using `cmp`. The latter packages the checked-in XF-generated artifacts, not edited XML. To regenerate XML following template authoring, use XF's entity/save and native release export/build tooling on a licensed disposable development board, as described in `tests/README.md`.

Current evidence: `followup/package.log` and `followup/reproducible.log`. Native export/build evidence: `followup/build.log`. No XenForo core, databases, sessions, signing secrets or environment config is bundled.
