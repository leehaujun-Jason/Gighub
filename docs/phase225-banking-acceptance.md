# Phase 2.2.5 — isolated banking HTTP and manual acceptance

Prepared 20 November 2026. **Development deployment is not approved. Real browser acceptance is pending.**
This guide uses disposable accounts and simulated money only. Do not follow these tests on the normal
Apache GigHub site or against `gighub_dev`.

## 1. Start here

- Test homepage: <http://127.0.0.1:18747/>
- Login: <http://127.0.0.1:18747/?route=/login>
- Client Wallet: <http://127.0.0.1:18747/?route=/client/wallet>
- Freelancer Wallet: <http://127.0.0.1:18747/?route=/freelancer/wallet>
- Banking Attempts: <http://127.0.0.1:18747/?route=/wallet/banking/history>
- Private manual account file: `C:\MariaDB_Recovery\GigHub_Clean_Test\private\banking225-manual-accounts.txt`.

Open the private account file in Notepad. Use the email/password under the named account. No password,
cookie or token belongs in a screenshot, Git file, issue or acceptance report. The JSON companion
`banking225-accounts.json` also contains separate HTTP automation accounts; do not use those manually.

The listener is running in the background on loopback only, process **23472**. PID alone is not a future
authorization to stop another process: check its command line, executable and listener ownership first.
Application copy: `C:\Projects\GigHub-banking-http-022`, public document root `public`.
Session and storage root: `C:\MariaDB_Recovery\GigHub_Clean_Test\private\banking022-http`.
This copy loads only `C:\MariaDB_Recovery\GigHub_Clean_Test\private\banking022-http.local.php` as its
local configuration. **Do not edit `C:\xampp\htdocs\GigHub\config\local.php`.**

The account file inherits access only for Acer, SYSTEM and Administrators; no Everyone/Users grant
was found. The test server is not Internet hosting and should be stopped after manual acceptance.
Resources are retained; there is no automatic fixture deletion or database reset.

## 2. Isolation verification

Before fixture creation, the restricted runtime connection was checked against:

| Property | Actual verified value |
|---|---|
| Database | `gighub_bank017_261120015819f21d` |
| Server | MariaDB 10.4.32, `127.0.0.1:3309` |
| Datadir | `C:/MariaDB_Recovery/GigHub_Clean_Test/data/` |
| Runtime account | Dedicated `gh_bank017_261120015819f21d@127.0.0.1` |
| Schema | 35 tables, seven triggers; Migration 017 present |
| Configuration | Banking enabled, emergency suspension off, SMTP disabled |
| Sessions | Unique `GHBANK022SESSID` cookie; isolated session directory |
| Private files | Separate avatar/chat/marketplace/evidence directories outside public roots |

The runtime uses the production bootstrap copied into the isolated tree. Database factories read its
same server-side configuration; the original local credentials were not copied. No secondary application
connection is configured for `gighub_dev`. Administrator credentials were used only by the private CLI
fixture procedure; HTTP uses the restricted runtime account. No SMTP delivery was attempted.

## 3. Actual HTTP results in this phase

These were native HTTP requests with sessions and actual form CSRF tokens, not source-inspection claims.
Successful native POSTs redirect to GET (303, followed by the HTTP client to 200). Automation accounts
are distinct from the untouched manual accounts below.

| ID | Result | Observed HTTP/application result |
|---|---|---|
| H01 | PASS | Freelancer withdraws RM25.00; committed result 200; wallet/ledger RM80.00 -> RM55.00, exactly one -25.00 entry |
| H02 | PASS | Freelancer Top Up GET returns 403 |
| H03 | PASS | Admin banking history returns 403 |
| H04 | PASS | Numeric real-looking account reference returns 422; no new financial movement |
| H05 | PASS | Negative amount returns 422 |
| H06 | PASS | Scientific notation amount returns 422 |
| H07 | PASS | Three fractional digits return 422 |
| H08 | PASS | Client withdraw RM101.00 from RM100.00 reaches Failed/insufficient outcome; no ledger movement |
| H09 | PASS | Dedicated Cancel POST records Cancelled, not a withdrawal/credit |
| H10 | PASS | Simulate Decline records Failed, no ledger movement |
| H11 | PASS | Banking Attempts first page exposes Next after 21 non-success requests |
| H12 | PASS | Second page exposes Previous and returns 200 |
| H13 | PASS | Another Client requesting the pending transaction returns 404 |
| H14 | PASS | Another Client requesting its receipt returns 404 |
| H15 | PASS | Client Top Up RM10.00 commits successfully |
| H16 | PASS | Repeating the same confirmation returns the committed result |
| H17 | PASS | Owner receipt returns 200, attachment filename, no-store cache token and nosniff |
| H18 | PASS | Receipt contains simulation warning and masked reference; full synthetic reference absent |
| H19 | PASS | Receipt CSP has a fixed SHA-256 style hash, without unsafe-inline |

