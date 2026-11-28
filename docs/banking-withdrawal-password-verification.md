# Withdrawal final password confirmation — 22 November 2026

**PASS — implemented in normal GigHub; Banking remains ON.** No confirmed blocker. Password confirmation occurs **only at final confirmation**, per the owner's clarification. Review still creates a pending request without moving funds. This explicitly supersedes the initial request to reject passwords before intent creation.

## Implementation

- `app/Controllers/BankingController.php`: every successful final confirmation uses `confirmWithPassword`, based on the saved owner-scoped intent. Preserve Top Up's `banking_topup_confirm` and Withdrawal's `banking_confirm` CSRF purposes. Invalid passwords are cleared before rendering errors; cancel/decline remain password free.
- `app/Services/WalletBankingService.php`: Withdrawal money movement requires a password even through the legacy internal `confirm()` method. Reuse existing current-hash `password_verify` and `BankingPasswordThrottle` under the existing user lock and financial transaction. No changes to wallet/ledger writes, lock ordering, insufficient-balance checks or terminal idempotency.
- `app/Views/banking/page.php`: Withdrawal shares Top Up's final password dialog and non-JavaScript fallback; required `type=password`, `autocomplete=current-password`, label **Confirm Account Password**. No early password field or stored authorization token. Shared JS/CSS unchanged.
- `tests/banking-withdrawal-password.php`: focused guarded service/concurrency regression, read-only fingerprint and reconciliation modes.
- `tests/banking-integration.php`: adapt only synthetic fixture passwords, throttle storage and withdrawal confirmations to the new mandatory guard; subprocesses inherit private fixture credentials without command-line password arguments.
- Plan: `docs/superpowers/plans/2026-11-22-withdrawal-password.md`. No unrelated application changes.

The existing five-attempt/five-minute owner-bound persistent throttle is shared across Top Up and Withdrawal. Current passwords are never added to URLs, transaction records or history. Expiry, cancel and simulated decline retain their existing lifecycle without wallet movement. Already completed requests remain idempotent.

## Isolation and fresh results

Private evidence root (`E`): `C:\MariaDB_Recovery\GigHub_Clean_Test\private\withdrawal-password-20261122`.

Tests used only the previously approved synthetic database `gighub_bank017_261120015819f21d`, restricted account `gh_bank017_261120015819f21d@127.0.0.1`, clean MariaDB port 3309. Exact instance/datadir/account/grants checked before fixtures and workers. No development-config fallback. No restored backup database was used. The Banking-specific previously approved harness is retained rather than introducing a new generic schema-test setup.

The three candidate files were tested first in `C:\Projects\GigHub-banking-http-022`, whose private configuration points solely to this synthetic database. HTTP used an owned PHP server on **127.0.0.1:18747**, dedicated sessions and throttle storage, never normal Apache. Only these three candidate files were then installed into normal source using same-volume `File.Replace`, checking original and installed hashes and preserving originals privately. No service restart.

| Check | Fresh result | Evidence |
| --- | --- | --- |
| Regression against original source | Expected FAIL, exit 255: passwordless service withdrawal succeeded | `E\red\command.json`, `service-results.json` |
| Focused service/password/transaction checks | **44 PASS**, exit 0 | `E\green\command.json`, `service-results.json` |
| Real HTTP/controller checks | **72 PASS**, exit 0 | `E\http-command.json`, `http-results.json`, `test-http.py` |
| Alternate/tampered HTTP submissions | **16 PASS**, exit 0 | `E\http-alternatives-command.json`, `http-alternatives-results.json`, `test-http-alternatives.py` |
| Existing affected Banking workflow | **31 PASS**, exit 0 | `E\integration-command.json`, `integration-output.txt` |
| Pure validation / receipt regressions | **31 / 28 PASS**, each exit 0 | `E\other-checks.json`; command outputs observed directly |
| PHP syntax and `git diff --check` | PASS | `E\other-checks.json`; unrelated existing CRLF warnings only |
| Independent focused review | No blocking findings; inspected source and 44+72 saved assertions, did not rerun them | `E\independent-review.json` |

**222 passing assertions** in the final successful runs, plus visual verification. Coverage: Client/Freelancer correct passwords, missing/null/empty/array/oversized/incorrect passwords, persistent throttle across new sessions, ownership and purpose-specific CSRF, anonymous POST, posted kind/amount/destination tampering, cancellation endpoint misuse, insufficient balance at Review and during competing withdrawals, repeated and concurrent confirmations, Top Up password regression. Rejected password/HTTP tests compare complete financial-table fingerprints before/after: banking transactions, wallets, wallet entries, escrows and disbursements unchanged. Pending requests remain pending after rejected confirmation.

