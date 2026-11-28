# Phase 0.5: restore rehearsal and finalized financial policy
Date: 2026-11-19. Design only; no progressive accounting implementation or migration has been created.

## Restore rehearsal result: PASS
Source: verified Phase 0 backup gighub_dev-20261119T074554Z-fafb05007b92.sql.
SHA-256: ab5c40c533b7706e632d5f356035d0db0e6a05e3a68e88709691540b2e38d288.
Dedicated clean server: 127.0.0.1:3309, MariaDB 10.4.32.
New database: gighub_restore_2611190753107959.
New restricted account: gh_restore_2611190753107959@127.0.0.1.
Both names were checked absent before creation. No HTTP listener, session, SMTP or public configuration points to this database.
Private adapted dump and credentials remain under C:/MariaDB_Recovery/GigHub_Clean_Test/private/restore-2611190753107959.{sql,json}.
Do not commit those files. Retain all disposable resources until cleanup approval.
The isolated account received only the table grants in database/application-grants.example.sql, scoped to the new database; existing accounts were unchanged.
The unused uploaded_files table deliberately has no runtime grant, as in the installation template.
The private administrator was used for import only, not application runtime.

Adaptation: removed exactly one CREATE DATABASE and one USE gighub_dev directive from a private copy;
passed the generated database explicitly to the clean mysql.exe client. Rejected other database/account directives and qualified source-database references.
Original backup unchanged. Existing trigger bodies and definers retained; no global replacement touched row data.
Dump DROP TABLE statements operated solely in the newly created empty disposable database.
Import output was suppressed; errors sanitized; private copy retains restored personal data and must remain private.
Temporary administrator option file was created privately and removed after import; no existing private files were deleted.

Verification against Phase 0 private manifest:
- All 33 table names, row counts, sorted row hashes and SHOW CREATE TABLE definitions match.
- Indexes, generated columns and CHECK constraints match through complete table-definition equality.
- All 59 FK column mappings match; both immutable ledger trigger names/bodies match.
- Wallet balances, escrow and ledger rows match exactly; wallet balance versus ledger sum has zero mismatches.
- No negative wallet balances.
- Restricted account connected to the isolated database, reconciled wallet/ledger data and read evidence/investigation tables.
- gighub_dev table definitions and all row fingerprints match their immediately pre-rehearsal snapshots.
- Existing table/schema privilege inventories remain unchanged, excluding privileges belonging to the new disposable account.
Limit: trigger execution, runtime writes, HTTP workflows and full application rollback were NOT tested.
No artificial financial transaction or existing restored financial row was changed.

## Final progressive policy
Adopt legacy_full_v1 for every already-funded contract. Conservative compatibility choice:
also retain legacy policy for all existing pre-activation jobs, including unfunded 3+ milestone plans.
No automatic conversion. New jobs created after activation use progressive_v1.
Policy is assigned by trusted server code; users cannot submit a policy selector.
At funding freeze policy, awarded principal, milestone count/order and payout schedule.
Progressive projects require 1-2 milestones; existing legacy up-to-20 plans remain readable/executable.
Full awarded amount is funded upfront, minimum RM10.00 for progressive contracts.
Both JobPostingValidator and BidValidator currently permit RM0.01: update progressive validation only.
Advertising budget is not authoritative contract principal. Enforce RM10 on bids and again at award/funding.
Do not invalidate legacy sub-RM10 contracts. Do not raise an existing budget or bid automatically.

Money: integer sen on 64-bit PHP or BCMath decimal strings; no float arithmetic.
For principal P sen: first cumulative target floor((P*30+50)/100), second floor((P*50+50)/100).
Stage delta equals target minus previously released milestone total. Final delta equals exact unreleased balance.
For RM10.01: first RM3.00; second incremental RM2.01; final RM5.00.
One milestone: first RM3.00; final RM7.01.
All totals remain exact; HALF_UP cumulative rounding never loses or creates a sen.
Confirm upper-bound arithmetic and wallet balance overflow before mutation.
Milestone approval and release form one transaction: failure leaves both unapproved/unpaid.
For progressive contracts, final approval, remaining payout and job completion form one transaction.
Legacy final approval and separate release route retain old behavior.
Old release POSTs must reject or safely return the recorded result for already completed progressive contracts.

