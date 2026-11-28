# Phase 2.2 — Banking UI, HTTP integration and receipts

Implementation is prepared; Migration 017 deployment and development banking activation remain
unapproved. Development remains 34 tables/four triggers, progressive payments enabled and banking disabled.

## Application integration

BankingController uses the authenticated session owner, rejects Admin access, validates purpose-specific
CSRF and calls the existing transactional service. Bootstrap registers:

- GET /wallet/banking/new, review, show, history, receipt, print
- POST /wallet/banking/start, confirm, cancel

Routes are selected through ?route= as elsewhere in GigHub. Start accepts only the five validated
intent fields plus CSRF. Confirm accepts saved reference, an allowlisted simulator action and CSRF,
never posted money, owner or success state. All redirects are fixed local routes. GETs never move funds.

Wallet actions are hidden while banking is disabled, preserving the original demo-credit claim.
Client can top up or withdraw; Freelancer can withdraw only. Emergency suspension hides new-money
actions; direct owner cancellation/history/receipt access remains available. Normal disable blocks
new intents while allowing saved pending intents to finish. The disabled 34-table wallet does not
query the unapplied banking tables. No local configuration or progressive flag changed.

Wallet amounts and deltas use exact string formatting. Existing ledger pagination and authorized
job links are retained. Successful bank entries appear once in the ledger with transaction/receipt
links. Banking attempts lists only pending, failed, cancelled and expired intents, with explicit no
wallet movement language and separate pagination. No duplicate money-history union is introduced.

Forms use native POST as the essential non-JavaScript path. Vanilla JavaScript adds full-balance
copying, a native confirmation dialog and duplicate-submit suppression. Full balance remains subject
to the saved amount and server-side balance recheck. New CSS uses scoped selectors and GigHub tokens.

## Receipts

Successful owner-matched transactions require an exact matching immutable ledger before rendering.
Version 1 produces escaped, self-contained HTML with GigHub branding, public reference, type, UTC/MYT
completion times, exact MYR amount, immutable bank name/masked alias and explicit simulation notice.
No full alias, credentials, session data, internal paths or current wallet balance is included.

Download uses a fixed safe attachment filename; print uses inline HTML and the browser Print/Save
as PDF command. No PDF package or remote assets. Both retain no-store/nosniff; a receipt-only CSP
permits the exact fixed CSS hash and denies other content. Global CSP is not weakened.

## Static and offline verification

- Banking pure tests: 31 passed.
- Receipt pure tests: 18 passed.
- Existing offline wallet tests: 50 passed.
- Focused PHP/JavaScript syntax and Git whitespace checks passed.
- Integration source review found no critical issue in role/CSRF routes, disabled-schema handling,
  exact money, receipt CSP or non-JavaScript form submission. Source review is not browser proof.

## Outstanding Phase 2.1 checks completed in isolation

- Actual banking-service 1213 victim: four checks passed using a real InnoDB lock cycle, safe 503,
  explicit retry and one-to-one ledger reconciliation. The instrumentation rethrows the native PDO
  exception; it does not fabricate a SIGNAL or simulate a deadlock.
- Physical connection loss at COMMIT: four checks passed. A loopback TCP proxy forwarded COMMIT,
  consumed the MariaDB acknowledgement and physically closed the client connection before forwarding
  it. The service reported uncertainty safely; a fresh connection found succeeded and explicit retry
  created no second ledger entry or credit. This verifies one controlled lost-ack schedule, not every
  possible network failure.
- Independent dump/restore: synthetic database dump restored into another newly verified disposable
  target. All 35 table schema/index/FK/data fingerprints and seven trigger definitions matched.
  Dump completion, nonempty file and SHA-256 verified. SHA-256:
  83875eb4cf0b5c77417bbff3a30b63841009fc8456b06a7c3afbc01a1ea1f3d3
  Backup and credentials remain private, outside the repository; no development data was copied.

## Browser limitation

Computer Use refused the first Chrome action because it could not verify the current browser URL
confidently enough to enforce policy. Browser automation stopped; no alternate automation bypass
was attempted. The following remain NOT TESTED in a real browser: 320/375/768/1280px visual layouts,
200% zoom, long bank labels, keyboard focus/trapping/restoration, dialog Escape, JavaScript duplicate
prevention, full-balance click behavior, printed layout and CSP console behavior. HTTP tests and
static CSS/JavaScript inspection must not be presented as passing those visual/interaction checks.

## Deployment boundary

