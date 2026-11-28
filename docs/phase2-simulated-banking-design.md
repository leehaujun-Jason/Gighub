# Phase 2.0 — Simulated banking and wallet architecture

**Status: Phase 2.1 backend implementation approved; development deployment and activation remain unapproved.**
Reviewed 20 November 2026 against Phase 1 commit `c6c53bbcdd57d6408b4559eb978e6e4f8952dd05`.
Read-only metadata confirms MariaDB 10.4.32 on loopback port 3309, development database
`gighub_dev`, 34 tables, four financial-history triggers and progressive creation enabled.
The Phase 2.0 review was read-only. Phase 2.1 prepares application/schema changes and rehearses only in an isolated synthetic environment; development records, grants and activation remain untouched.
All example banking data below is synthetic. This is an FYP demonstration, not a payment service.

## 1. Existing architecture and dependencies

| Writer / owner | Current responsibility | Phase 2 treatment |
|---|---|---|
| `WalletController`, `WalletService::claimDemoCredit`, `WalletRepository` | Client-only, CSRF-protected one-time RM10,000 credit; eligibility and wallet locks; balance plus `demo_credit` ledger row in one transaction/savepoint | Keep intact during replacement development; disable its UI and POST route only at an approved cutover |
| `WalletService::getWalletOverview` / `WalletRepository::ensureWallet` | Freelancer wallet GET initializes a missing zero-balance wallet; Client GET uses an in-memory zero fallback | Make the overview read-only for both roles; retain the same zero-balance/empty-history display; initialize on financial POSTs |
| `EscrowService::fundJob` / `EscrowRepository` | Locks Job and participants, verifies awarded bid, debits Client wallet, creates escrow and immutable funding entry; freezes progressive schedule | Preserve financial behavior; concurrent withdrawal must use the same wallet-row lock |
| `EscrowService::fundingPreview` | Ensures a Client wallet during a funding GET | Make the preview read-only too; funding POST retains initialization under existing locks |
| `SubmissionService::approveMilestone` | For progressive jobs, atomic approval and scheduled payment through the progressive allocator | Preserve stored-policy dispatch and transaction boundaries |
| `SubmissionService::approveFinalWork` | Progressive remainder payout and completion in the approval transaction; legacy approval has separate settlement | Preserve |
| `EscrowService::releaseEscrowAndCompleteJob` / `EscrowRepository` | Legacy full-principal settlement; updates new legacy aggregates when present; rejects the progressive route | Preserve |
| `DisputeService::respondCancellation` / `DisputeRepository` | Legacy refund or progressive remaining-only refund, history and notifications | Preserve; bank withdrawals never edit these records |
| `DisputeService::resolveDispute` / `DisputeRepository` | Admin refund/pay decision: remaining escrow only for progressive contracts | Preserve; Admin receives no banking-on-behalf capability |
| `ProgressiveEscrowService` / `ProgressiveEscrowRepository` | Caller-owned allocation, wallet credit, immutable disbursement and ledger, aggregate changes, job completion and payment notification | Preserve all operation keys, stage/terminal uniqueness and policy checks |
| Administrative migrations, private restore tools, seeds and isolated fixtures | Setup, metadata initialization or synthetic financial data outside normal requests | Never invoke as part of banking requests or automatically run against development |

The runtime writer search covered `app/` SQL against wallets, wallet_entries, escrows and
escrow_disbursements, including the dynamic allocator queries. Controllers/routes compose the services
in `bootstrap/app.php`. Services own transaction boundaries; repositories own prepared SQL.

`wallets.balance` is a materialized available balance; `wallet_entries` is its append-only accounting
history. Every wallet must reconcile to the signed sum of its entries. Funding already debits the
wallet: **do not subtract locked escrow a second time when calculating withdrawable balance**.
Locked escrow and a Freelancer's unearned future payments are informational, not spendable wallet funds.

