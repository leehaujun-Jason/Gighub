# Phase 2.2.6 — banking UI, password confirmation and history

Prepared 20 November 2026. The owner reported Phase 2.2.5 manual acceptance as overall PASS.
That is historical acceptance, not a claim that the newly refined UI has passed browser testing.
Migration 017 deployment and banking activation in `gighub_dev` remain unapproved.

## Changes and files

- `app/Controllers/BankingController.php`, `app/Core/Csrf.php`: authenticated owner routing,
  dedicated Top Up password-confirmation CSRF purpose, bounded request fields and safe feedback.
- `app/Services/WalletBankingService.php`, `BankingValidator.php`,
  `BankingPasswordThrottle.php`, `app/Repositories/BankingTransactionRepository.php`: current-balance
  Review validation, authoritative final checks, existing-password verification and bounded attempts.
- `app/Views/banking/page.php`, `public/assets/banking.js`, `banking.css`: prominent exact balance,
  accessible retained-value errors, one Top Up password dialog/native form fallback, no Decline action.
- `app/Repositories/WalletRepository.php`, `app/Controllers/WalletController.php`,
  `app/Views/client/wallet/show.php`, `public/assets/wallet.css`: separate Banking and Escrow containers,
  independently paged financial rows, distinct non-success banking attempts and original wallet credits.
- `bootstrap/app.php`, `config/defaults.php`, `config/local.example.php`: shared composition and
  private password-attempt directory configuration; defaults remain disabled/fail closed.
- `tests/banking-integration.php`: two old insufficient-balance expectations now assert rejection
  at Review, as requested, rather than creation of an already-invalid pending withdrawal.
- `tests/wallet.php`: historical credit label expectation updated to match its accurate presentation.

No new banking password column, financial schema change, migration or framework was introduced.
These files include continuing uncommitted Phase 2 work; this is a scope inventory, not a staged diff.

## Amount validation

Both Top Up and Withdrawal forms display the authenticated owner's available balance using exact
MYR strings. Top Ups accept RM1.00–RM10,000.00; withdrawals accept RM0.01 up to the current available
balance. Escrow has already been debited from that available balance and is not subtracted twice.

JavaScript uses exact decimal/integer handling to improve feedback. Server Review independently
validates the amount; over-balance withdrawals now return 422 before inserting a pending intent.
The input values remain present with an accessible error so the user can correct them. No money is
reserved at Review. Final confirmation rechecks saved limits and locks/rechecks the actual wallet;
another legitimate financial operation may have changed the balance since Review.

## Top Up login-password confirmation

This is the user's **GigHub login password**, never a real bank password, PIN or OTP.
The existing saved pending intent remains the financial source of truth. Top Up confirmation uses
the `banking_topup_confirm` CSRF purpose and verifies the existing password hash with `password_verify`
inside the authorized transaction before crediting the wallet. The sender/owner comes from the session.
No plaintext password is added to transactions, URLs, history, responses or application logs.

JavaScript moves the password field into the existing native dialog, avoiding a second redundant
confirmation dialog. Closing/Go back/Escape must leave the saved intent pending and send no request.
Without JavaScript, the password field remains part of the native POST form. Withdrawal retains
its prior confirmation flow and does not acquire a login-password requirement.

Wrong passwords return validation feedback and must leave the wallet, banking ledger and pending
status unchanged. Confirmation remains atomic, expiry-aware and idempotent; a terminal duplicate
returns its stored outcome without creating another credit. A correct password cannot revive an
expired transaction. All authorization, role, CSRF and stored-intent checks remain server-side.

### Password-attempt storage and deployment requirement

`simulated_banking.password_throttle_directory` must name an existing private writable directory outside
the application checkout/webroot. The default is empty and fails closed; the safe example is a placeholder.
There is no fallback that omits password verification when this directory is unavailable.

The throttle permits five pending, nonexpired password confirmations per owner in a rolling 300-second
window; correct attempts also count to bound password-hash CPU work. A sixth attempt returns 429.
Session and locked private-file records prevent a fresh login session from resetting the limit.
The file contains timestamps, not passwords; its owner filename is hashed. This is not an account
lockout: ordinary login still works. Wait five minutes rather than deleting throttle records to retry.

Only the isolated configuration was given a path during verification:
`C:/MariaDB_Recovery/GigHub_Clean_Test/private/banking022-http/password-attempts`.
Before any separately approved development activation, provision/configure equivalent restricted storage
for the actual runtime identity. No development configuration or grants were changed here.

## History and review actions

**Banking Transactions** shows successful bank top-ups/withdrawals from the immutable wallet ledger,
with owner transaction and receipt links. Pending/failed/cancelled/expired attempts are separate and
explicitly identify no wallet movement; successes are not duplicated as attempts.