Read-only financial checks confirmed rejected inputs and H08–H10 left automated Client wallet/ledger
at RM100.00; H15–H16 must leave exactly RM110.00 with one +10.00 banking entry. Pagination requests
are pending intents only, with no financial movement. The final reconciliation check is recorded below.

Earlier Phase 2.2's 18 HTTP checks remain historical evidence, not additional newly executed cases.
No destructive failure injection was repeated in this phase.

## 4. Blocked and unexecuted checks

The earlier combined HTTP-suite/isolated-flag-helper creation was rejected by execution policy with
the generic reason `blocked by policy`. It was not retried through another tool, shell, encoding,
wrapper or execution mechanism. This phase used narrower permitted HTTP requests without that helper.

Normal-disable and emergency-suspension HTTP checks require manual steps M below; no automated flag
switch was performed. Natural ten-minute expiry is manual H. HTTP disabled-schema behavior against a
34-table runtime remains unverified: no development write test or privileged 34-table fallback was used.
Phase 2.2's source review/offline evidence for disabled-schema handling is not HTTP acceptance.
Computer Use URL-verification restrictions were not bypassed; visual/browser tests below are NOT TESTED.

## 5. Manual account baseline and order

Use the **manual** accounts from the private text file. All start verified/active with profiles; there
is no need for registration, email delivery or onboarding in this acceptance run.

| Account | Initial available balance | Initial ledger |
|---|---|---|
| manual_client | RM100.00 | One explicit synthetic fixture credit +100.00 |
| manual_freelancer | RM80.00 | One explicit synthetic fixture credit +80.00 |
| manual_other | RM0.00 | Empty |
| manual_admin | No banking access | Not a banking account |

These initial credits are isolated fixture setup, not proof that Freelancers can top up or claim
Client demo credit. They do not represent real funds. Manual accounts were not used by HTTP automation.
Run A–M once in order. If a case fails, stop and record actual balance/reference; do not repeat payment
creation to try to restore an expected balance. A repeated successful test would legitimately change it.

Keep a note of each public transaction reference and status, but never record CSRF/cookies/passwords.
For all forms use `DEMO-EXAMPLE123`, choose Maybank unless specified, and enter amounts without commas.
For comparisons, Wallet is the money ledger; Banking Attempts contains pending/failed/cancelled/expired
requests and labels them as having no wallet movement. A successful transaction is not listed twice.

## 6. Manual cases A–M

### A — Client Top Up success: RM100.00 -> RM150.00

1. Log in as manual_client. Open Wallet and confirm RM100.00.
2. Click Top Up. Choose Maybank, synthetic reference `DEMO-EXAMPLE123`, amount `50.00`.
3. Review transaction. The saved request is Pending; opening review must not credit the wallet.
4. Click Confirm demo payment and confirm the dialog. Expect the successful result.
5. Return to Wallet: RM150.00, one +RM50.00 Bank top-up ledger entry. Record reference A.
6. A successful owner receipt action must now be available.

### B — Decline: RM150.00 unchanged

Start a new Top Up for `10.00`, reach the saved review, then click Simulate decline.
Expect Failed, no successful receipt, no new wallet ledger row, and a Banking Attempts entry.

### C — Cancel a saved pending intent: RM150.00 unchanged

Start a new Top Up for `10.00` and click Review transaction. On the saved Pending review, click
**Cancel transaction**. Expect Cancelled, no ledger movement and no successful receipt. Merely clicking
Cancel on the initial input form is not this test: that link has not created a saved transaction.

### D — Client Withdrawal: RM150.00 -> RM130.00

Open Withdraw, select CIMB Bank, enter the synthetic reference and `20.00`, review then confirm.
Expect Succeeded, wallet RM130.00, one -RM20.00 Bank withdrawal entry and a receipt. Escrow must not be
subtracted again; this account's fixture balance is the available balance.

### E — Freelancer Withdrawal: RM80.00 -> RM65.00

Log out and sign in as manual_freelancer. Wallet must show Withdraw and no Top Up.
Withdraw `15.00`, review and confirm. Expect Succeeded, RM65.00 and exactly one -RM15.00 ledger entry.

### F — Full available withdrawal: RM65.00 -> RM0.00

As the Freelancer, open Withdraw and click Withdraw full available balance. The amount must become
`65.00`. Review, check the frozen amount, then confirm. Expect Succeeded, RM0.00 and one -RM65.00 entry.
With JavaScript disabled the convenience button is hidden; entering `65.00` manually must still work.
Do not use both paths as two separate payments.

### G — Insufficient balance: Client RM130.00 unchanged