Existing protection includes nonnegative wallet CHECK, unique operation keys, one historical demo
credit per user, conditional escrow/final-settlement uniqueness, disbursement uniqueness, restrictive
foreign keys, and UPDATE/DELETE rejection triggers on both financial-history tables.
Read-only privilege inspection confirms SELECT/INSERT/UPDATE on wallets and escrows, and only
SELECT/INSERT on wallet_entries and escrow_disbursements. No privilege changes are needed for those tables.

The shared wallet view is `app/Views/client/wallet/show.php`, used by both roles. Its ledger is paginated
at 20 rows, ordered by timestamp and ID. Its numeric presentation currently casts to float, and its
Freelancer description predates milestone payouts. Phase 2 should use exact string formatting and
describe milestone/final payments and refunds accurately without changing their accounting.

## 2. Proposed service boundaries and routes

Keep PHP/PDO, server-rendered templates, existing authentication/CSRF, design tokens and vanilla JS.
Add `BankingTransactionRepository`, `WalletBankingService`, a pure/local `SimulatedBankProvider`,
`DemoBankCatalogue`, `BankingValidator`, `BankingController` and `BankingReceiptRenderer`.
Reuse `PaymentMoney`; add narrow signed display formatting rather than passing negative ledger
values to its nonnegative `sen()` parser. Do not install a frontend framework or payment SDK.

Proposed route contracts (names are design proposals, not existing routes):

| Method | Route | Responsibility |
|---|---|---|
| GET | `/wallet/banking/new?kind=top_up` or `withdrawal` | Owner form; top-up denied to Freelancer on server |
| POST | `/wallet/banking/start` | Validate intent and create/reuse pending transaction |
| GET | `/wallet/banking/review?reference=...` | Owner-only simulated bank summary; no financial writes |
| POST | `/wallet/banking/confirm` | Confirm success or explicit simulated decline using a purpose-specific CSRF token |
| POST | `/wallet/banking/cancel` | Cancel pending transaction atomically |
| GET | `/wallet/banking/show?reference=...` | Owner-only canonical status; safe recovery after an uncertain response |
| GET | `/wallet/banking/receipt?reference=...` | Owner-only receipt for committed successful transaction |

Keep existing Client/Freelancer wallet routes and authorized job-return navigation. Never derive the
wallet owner, role, amount, bank or destination from a confirmation POST: load the saved owner-scoped intent.

## 3. Proposed top-up workflow

1. Active, verified Client selects an enabled demo bank and enters an exact MYR amount and synthetic
   account alias. Show a permanent SIMULATED / NO REAL FUNDS notice.
2. POST Start validates role, bank, amount and reference; creates a pending intent with a random public
   reference, request key, immutable request fingerprint, bank-name snapshot and expiry. No wallet credit.
3. Redirect to a same-origin simulated banking confirmation page. Clearly identify GigHub's simulator,
   not the actual bank. No external bank links, credentials, password, PIN, OTP or card forms.
4. Review bank, masked alias and amount. Offer **Confirm demo payment**, **Simulate decline**, and
   **Cancel**. The server interprets these allowlisted actions; it never trusts a posted success status.
5. Confirmation rechecks identity/role, pending state and expiry under locks; checks wallet overflow;
   atomically appends one positive ledger entry, credits the wallet and marks the intent succeeded.
6. Redirect to canonical status with a receipt action. Refresh/duplicate confirmation returns the stored
   result without applying funds again. Failure/cancel/expiry never changes wallet balances.

This intentionally simulates authorization by the signed-in owner; it proves no real bank ownership
and performs no settlement outside GigHub. Browser redirection alone never constitutes success.

## 4. Withdrawal workflow and proposed limits

Active, verified Clients and Freelancers can create withdrawal intents. Select bank and synthetic
destination, enter an amount or choose **Withdraw full available balance**, then review and confirm.
The full-balance button fills the displayed amount; the intent freezes that amount, never silently
increases it if a later payout arrives. Balance and limits are rechecked at confirmation.