**Escrow Transactions** retains funding, milestone/final payments, cancellation refunds and dispute
settlements with authorized job links. Its labelled Historical wallet credits subsection retains
original `demo_credit` entries and amounts, never relabelling them as bank deposits.

`bank_page` and `escrow_page` are independent. Each navigation link preserves the other container's
page. A metadata-only schema capability check allows existing bank history/receipt links to remain
available when new banking creation is normally disabled. It does not query missing banking columns
on a 34-table pre-Migration-017 installation. Feature flags still control creation, not old ledger data.

The review UI has Confirm and Cancel transaction; **Simulate Decline is removed from the UI**.
The backend's failed/declined states and historical rows remain supported. Cancel has its own CSRF
purpose, never reverses a successful payment and does not require a password to cancel pending work.

## Isolated verification environment

- Actual application bootstrap served from `C:\Projects\GigHub-banking-http-022\public`.
- Listener: <http://127.0.0.1:18747/>; login <http://127.0.0.1:18747/?route=/login>.
- Dedicated restricted runtime account on verified `127.0.0.1:3309`, clean MariaDB 10.4.32 datadir.
- Disposable schema `gighub_bank017_261120015819f21d`, 35 tables/seven triggers.
- Separate session files/cookie, private storage and password-attempt directory; SMTP disabled.
- Ignored isolated config remains separate from original `config/local.php`; no development fallback.
- New Phase 2.2.6 synthetic accounts only. Older manual-acceptance accounts were not used for writes.
- Private credentials: `C:\MariaDB_Recovery\GigHub_Clean_Test\private\banking226-http-accounts.json`.
  Do not publish or paste this file. It also identifies the separate pagination fixture accounts.

The existing loopback listener remains available for owner visual retesting. Its original PID is 23472;
check actual process/listener ownership before any future stop. Private resources/backups are retained.

## Actual HTTP results

Requests below used native HTTP, real sessions and extracted form CSRF tokens. They did not run
JavaScript or a visual browser. Successful POST redirects were followed to the resulting 200 page.

| ID | Result | Observed behavior |
|---|---|---|
| U01 | PASS | Client Top Up shows RM200.00 available balance |
| U02 | PASS | Freelancer Withdrawal shows RM80.00 available balance |
| U03 | PASS | Top Up RM0.99 Review returns 422, entered value retained, accessible alert |
| U04 | PASS | Top Up RM10,000.01 Review returns 422 with retained value/alert |
| U05 | PASS | Withdrawal RM200.01 against RM200.00 returns 422 before a pending intent exists |
| U06 | PASS | Saved review exposes GigHub login-password fallback and contains no Simulate Decline |
| U07 | PASS | Incorrect password returns 422 and is not echoed |
| U08 | PASS | Invalid dedicated Top Up CSRF token returns 403 |
| U09 | PASS | Another Client's review URL returns 404 |
| U10 | PASS | Correct GigHub password confirms by native non-JavaScript POST |
| U11 | PASS | Duplicate correct-password confirmation returns prior committed success |
| U12 | PASS | Another Client's successful receipt URL returns 404 |
| U13 | PASS | Five incorrect pending password confirmations each return 422 |
| U14 | PASS | Sixth attempt, even with correct password, returns 429 |
| U15 | PASS | Fresh successful login does not reset the owner's banking throttle; confirmation remains 429 |
| U16 | PASS | Correct-password POST for a separately inserted expired synthetic intent records Expired, no payout |
| U17 | PASS | Native Cancel POST needs no password and records Cancelled |
| U18 | PASS | Wallet response contains distinct Banking Transactions and Escrow Transactions containers |
| U19 | PASS | Bank page 2 contains one bank movement while Escrow page 1 retains 20 movements |
| U20 | PASS | Escrow Next preserves bank_page=2 |
| U21 | PASS | Escrow page 2 contains one funding movement plus a separate credit subsection while bank page 1 retains 20 movements |
| U22 | PASS | Banking Next preserves escrow_page=2 |
| U23 | PASS | Original fixture demo credit appears as demo_credit +RM200.00 in its own subsection |
| U24 | PASS | Freelancer native withdrawal still succeeds without a newly added password requirement |

Read-only SQL after U03–U07 verified only the one valid saved intent existed, it remained Pending,
the wallet was RM200.00 and there were zero bank ledger rows. Final expected fresh-account balances:
Client RM210.00 (one +10.00 success), Freelancer RM75.00 (one -5.00 success), other Client RM0.00
(throttled pending intent, no credit). Expired/cancelled requests have no bank ledger rows.

Pagination used a separate fresh owner with a RM200.00 fixture credit, 21 genuine RM1.00 banking
credits through the trusted isolated service API, and 21 genuine RM1.00 legacy escrow funding calls.
Its available balance remains RM200.00; financial rows, links and independent pages were exercised.
These are synthetic test records, not edits to pre-existing contracts or financial history.