No development migration, grants, banking activation, claim cutover, financial fixtures, commit, merge
or push is authorized by this phase. Retain compatible code and old financial history. Obtain separate
controlled deployment approval for Migration 017 and scoped grant, then complete the outstanding
browser checks before considering activation. No additional migration beyond 017 is introduced.

## Files created or updated for Phase 2.2

- app/Controllers/BankingController.php
- app/Controllers/WalletController.php
- app/Core/Csrf.php
- app/Repositories/BankingTransactionRepository.php
- app/Services/WalletBankingService.php
- app/Services/BankingValidator.php
- app/Services/BankingReceiptRenderer.php
- app/Views/banking/page.php
- app/Views/banking/receipts/v1.php
- app/Views/client/wallet/show.php
- bootstrap/app.php
- public/index.php
- public/assets/banking.css
- public/assets/banking.js
- public/assets/wallet.css
- tests/banking-receipt-unit.php
- tests/wallet.php
- docs/phase22-banking-verification.md

Phase 2.1 files, Migration 017 and unrelated deferred entries remain in the working tree; this list
is the Phase 2.2 integration scope, not an instruction to stage all pending files.

## HTTP harness execution restriction

Automatic execution-policy review rejected a combined command that would create the full HTTP
acceptance script and a disposable-runtime flag-switch helper. The tool returned only generic
"blocked by policy" wording; no detailed reason was supplied and no harness file was created.
The rejected command was not retried using another mechanism. Narrower requests against the already
verified isolated listener are recorded separately; they do not constitute the full requested suite.
Normal-disable/emergency flag switching and other unexecuted cases cannot be marked passed based
only on the earlier service tests or source review.

## Final observed HTTP and financial results

Actual isolated production-bootstrap HTTP requests: **18 focused checks passed**.

| Case | Actual result | Expected result / status |
|---|---|---|
| Freelancer Top Up | 403 | Denied — PASS |
| Admin banking access | 403 | Denied — PASS |
| Invalid Start CSRF | 403 | Denied — PASS |
| Invalid amount | 422 | Validation error — PASS |
| Valid Client Start | 303 | Saved review redirect — PASS |
| Invalid Confirm CSRF | 403 | No confirmation — PASS |
| Cancel through Confirm purpose | 422 | Dedicated cancellation purpose required — PASS |
| Client top-up confirmation | 303 | Committed result redirect — PASS |
| Duplicate confirmation | 303 | Saved result, no duplicate movement — PASS |
| Owner receipt download | 200, attachment | Successful owned receipt — PASS |
| Receipt alias privacy | Masked alias only | No full synthetic alias — PASS |
| Other owner's receipt | 404 | Denied — PASS |
| Safe response headers | no-store, no-cache, must-revalidate; nosniff | PASS |
| Client withdrawal | Committed result | Available-balance debit — PASS |
| Successful result refresh | 200 | Read-only saved result — PASS |
| Printable receipt | 200, inline | Printable HTML — PASS |
| Attempts history | Excludes successful transaction | No duplicated money movement — PASS |
| Receipt CSP | Exact style hash | No global unsafe-inline — PASS |

The initial strict equality assertion for Cache-Control failed because PHP appends no-cache and
must-revalidate. Inspection confirmed no-store is present; token-based validation passed. This was
a test expectation mismatch, not an application defect.

Full HTTP coverage remains incomplete: Freelancer withdrawal, synthetic-alias rejection, cancellation,
decline, expiry, normal-disable/emergency-suspension switching, full pagination and negative-amount
variants were not all executed through HTTP. Corresponding backend cases have service-level coverage,
which is not a substitute for the remaining HTTP and browser checks. No full HTTP suite pass is claimed.

Fresh CLI regressions: 31 restricted banking checks and 28 legacy/progressive financial checks passed.
The isolated listener on 18747 and fault proxy on 18749 were stopped and their absence verified.
Disposable resources, backup and private evidence are retained; no credentials are published here.
Final read-only development verification found 34 tables/four triggers and matching row fingerprints
for every original table. Effective banking remains false; progressive remains true. Git HEAD, main
and stable tag references remain unchanged; staging is empty. No development data/schema/grants writes.

Verified isolated backup: C:/MariaDB_Recovery/GigHub_Clean_Test/backups/banking022-isolated-gighub_bankrestore_2611200213534fa8.sql

No development grant changes were executed. An initial grant-fingerprint baseline was not recorded,
so an independent before/after grant equality comparison is not claimed.