**Proposed practical defaults, requiring approval:**

| Rule | Default | Reason |
|---|---|---|
| Top-up minimum / maximum | RM1.00 / RM10,000.00 per transaction | Simple FYP examples and bounded virtual credit |
| Withdrawal minimum | RM0.01 | Allows complete withdrawal of small residual balances |
| Withdrawal maximum | Available wallet balance, bounded by DECIMAL(10,2): RM99,999,999.99 | Supports full-balance withdrawal without an arbitrary residual; no overdraft or real banking exposure |
| Wallet ceiling | Existing RM99,999,999.99 | Reject top-ups/payouts exceeding the existing storage bound |
| Fees | RM0.00 | No rounding or unimplemented fee ledger |
| Pending lifetime | 10 minutes from creation, UTC | Limits stale authorizations |
| Initiation throttle | 5 new intents/minute/user, configurable | Limits accidental spam; retries of the same key are not new intents |

A separate RM10,000 withdrawal cap is an alternative only if the owner accepts split withdrawals for
larger balances; it is not the recommended default because full available-balance withdrawal is required.
There is no proposed daily monetary quota or fake external bank-balance model. All money remains virtual.

Pending withdrawals **do not reserve or debit funds**. Tell the user that availability may change.
At confirmation, lock the wallet and perform a guarded debit requiring balance >= amount. If funding,
another withdrawal or other spending won first, mark this intent failed with INSUFFICIENT_BALANCE and
no ledger entry. A failed request can be explicitly restarted as a new intent. Never debit escrow or
reverse earlier earnings/refunds to satisfy a withdrawal.

## 5. Maintainable Malaysian demo bank catalogue

Use a trusted server configuration map, proposed `config/demo-banks.php`, with stable ASCII code,
display name, enabled flag and sort order. Initial proposed entries follow the requested selection:

| Code | Display name |
|---|---|
| maybank | Maybank |
| cimb | CIMB Bank |
| public_bank | Public Bank |
| rhb | RHB Bank |
| hong_leong | Hong Leong Bank |
| ambank | AmBank |
| bank_islam | Bank Islam |
| bsn | BSN |

Names identify the simulated choice only: no affiliation, live availability, logos, account-number
validation or integration is claimed. Plain text choices avoid trademark artwork and extra assets.
The service receives catalogue entries rather than hardcoding bank-specific financial branches.
Snapshot bank code/name on each intent; later renaming does not rewrite receipts. Disabling a bank
blocks new intents; already-created intents can finish using their fixed snapshot unless explicitly cancelled.

Synthetic alias rule: uppercase `DEMO-` followed by 8–12 ASCII letters/digits; normalize surrounding
whitespace/case before validation. Provide generated examples, not real account numbers. Reject purely
numeric real-looking references and all password/card/OTP fields. Retain only `DEMO-****-AB12`-style
masked display and SHA-256 of the normalized alias for request binding; discard full input after processing.
The alias/digest is not an authentication factor and is not a claim of actual bank-account ownership.
No saved bank-account management table is necessary for this phase.

## 6. Exact money, locks and reconciliation

Parse unsigned canonical decimal input with `PaymentMoney::sen`, enforce limits in integer sen and bind
canonical decimal strings in SQL. Use explicit negative decimal strings for withdrawal ledger deltas;
do not compute financial amounts through floats or JavaScript. Reuse 64-bit PHP and existing BCMath
where required by legacy flows. Format signed history amounts with string-based separators.

Banking lock order: **User identity -> matching role-profile row -> banking transaction -> Wallet**.
Resolve candidate owner/type without locks, then explicitly lock/reload and reauthorize. Do not rely
on a joined FOR UPDATE to establish lock order. Initialization must not implicitly lock Wallet before
the banking transaction; the new table references users, not an as-yet-uncreated wallet.