Return to manual_client. Start a withdrawal of `130.01` and confirm the saved request.
Expect Failed with insufficient-balance feedback, no withdrawal ledger entry, and wallet RM130.00.
Also try `0`, `-1`, `1e3`, `1.001`, and account reference `123456789`: expect validation errors, not money
movement. Stop correcting a request after it has already succeeded; start a new form only when intended.

### H — Expiry: Client RM130.00 unchanged

Start a Top Up `5.00` and save its Pending review. Note the creation time and reference. Wait at least
11 minutes without confirming, then refresh the review URL. Expect Confirmation window expired; GET
does not update the stored state or credit money. Click Cancel transaction to materialize Expired.
Expect no ledger entry or success receipt. Do not change system time or update database timestamps.

### I — Refresh and duplicate confirmation: RM130.00 -> RM140.00 only once

Start and confirm a Top Up `10.00`. Record reference I. Expect RM140.00 and exactly one +RM10.00 entry.
Refresh the successful result several times: balance must remain RM140.00. Reopening the same review
should show/redirect to the committed result. If the browser offers resubmission of the original POST,
resubmitting the **same** request must not add credit. Do not open a fresh form: that has a new request key.

### J — History

Client Wallet should reconcile +100.00 fixture +50.00 A -20.00 D +10.00 I = **RM140.00**.
Successful A/D/I each appear once with transaction/receipt links. Banking Attempts should contain
B Failed, C Cancelled, G Failed and H Expired, all with no wallet movement; A/D/I must not be duplicated
there. Freelancer history should reconcile +80.00 fixture -15.00 E -65.00 F = **RM0.00**.
The separate automated accounts have enough pending attempts to exercise pagination, already checked
by HTTP; do not add 20 manual payment attempts solely to force a Next link.

### K — Receipts

As each owner, download successful A/D/I and E/F receipts. Expect an HTML attachment named with its
transaction reference. Open it locally: GigHub branding, reference, type, exact MYR amount, UTC/MYT
completion time, chosen bank, masked reference, successful status and explicit SIMULATED notice.
There must be no password/session/token/internal path, full synthetic account alias or current wallet balance (the public transaction reference must appear).
Use Print / Save as PDF, then browser Ctrl+P and Save as PDF. Check the preview before saving.
Failed, cancelled, expired and pending requests must not offer a successful receipt.

### L — Unauthorized access

1. Copy A's public transaction/receipt URL only. Log out, then log in as manual_other.
2. Open those URLs: expect 404 without another person's details; never change the owner by a URL parameter.
3. Log in as manual_freelancer; direct Top Up URL `?route=/wallet/banking/new&kind=top_up` must return 403.
4. Log in as manual_admin; direct Banking Attempts URL must return 403. Admin has no banking-on-behalf.
5. Log out and open a banking URL: expect login redirection. Log back in as manual_client for M.

### M — Normal disable and emergency suspension (isolated configuration ONLY)

This is manual configuration, not an automated flag-helper workaround. Keep a copy of the original
isolated file before editing. Open `C:\MariaDB_Recovery\GigHub_Clean_Test\private\banking022-http.local.php`
in a text editor. Locate the existing `simulated_banking` array; change only its boolean values:

```php
'simulated_banking' => array (
    'enabled' => true,
    'suspended' => false,
    // Keep the existing intents_per_minute and every other setting intact.
),
```

Never insert a duplicate array or modify database credentials, SMTP, storage or progressive settings.
This file belongs to the isolated copy; the real application's local.php is a different file.

1. With true/false, create a Client Top Up `1.00` and save the Pending review. Wallet remains RM140.00.
2. Set enabled=false, suspended=false; save, then refresh. New Top Up/Withdraw forms must return 503;
   Wallet should preserve existing demo-credit eligibility without competing new-money actions. These fixture accounts may show a claimed badge rather than a claim button. **Do not claim additional credit.**
3. Confirm the already saved Pending request: normal disable permits servicing it. Expect Succeeded,
   exactly one +RM1.00 ledger entry and Client **RM141.00**. Existing receipts/history remain readable.
4. Restore true/false, start another Top Up `1.00` and save its Pending review. Do not confirm yet.
5. Set enabled=true, suspended=true and save. Refresh. New requests and pending confirmation are
   unavailable; confirmation controls are disabled. History/previous successful receipts remain readable.
6. Cancel the Pending request using Cancel transaction: expect Cancelled and still RM141.00, no new ledger.
7. Restore enabled=true, suspended=false. Refresh Wallet. Leave the environment in this state.

Use a normal reload after each save. The PHP development listener does not require an Apache restart.
If there is a syntax error or unexpected behavior, stop and retain the pending reference; do not edit
the real application's configuration or bypass protections. Record M as FAIL/BLOCKED as appropriate.

## 7. Responsive and accessibility checks