One initial pagination assertion expected the historical credit to be a second escrow table row.
Inspection showed the required separate subsection; the test expectation was corrected, with no
application workaround or invented PASS. Wrong-password/throttle tests were checked before success
or in a separate owner so successful checks were not accidentally bypassing a rate limit.

## Regression and integrity results

- Existing isolated banking integration: **31 passed**. The two deliberate test changes assert the new
  required Review-time insufficient-balance rejection; concurrent final-confirmation overdraw checks remain.
- Existing isolated legacy/progressive suite: **28 passed**, including legacy full settlement,
  progressive milestone/final payments, remaining-only cancellation and both dispute outcomes.
- Final read-only checks: every isolated wallet matches its signed ledger sum; no negative balance;
  each successful bank intent has exactly one matching owned/signed ledger entry; unsuccessful
  intents have none; escrow conservation passes. The new Client/Free/other/pagination fixture balances
  are RM210.00/RM75.00/RM0.00/RM200.00 respectively, as expected.
- Development data and SHOW CREATE schema fingerprints, sanitized user/schema/table/column privilege
  metadata and ignored local.php hash all match the private pre-test baseline. Development retains
  **34 tables/four triggers, banking OFF and progressive payments ON**.
- Actual metadata-only capability calls returned true using the restricted 35-table runtime and false
  using the normal application account on the 34-table development database. These were SELECT-only
  checks, not a claim that a complete 34-table HTTP banking workflow was exercised.
- Git HEAD, current feature branch, main and `stable-fyp-phase-f2` references match the baseline.
  No staging, commit, merge, push, reset, clean or history rewrite occurred.
- No new schema or financial deployment is part of this refinement.

The 31-test suite retains its focused isolated timeout/concurrency regression. No additional physical
COMMIT interruption or destructive financial-failure campaign was introduced for this UI refinement.
The new throttle directory's effective ACL contains only SYSTEM, Administrators and Acer. The running
listener was rechecked at `127.0.0.1:18747`, PID23472, and was deliberately left available for manual retest.
No new application defect was found by these HTTP/SQL checks; visual/JavaScript acceptance is pending.

## Manual browser retest still required

Computer Use restrictions and the earlier rejected combined HTTP-suite/flag-helper operation were
not bypassed. No alternative tool, shell, encoding or wrapper retried that blocked workflow. The
narrow permitted HTTP checks above do not establish visual, focus, JavaScript or browser-zoom behavior.

Use the existing private manual accounts for read-only visual checks, or the new Phase226 private
accounts for explicitly recorded disposable payments. Their current balances are noted above; do not
expect the original Phase225 A–M running totals after further testing. Wait five minutes before using
an account that was deliberately throttled. Never delete its attempt file as a test shortcut.

1. Open Top Up and Withdraw: check the prominent current available balance and readable limits.
2. Try below/above limits and over-balance withdrawal. Review must remain on the form, keep values,
   expose a clear error, and move focus to the invalid control/error without creating a pending request.
3. Save a valid Top Up. Confirm should open **one** password dialog labelled GigHub login password.
   No real bank credentials are requested. Close/Escape/Go back: no POST, no credit, saved intent remains.
4. Enter a wrong password: clear error, password not echoed. Enter the actual GigHub password for a
   new explicit payment: one credit only. Repeated submission/refresh must not duplicate it.
5. Inspect withdrawal confirmation: retain the existing flow without a new login-password requirement.
6. Inspect the two history containers, original credit subsection, attempt status distinction and links.
   Use the private pagination account for actual independently paged rows without creating new payments.
7. Confirm no Simulate Decline action remains. Cancel pending work once and again: no money movement;
   cancel must not reverse a prior success.
8. Chrome F12 -> device toolbar -> Responsive: inspect widths **320, 375, 768, 1280** pixels. Check no
   clipped controls, long bank labels, overlapping balance text or offscreen password-dialog buttons.
9. Test **200% browser zoom**, keyboard Tab/Shift+Tab order, visible focus, dialog focus containment,
   initial focus and focus restoration. Escape must close without submitting or cancelling the intent.
10. Inspect browser Console for CSP errors. The native no-JavaScript form path was exercised by HTTP;
    also disable JavaScript in DevTools, reload and visually verify its password field/labels/confirmation.
    Restore JavaScript afterward. Record each extra payment/reference instead of assuming zero effect.

Record PASS/FAIL/BLOCKED for each visual item with expected/actual behavior and safe screenshots.
Do not include passwords, tokens, cookies or private account files. Browser and responsive results
remain **NOT TESTED** until the owner supplies the new manual results.

## Deployment boundary

No Migration 017 deployment, runtime grants, banking activation, demo-credit retirement, progressive
flag change, Git commit/merge/push or history rewrite is authorized by this work. The required private
password-attempt directory must be included in the later controlled deployment/activation review.
Wait for manual UI acceptance and separate deployment approval.