Existing contract paths keep Job/participant/Bid locks before their wallet locks. A bank operation locks
one owner only and must never acquire Job, Escrow or counterpart-user locks afterwards. This avoids
introducing Wallet -> User/Job inversion. Review actual FK-induced locks and legacy joined eligibility
queries during implementation; test with funding and incoming progressive payouts as well as withdrawals.
No claim is made that this eliminates every deadlock in the existing multi-contract lock graph.

Use one service-owned transaction for confirm: eligibility/state recheck -> ensure/lock wallet -> guarded
balance update and ledger insertion -> success transition -> commit. Insert ledger before transitioning
to succeeded so the proposed success guard can verify the linked entry. Publish success/receipt only after commit.
Cancel/decline/expire use User/profile/transaction locks and do not need a wallet lock.
Keep rendering, receipt generation and user interaction outside row-lock transactions.

Reconciliation must verify:

- Every wallet balance equals SUM(wallet_entries.amount_delta), and balance is nonnegative.
- Every succeeded bank intent has exactly one ledger row with the same owner, signed amount, type and operation key.
- Every non-succeeded intent has no bank ledger row; every bank ledger row belongs to a succeeded intent.
- Each bank transaction credits/debits exactly once; all escrow conservation and disbursement invariants still hold.
- At a recorded baseline B0 = SUM(wallet balances) + SUM(escrow remaining), later B = B0 +
  newly claimed demo credits + simulated bank top-ups - simulated bank withdrawals + any explicitly
  authorized external correction inflows - correction outflows. Historical demo credits are already in
  B0 and must not be added twice. When reconciling from ledger inception, include ALL demo_credit rows
  plus bank inflows/outflows and any separately documented opening balance. Escrow funding/releases,
  refunds and settlements transfer internal value only. Unknown money-creation/removal events block reconciliation.

The ledger remains authoritative history; do not silently repair mismatches or edit prior entries.

## 7. State machine, idempotency and failure handling

```mermaid
stateDiagram-v2
    [*] --> pending: valid Start POST
    pending --> succeeded: Confirm + atomic balance/ledger commit
    pending --> cancelled: owner Cancel POST
    pending --> failed: demo decline or insufficient funds/overflow
    pending --> expired: expired confirmation/expiry POST
    succeeded --> [*]
    cancelled --> [*]
    failed --> [*]
    expired --> [*]
```

Terminal states are immutable. Expiry is checked server-side against a fixed UTC expires_at.
GET requests never persist status changes: an overdue pending record displays “confirmation window
expired”; a CSRF-protected action materializes expired. An optional authorized cleanup command may
expire abandoned intents later; no scheduler is required and abandoned intents reserve no funds.

Use a cryptographically random public transaction reference (e.g. GH-DEMO- plus 32 hex characters),
separate from a server-generated 64-hex request key carried by the initiation form. Enforce request-key
uniqueness per owner and operation kind. Bind it to an immutable payload hash including normalized amount,
bank and synthetic alias digest. A reused key with different input is 409; identical input returns the
existing intent. CSRF tokens and request keys serve different purposes and must not be conflated.
Ledger operation key: `bank:<public-reference>`, within the existing 100-character ASCII limit.

Confirmation rechecks the transaction under lock. A duplicate succeeded request returns the saved result;
cancel/decline cannot reverse it. Other terminal retries return their terminal status. A new payment
requires an explicit new intent/key. No automatic retry loop for deadlock, timeout or uncertain commit.
Transient database failure rolls back and leaves pending where outcome is known; return a generic error.
After ambiguous commit, re-read canonical status through a new safe connection or show “status unknown;
check transaction” and let the owner retrieve it. Never infer failure and create another credit/debit.

## 8. Migration 017 design — prepared during Phase 2.1

Add **one** table, proposed `banking_transactions`, and extend wallet_entries. No bank catalogue or
bank-account table, provider webhook table, notification enum change or receipt-file table is required.