Successful payouts are irreversible. Cancellation refunds only remaining funds.
Dispute opening freezes future approvals/releases; Admin binary refund/pay decision allocates only remaining funds.
Earlier Freelancer payouts remain earned regardless of cancellation or dispute outcome.
Split settlements are not included; require separate design approval.

## Migration 015: proposed exact structure (not prepared/applied)
1. jobs.financial_policy ENUM('legacy_full_v1','progressive_v1') NOT NULL DEFAULT 'legacy_full_v1'.
   Defaults protect historical rows; new-policy assignment activated in new code only after deployment.
2. escrows.financial_policy, milestone_count_at_funding (nullable for legacy),
   released_amount DECIMAL(10,2) NOT NULL DEFAULT 0,
   refunded_amount DECIMAL(10,2) NOT NULL DEFAULT 0.
   Principal amount stays immutable. CHECK nonnegative totals and released+refunded <= amount.
   Remaining amount is computed, never supplied by the browser.
   Extend status with settled_mixed for prior payouts plus remaining refund.
   locked means remainder positive and settled_at NULL; terminal means remainder zero and timestamp populated.
   Legacy released/refunded rows need explicit approved initialization of NEW aggregate metadata to original principal.
   Ledger rows/history remain untouched; this backfill is required before new terminal CHECK enforcement.
3. milestones.payout_basis_points SMALLINT UNSIGNED NULL; freeze 3000 then 2000 for progressive funding.
   NULL for legacy. Persist ordered milestone identifiers; prohibit edit/delete/reordering after funding.
4. New escrow_disbursements table:
   id INT UNSIGNED PK, escrow_id INT UNSIGNED FK RESTRICT,
   milestone_id INT UNSIGNED NULL FK RESTRICT,
   recipient_user_id INT UNSIGNED FK users RESTRICT,
   actor_id INT UNSIGNED FK users RESTRICT,
   phase ENUM('milestone','final','cancellation','dispute'),
   amount DECIMAL(10,2) NOT NULL CHECK > 0,
   operation_key VARCHAR(100) ascii_bin NOT NULL UNIQUE, created_at DATETIME UTC.
   UNIQUE(escrow_id,milestone_id) prevents repeat milestone payouts.
   Generated terminal_escrow_id populated only for final/cancellation/dispute, UNIQUE: one terminal allocation.
   CHECK milestone_id required only for phase milestone.
   Index recipient/time and escrow/time.
   Service verifies milestone belongs to escrow job and recipient/actor match the contract.
   Add immutable UPDATE/DELETE rejection triggers, paralleling wallet_entries.
5. wallet_entries.disbursement_id INT UNSIGNED NULL FK escrow_disbursements RESTRICT, UNIQUE.
   Add milestone_release event and milestone_approval source; expand entry/source semantics.
   Existing escrow_release/escrow_refund remain terminal and retain uq_wallet_settlement.
   Replace uq_wallet_escrow_type with equivalent guarded uniqueness:
   generated escrow_once_type yields entry_type only for escrow_fund/escrow_release/escrow_refund;
   UNIQUE(escrow_id,escrow_once_type). milestone_release yields NULL and is protected by disbursement linkage.
   Preserve uq_wallet_operation, uq_wallet_demo_credit and append-only triggers.
   Require new milestone events to have a non-NULL disbursement link and positive delta.
   Existing legacy entries retain NULL links.
Expected schema: 34 tables after 015. Simulated banking is a separate later migration, not bundled into 015.
CHECK constraints cannot prove cross-table accounting totals: services, locks, FKs, uniqueness and reconciliation must cooperate.
Application activation must prevent old code writing finances once progressive contracts exist.

## Required privileges
New escrow_disbursements: SELECT, INSERT only for existing runtime account.
No UPDATE/DELETE runtime privilege on immutable history. New triggers require setup administrator, not runtime privileges.
Existing wallets/escrows/milestones/jobs/submissions UPDATE and wallet_entries SELECT/INSERT suffice.
Column additions inherit current table grants. Review notification enum only if a new notification type is selected;
prefer existing payment_released and milestone_approved events with correct amount-aware messages.
No grants executed against gighub_dev during this phase.