Use Chrome on the isolated URL only. Press F12, then Ctrl+Shift+M for the device toolbar. Select
Responsive, set width to **320**, **375**, **768**, then **1280** pixels, and use a representative height
such as 900. Inspect Wallet, input form, saved review/dialog, status, attempts and printable receipt.

- No horizontal page overflow, clipped amounts/actions, overlapping labels or inaccessible dialog buttons.
- Bank names including Hong Leong Bank/Public Bank remain readable; do not modify the catalogue for a test.
- Full-balance button fills the exact balance and is not mistaken for submission.
- Error feedback is visible and tied to the relevant form; errors do not imply a payment succeeded.
- Ctrl+plus to **200% browser zoom**; check the same controls, then Ctrl+0 to restore.
- Keyboard only: Tab/Shift+Tab in logical order, visible focus, Enter/Space to activate controls.
- On Confirm, focus enters the dialog; Tab remains inside it. Escape/Go back closes it and restores focus
  without submitting. Confirm executes one POST; rapid repeated activation must not create duplicate money.
- F12 Console: inspect for CSP errors while using forms/dialog/receipt. Do not paste credentials or tokens.
- Disable JavaScript in DevTools, reload a new form, and verify essential native review/confirm/cancel
  controls remain usable. Restore JavaScript afterward; use a new account/reference only intentionally.
- Ctrl+P receipt preview: readable amounts, warning and reference, no clipped columns or remote assets.

These are manual checklist items, not automated visual PASS claims. Do not modify balances merely to
repeat a layout check: existing form/review/result/print URLs can be inspected without new payments.

## 8. PASS/FAIL sheet

| Case | Expected final Client / Freelancer MYR | Result (PASS/FAIL/BLOCKED/NOT TESTED) | Reference / safe notes |
|---|---|---|---|
| A | 150.00 / 80.00 | NOT TESTED | |
| B | 150.00 / 80.00 | NOT TESTED | |
| C | 150.00 / 80.00 | NOT TESTED | |
| D | 130.00 / 80.00 | NOT TESTED | |
| E | 130.00 / 65.00 | NOT TESTED | |
| F | 130.00 / 0.00 | NOT TESTED | |
| G | 130.00 / 0.00 | NOT TESTED | |
| H | 130.00 / 0.00 | NOT TESTED | |
| I | 140.00 / 0.00 | NOT TESTED | |
| J/K/L | 140.00 / 0.00 | NOT TESTED | |
| M | 141.00 / 0.00 | NOT TESTED | Restore true/false |
| 320 / 375 / 768 / 1280 | No change | NOT TESTED | |
| 200% zoom / keyboard / focus / Escape | No change | NOT TESTED | |
| CSP / no-JS / receipt printing | No change except explicitly approved test payment | NOT TESTED | |

Report a defect with the case, actual/expected balance, public reference, status, safe screenshot and
whether money appeared once or more. Redact emails if sharing publicly and never include secrets.

## 9. Financial and development preservation results

Final verification must reconcile every isolated wallet to its ledger, match each successful banking
intent to exactly one owned/signed ledger entry, ensure non-success intents have none, reject negative
balances and verify escrow conservation. Manual account initial balances must still be RM100.00/RM80.00
before the user starts. These checks are read-only; no ledger repair or record deletion is authorized.

Development baseline remains 34 tables/four triggers, progressive creation on and banking off. Migration
017 was not deployed, grants were not changed, private attachments/backups were retained and the old
demo-credit claim was not retired. Final row fingerprints and Git references are recorded after execution.

## 10. Remaining deployment gates

Complete and report A–M plus responsive/accessibility acceptance. Resolve genuine defects and the
unverified 34-table disabled-runtime HTTP case using an approved isolated procedure. Then separately
review/approve Migration 017 deployment, table-level grants, backup-helper inventory changes and cutover.
No result in this guide authorizes development deployment, activation, demo-credit retirement or Git push.

## Interrupted-session recovery check

The guide was saved through section 10, including all A–M scenarios and the result sheet. The
interruption left section 9's final reconciliation/fingerprint write-up incomplete; it is not a fresh
PASS claim. The 19 HTTP results above are retained historical results and were not rerun.

On resumption, a read-only check confirmed the listener remains on 127.0.0.1:18747, login returns200,
and the existing isolated configuration still targets gighub_bank017_261120015819f21d on3309.
All four manual accounts are active/verified. Client remains100.00, Freelancer80.00, other0.00.
The private credential files remain present; no credentials were printed. No flag or database writes
were performed. Full final reconciliation and development fingerprint comparison remain uncompleted.

For optional non-JavaScript payment checks, use manual_other AFTER case L, with a separately recorded
RM1 top-up. Do not perform extra payments using the A–M Client/Freelancer accounts: that would invalidate
the guide's deterministic running totals. Browser checks, natural expiry, flag switching and disabled
34-table HTTP behavior remain NOT TESTED; the prior automation restrictions remain BLOCKED.