| New table field | Proposed definition / constraint |
|---|---|
| id | INT UNSIGNED primary key, auto-increment |
| user_id | INT UNSIGNED NOT NULL, FK users.id, RESTRICT update/delete |
| public_reference | VARCHAR(40) ASCII/ascii_bin NOT NULL, globally UNIQUE |
| kind | ENUM('top_up','withdrawal') NOT NULL |
| request_key | CHAR(64) ASCII/ascii_bin NOT NULL; UNIQUE(user_id,kind,request_key) |
| request_fingerprint | CHAR(64) ASCII/ascii_bin NOT NULL |
| amount | DECIMAL(10,2) NOT NULL, positive CHECK |
| currency | CHAR(3) ASCII NOT NULL DEFAULT 'MYR', CHECK = MYR |
| bank_code / bank_name_snapshot | VARCHAR(32) ASCII / VARCHAR(100), NOT NULL |
| account_mask / account_fingerprint | VARCHAR(32) / CHAR(64) ASCII, NOT NULL; no full account input |
| status | ENUM('pending','succeeded','failed','cancelled','expired'), default pending |
| failure_code | Nullable allowlisted code; no raw SQL/provider exception text |
| created_at / expires_at | DATETIME UTC NOT NULL; fixed creation and expiry; expires_at > created_at |
| completed_at | DATETIME NULL for pending, required for all terminal states |
| receipt_version | SMALLINT UNSIGNED NOT NULL DEFAULT 1, fixed when intent is created |

Indexes: unique public reference; unique owner/kind/request key; UNIQUE(id,user_id) for ledger ownership
FK; `(user_id,created_at,id)` for history; `(status,expires_at,id)` for bounded expiry maintenance.
CHECK pending versus completed_at and consistent success/failure codes. Expiry is fixed at initiation,
not an expression using NOW() in a CHECK. Request fields, amount, destination snapshots and timestamps
other than terminal metadata never change after insertion.

Extend `wallet_entries` with nullable `bank_transaction_id INT UNSIGNED DEFAULT NULL`, UNIQUE on that
column, and composite FK `(bank_transaction_id,wallet_user_id)` -> banking_transactions `(id,user_id)`
with an explicit supporting composite index. This prevents linking another owner's bank transaction.
The existing wallet FK still enforces a real wallet row when a ledger entry is inserted.

Append entry types `bank_top_up`, `bank_withdrawal` and source `simulated_banking`; preserve all existing
enum members and order. Extend ck_wallet_entry_semantics: new types have no escrow/disbursement,
require a bank transaction, actor_id=wallet_user_id, and respectively positive/negative delta.
Every old event branch requires bank_transaction_id IS NULL while retaining all prior checks.
Keep all existing operation, demo-credit, escrow-once, settlement and disbursement unique indexes and FKs.
The generated conditional markers remain NULL for bank entries, avoiding false settlement/demo collisions.
No historical row requires backfill or a synthetic bank transaction.

Propose three new database guards on banking_transactions:

1. BEFORE INSERT: require initial pending state with no terminal metadata.
2. BEFORE UPDATE: freeze request fields and all terminal rows; allow only pending -> terminal. Success
   requires exactly the matching owned, typed, signed ledger entry; other terminal outcomes require none.
3. BEFORE DELETE: prohibit deletion, preserving pending and completed attempt history.

Existing four wallet/disbursement triggers remain unchanged. **Expected inventory: 35 tables, seven triggers.**
Exact MariaDB trigger SQL, FK lock behavior and cross-table success checks need isolated rehearsal;
these are proposed protections, not claims of already-tested DDL. Trigger checks complement service
transactions; they do not defend against a compromised administrator or replace reconciliation.

Migration order: inspect 015/016 baseline -> create bank table -> add nullable ledger link/FK/index ->
extend enums/semantics -> add guards -> verify. Deploy compatible readers before opening banking writes.
Migrate only with a verified backup and all financial writers gated; DDL implicitly commits.
Canonical schema/grant examples and backup inventory change only during the approved implementation/deployment.