## Transaction and idempotency design
All contract financial actions: lock Job -> relevant identities/profiles in deterministic order -> awarded Bid ->
cancellation/dispute records -> Escrow -> ordered Milestones/Submissions -> affected Wallets sorted by user ID ->
disbursement/ledger/notification inserts.
Audit identity and joined FOR UPDATE queries explicitly before adopting the hierarchy.
Job locking serializes approval against dispute/cancellation for a contract; wallet locking serializes spending across jobs/withdrawals.
Wallet-only transactions lock identity then wallet; never acquire Job after locking a Wallet.
Recheck ownership, eligibility, policy, dispute absence, latest submission, schedule and remainder after locks.
Use stable keys such as milestone_release:escrow:<id>:milestone:<id> and final_release:escrow:<id>.
A retry returns recorded outcome only after checking matching actor/contract/request semantics.
Do not accept browser amount, release position or remaining total.
Reject stale approval of older submission attempts. Use guarded UPDATE counters and unique inserts within one transaction.
Deadlock/timeout: rollback and safe retry response; uncertain commit requires lookup of existing operation before resubmission.
Do not automatically repeat an external action; all payment simulation stays local.

## Final simulated banking policy
Client top-up/withdraw/history/receipt; Freelancer withdraw/history/receipt, never top-up.
Keep old RM10,000 ledger/balances; disable claim endpoint/button only after replacement passes acceptance.
Use configured allowlisted demo banks and generated synthetic account references, no real account credentials.
Explicit simulated confirmation, server-derived owner, CSRF, exact positive amount, available-balance checks, unique request key.
Atomic transaction record, wallet and immutable ledger; no negative balances, no duplicate confirmation.
Owner-authorized receipt by opaque reference; no account data or secrets in URLs.
Bank patterns describe the simulator and must not claim real account verification.
Receipt output initially printable HTML/downloadable HTML; PDF dependency requires later approval.
Top-up/withdraw minimums/maximums still need explicit product decisions before that later phase.

## Phase 1 implementation sequence and proof
1. Approve this 015 design, legacy policy assignment and binary remaining-escrow dispute scope.
2. Prepare SQL, canonical schema and grant/backup inventory changes; rehearse 015 on a separate synthetic isolated schema.
   Keep this restored evidence copy unchanged until an explicit migration-rehearsal approval.
3. Build exact-money/policy calculation unit checks first, including 10.00, 10.01, boundary rounding and DECIMAL upper limits.
4. Add a shared financial allocation service/repository; avoid three competing copies of payout arithmetic.
5. Coordinate milestone approval, progressive final completion, cancellation and Admin resolution atomically.
6. Update milestone limits, funding/award validation, legacy paths and UI breakdowns.
7. Isolated tests: duplicate/replayed requests; concurrent approve/approve, approve/dispute, approve/cancel,
   cancel/resolve, two withdrawals, withdrawal/fund; lock timeout/deadlock and commit uncertainty.
8. Assert ledger-wallet equality, principal conservation, unique stage releases, immutable history and residual-only settlement.
   Cover one/two milestones and legacy 3+ plans, final rejection/resubmission, inactive accounts, IDOR/CSRF.
9. Verify old-policy behavior, notifications, investigation chat locks, reviews, receipts and no SMTP/gateway calls.
10. Owner manual acceptance -> new development backup -> approved migration/grants deployment -> controlled activation.
No development writes or isolated mutation tests were run as part of this architecture task.

## Recovery
Restore success here proves database backup restoration on this clean server, not full application rollback or portability to another host.
Restored attachment metadata still references original file keys; no private attachments were copied or accessed by a test HTTP runtime.
Before deployment preserve both application version and matched database backup; do not confuse Git recovery with database recovery.
Partial DDL: stop and inspect exact state; never force rerun, drop records or automatically restore over development.
After progressive payouts, checkpoint code cannot safely resume financial writes.
Freeze endpoints and reconcile first; compensating immutable entries require explicit approval.
Do not delete this restored database/account/private evidence until cleanup approval.