An additional HTTP test initially expected 422 when misusing a confirmation token on the cancel endpoint. The application correctly returned **403 for wrong-purpose CSRF**. Only this incorrect test expectation was corrected; an additional valid-cancel-CSRF tampering check returned 422. Initial exit-1 evidence is preserved as `E\http-alternatives-initial-*`; affected focused checks were rerun successfully. No application safeguard was weakened.

Reproducible service invocation (PowerShell; no credentials printed):

```powershell
$env:GIGHUB_BANKING_TEST_CONFIG='C:\MariaDB_Recovery\GigHub_Clean_Test\private\banking017-runtime.json'
$env:GIGHUB_WITHDRAWAL_EVIDENCE='<new protected evidence directory outside the web root>'
$env:GIGHUB_BANKING_SOURCE_ROOT='C:\xampp\htdocs\GigHub'
& C:\xampp\php\php.exe tests/banking-withdrawal-password.php --run-isolated
```

Use a new evidence directory for a future authorized run; never overwrite this run's private credentials/evidence. `--state` and `--reconcile` are read-only modes. HTTP scripts are retained beside their evidence and require the reviewed isolated app/server configuration, not normal Apache. Recorded command files identify actual invocations and exit codes; do not rerun merely to reproduce this report.

## Desktop and mobile

Both synthetic roles verified in the actual browser at 1280×900 and 320×800. The final dialog labels/focus, hidden password, required blank validation, Go back/Escape and error presentation work; no mobile horizontal overflow. Wrong password shows the existing error, preserves pending status and clears the field. Screenshots: `E\client-desktop.jpg`, `client-mobile.jpg`, `freelancer-desktop.jpg`, `freelancer-mobile.jpg`, `freelancer-password-error.jpg`; observations in `visual-results.json`. No browser financial success was submitted; successful synthetic movements were tested via guarded service and HTTP checks. Non-JavaScript required field and server-side enforcement were tested through HTTP.

## Financial and operational preservation

Fresh development snapshots at 16:34:09 and 16:43:03 MYT match across all **35 tables / seven triggers**, schema definitions and data fingerprints. Combined schema/data SHA256 remains `bd535219ee8ffb61249c386ca25367f7ebc47e8a3325ed44539baa2f277494d8`. Runtime grant fingerprint and ignored normal configuration hash are unchanged. Wallet/ledger, Banking, escrow and disbursement reconciliation each have **zero violations**, both in development and the complete synthetic database. See `E\development-before.json`, `development-after.json`, `isolated-final-reconciliation.json`.

Normal Banking **enabled**, not suspended; Progressive Payments ON. Normal Apache PIDs 29452/36632 and clean MariaDB PID 8984 remain running, untouched. Normal health/login/jobs GETs return 200; anonymous Banking access redirects to login. The old normal browser login had expired when navigating, so fresh authenticated normal confirmation was **not executed or claimed**. No normal pending requests or financial POSTs were made. Candidate and installed hashes are identical; authenticated role-specific confirmation was verified in isolation. No migration, database privilege/account changes, helper changes, flag changes or Git mutations.

Owned isolated PHP server was stopped with Ctrl+C (process exit 1 expected on interruption), and port 18747 no longer listens. No retained files, accounts or databases deleted. Synthetic fixture user IDs **159–164** (expected failing run), **165–170** (successful service/HTTP/UI run), **171–173** (existing workflow) remain in the synthetic database; related fixture rows and private throttle evidence retained. Exact inventory: `E\fixture-inventory.json`. No real password-attempt records touched.

## SHA256 and limitations

| Application file | Installed SHA256 |
| --- | --- |
| `app/Services/WalletBankingService.php` | `6c64652d3eef3b26d484b0ecdf8e2b974b7563e8acbb5547837b6622781a2783` |
| `app/Controllers/BankingController.php` | `889423158888d2d2fb15eb56d27cbb78a0bb2bdaddd6d7f89f51da1dd51640b4` |
| `app/Views/banking/page.php` | `6e1c54107a51d4a2d58fffd5923de4b17dfe85dcf6b7c1a441c1e33000d676cb` |

Original/installed hashes and safe replacement evidence: `E\published-files.json`; tests/source manifest: `E\source-manifest.json`; evidence SHA256 manifest: `E\evidence-sha256.json` (excludes credentials, original source/configuration and mutable throttle/session files).

Ready for normal GigHub. Remaining coverage limits: no normal financial submission, no freshly authenticated normal confirmation, physical-device/other-browser/assistive-technology testing not performed. These are unexecuted checks, not discovered defects. No broad Banking/deployment hardening rerun or additional feature work required for this enhancement.