Minimum new runtime privilege: table-level SELECT, INSERT, UPDATE on banking_transactions. No DELETE,
ALTER, DROP, TRIGGER, grant option or database-wide privileges. Existing wallets SELECT/INSERT/UPDATE,
wallet_entries SELECT/INSERT and user/profile SELECT suffice. Triggers are installed by the deployment
administrator with a reviewed valid definer. No new privilege is needed for escrow/disbursement history.

## 9. Transaction history and receipts

Keep the wallet ledger as the default money-movement history. LEFT JOIN bank metadata through the
nullable bank link and disbursement metadata through the existing nullable disbursement link.
Show readable labels for top-ups, withdrawals, historical demo credits, funding, milestone/final payments,
cancellation refunds and Admin decisions. Distinguish settlement reasons using phase/source, not a
new duplicate history row. Preserve authorized job links and stable pagination by created_at/id.

Show pending/failed/cancelled/expired intents in a separate **Banking attempts** view with an explicit
“no wallet movement” label. A success is one ledger row, not a union of a ledger row plus another
financial transaction row. Failed attempts have no downloadable successful-payment receipt.

Recommended first receipt format: a downloadable, self-contained **HTML receipt**, with a Print action
for browser Save as PDF. This uses existing PHP rendering and introduces no PDF dependency. A server PDF
is an optional later decision requiring a reviewed maintained library/licence and security assessment.

Receipt content: GigHub branding; public reference; type; completed UTC time plus clearly labelled
Asia/Kuala_Lumpur time; exact MYR amount; fixed bank-name snapshot; masked synthetic alias; SUCCESS;
and prominent **SIMULATED — NOT A REAL BANK TRANSACTION**. No passwords, raw aliases, session data,
internal paths, live bank links or current wallet balance. Data comes only from the immutable committed
transaction and its matching ledger, never request values or mutable profile/bank labels.

Use a fixed versioned template and escaped fields, UTF-8, nosniff, no-store, safe generated filename,
and Content-Disposition attachment. No executable content or remote asset fetching. If a fixed style
block is used, allow only its exact CSP hash on the receipt response; do not relax global CSP or add
inline event handlers. Receipt viewing/printing can use a separate owner-scoped page and external JS.
No permanent receipt file is needed, avoiding filesystem/commit consistency problems. Keep old template
versions for historical receipts; do not claim tamper-proof or bank-issued documents.

Every receipt/status query scopes reference to the authenticated owner; random references are not
authorization. No Admin download-on-behalf, public share link or arbitrary user_id parameter.
Inconsistent succeeded-without-ledger data is an integrity error, not a printable success.

## 10. UI/UX and reviewed references

Wallet: retain navigation, simulation notice and GigHub cards; show available balance prominently and
locked escrow separately as information. Clients get Top Up and Withdraw; Freelancers get Withdraw only.
Hide the legacy claim only at replacement cutover. Use configured text bank options, not copied bank logos.
Keep the user's wallet/job-return context through review and result screens.

Form -> review dialog -> explicitly branded same-origin demo banking page -> result/receipt.
Use existing gh-button, gh-control, validation summaries, notices and dialog patterns. Confirm/Cancel
must have clear labels; focus enters the dialog and returns to its trigger. Escape cancels an unsent
review, not a committed payment. Disable duplicate submissions for UX; server idempotency is authoritative.
Provide a non-JavaScript server review path. No inline handlers under CSP; no credential-like banking fields.

History: readable signed amounts, status badges plus text, compact receipt action; at mobile widths use
cards or a clearly scrollable table with a visible action column. Test 320/375/768/1280px, keyboard focus,
long labels, 200% zoom, and failed/expired/unknown states. Do not hide financial actions off-screen.

References reviewed 20 November 2026:

- [shadcn/ui Alert Dialog](https://ui.shadcn.com/docs/components/base/alert-dialog): title/description
  hierarchy and separate Cancel/Continue actions. Recreate the interaction with GigHub's native components;
  do not add React, Radix or a component framework. Its [MIT licence](https://github.com/shadcn-ui/ui/blob/main/LICENSE.md)
  applies if source is adapted; retain the required copyright and permission notice.
- [Tabler cards](https://docs.tabler.io/ui/components/card): balance-card hierarchy, card actions and
  table-in-card organization. Tabler's [MIT licence](https://github.com/tabler/tabler/blob/dev/LICENSE)
  requires notice retention when its source is copied. No source was copied during this design review.

## 11. Security and legacy compatibility

Authenticate every endpoint. Recheck active/verified role and ownership inside the write transaction,
even after the review page passed. Client-only top-up must fail server-side for Freelancer/Admin.
Withdrawal permits only the session's Client/Freelancer wallet. No balance/policy overrides or unauthenticated
callback routes. Bank settings are trusted configuration; unknown codes, malformed money, invalid aliases,
expired/foreign references and changed idempotent payloads fail closed.

Use prepared SQL, bounded strings/payloads, purpose-specific CSRF and output escaping. Audit sanitized
reference/outcome/error category only; never log credentials, cookies, CSRF, full aliases or raw SQL errors.
Same-origin fixed redirects and no external networking prevent open redirects and SSRF. Render DEMO on
every banking page and receipt. No real banking data or claim of actual bank authorization is appropriate.

Historical RM10,000 credits stay `demo_credit`/`demo_seed`, with their uniqueness and immutable rows intact.
They remain spendable/withdrawable simulated available funds; never convert them into bank deposits.
Legacy and progressive policies, funded amounts, milestones, payout history, refunds, chats and evidence
remain unchanged. Normal disable (enabled=false) stops new intents but permits existing pending confirmation,
status, cancellation and receipts. Emergency suspension (suspended=true) blocks new intents AND
successful confirmation of pending intents without marking them failed or extending expiry; owner
cancellation, expiry, status and receipts remain available. A request checks suspension after acquiring
its transaction locks; a process already committed cannot be undone. For a hard operational cutoff,
close the maintenance gate and drain active transactions before changing the flag. Do not represent
a configuration switch as a cross-process transactional barrier. It never changes progressive activation.

Use an independent legacy-claim switch. Leave old claim behavior available during implementation and
isolated acceptance; at approved cutover disable both its button and POST handler. Re-enabling that
claim is a separate decision, not an automatic fallback when banking is disabled.

## 12. Testing, deployment and recovery

No write tests were run for this design. During approved implementation, use a separately authorized
disposable database, restricted user, private configuration/storage, loopback listener, synthetic accounts
and disabled SMTP. Never infer isolation from a test filename. Verify all workers and secondary connections.

| Acceptance group | Required proof |
|---|---|
| Top-up | Client success once; no early credit; decline/cancel/expiry no movement; Freelancer/Admin denied |
| Withdrawal | Both roles; full balance including RM0.01 residual; zero/negative/over-limit/insufficient denied |
| Idempotency | Double Start/Confirm; same key different payload; concurrent confirmations; terminal-state retries |
| Concurrency | Two withdrawals over one balance; withdrawal versus funding; withdrawal versus incoming payout/refund; cancellation versus bank confirm |
| Failure | Before commit, 1205 timeout, 1213 deadlock, lost response after successful commit; no duplicate ledger or silent retry |
| Receipt | Owner success only; other user/Admin denied; pending/failed denied; escaped metadata; stable historical snapshots; safe download headers |
| Compatibility | Historical demo credits; legacy final settlement; both progressive plans; partial-payment cancellation; both Admin dispute decisions |
| Immutability | Actual terminal-field UPDATE/DELETE denial and initial terminal INSERT denial; original four triggers still reject history edits |
| Reconciliation | Wallet sums, bank-success/ledger one-to-one, nonnegative balances, escrow conservation, unchanged old row/file fingerprints |
| UI | Real native dialogs, Cancel/Confirm, CSRF failures, keyboard, responsive widths, duplicate suppression under CSP |

Rehearse the proposed migration against an isolated restore, compare original column projections,
indexes/FKs/triggers/grants and validate 35 tables/seven triggers. Test old histories and zero wallets.
Restore the resulting verified backup into another disposable target and compare schema/data fingerprints;
do not treat a completion marker/checksum alone as proof of restoreability.

Development deployment requires a separate approval: gate all financial writers (including current GET
initializers), drain requests/transactions, fresh verified backup and fingerprint baseline, apply once,
scoped grants, compatible code, post-check/reconciliation, backup-helper 35/7 update and independently
verified post-backup. Keep Phase 1 progressive activation unchanged.

Partial DDL or grant failure: keep banking disabled/writes controlled, preserve evidence, inspect exact
partial state and propose forward recovery. Never auto-replay DDL or restore over newer financial activity.
After a committed bank movement, do not downgrade to code unaware of its ledger types. Disable new intents,
retain compatible readers/servicing, reconcile, and obtain approval for any compensating entry. Never edit
or delete immutable history to “undo” a transaction. Retain existing backups and recovery refs.

## 13. Implementation phases and approval gates

1. Approve policy limits, synthetic alias, no-reservation withdrawal, receipt format and schema design.
2. Prepare Migration 017/canonical schema/grant proposal and pure validators/state-machine tests;
   rehearse in isolation. Do not deploy development DDL automatically.
3. Implement banking repositories/services, transaction guards, exact formatting and idempotency;
   keep runtime banking disabled. Add focused rollback/concurrency and legacy regression checks.
4. Implement wallet forms, review/simulator/result/history and owner receipts with existing components.
5. Execute isolated HTTP/browser/failure acceptance and independent backup restore verification.
6. Obtain controlled Migration 017/grant/backup-helper deployment approval; verify unchanged old records.
7. After owner acceptance, separately approve enabling banking and disabling the old credit claim.

## 14. Decisions awaiting owner approval

- One new transaction table, ledger link, five-state model, and three new guards: inventory 35/7.
- RM1–RM10,000 top-ups; RM0.01–available-balance withdrawals; zero fees; no daily monetary quota.
- Ten-minute intents, no withdrawal reservation, explicit local confirm/decline/cancel simulator.
- Configurable eight-bank catalogue; synthetic DEMO aliases with masked-only display/storage plus digest.
- HTML receipt download with browser Save as PDF initially; no PDF dependency or stored receipt files.
- Owner-only banking/receipts, no Admin banking powers, no new inbox notification types in this phase.
- Separate banking/legacy-claim switches and delayed claim retirement after accepted replacement.

Phase 2.1 implementation is approved with the refinements below. Migration 017 is now prepared; deploying it or enabling banking in gighub_dev still requires separate approval.

## Phase 2.1 implementation notes

Both wallet overview and funding preview must avoid GET-time wallet initialization. All financial
POSTs, existing demo credit, escrow allocation, dispute/cancellation writes and any administrative
writers belong in the maintenance gate and drain plan. First wallet creation is serialized under
the existing user lock, with a unique wallet user key as a second defense. Concurrent funding and
incoming payout/refund versus banking must be tested, including initially absent wallets.

Migration 017 uses MariaDB client DELIMITER syntax for compound triggers; operators must use a
compatible client or a delimiter-aware runner. Never split compound trigger bodies at each semicolon.
The proposed cross-table success check is a transition guard, not a deferred commit constraint:
a deliberately misused runtime connection could insert a linked ledger without finalizing its intent.
Only the service owns this multi-statement write protocol; reconciliation detects mismatches. If a
stronger guarantee against arbitrary authorized SQL is required, that needs a separately approved
stored-procedure/privilege design. No such guarantee is claimed here.
