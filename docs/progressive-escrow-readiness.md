# Phase 1.5 deployment readiness
Verdict: READY WITH LIMITATIONS for approved Migration 015 deployment with activation disabled.
No development migration, activation, grant or financial mutation was performed.
Financial policy remains progressive_payments.enabled=false in defaults and the original private override is unchanged.

## Findings fixed
1. New irreversible-payment confirmations used inline onsubmit, blocked by public/index.php CSP.
   Replaced with data-payment-confirm and external progressive-payments.js on milestone and Admin financial forms.
   Cancellation acceptance uses the same handler and accurately describes remaining-only refund.
   Four isolated handler checks pass: cancel, confirm, duplicate-submit suppression, respect prior validation cancellation.
2. Out-of-order progressive approval safely rolled back but produced HTTP 503 from DomainException.
   Submission approval boundaries now map known business domain rejections to SubmissionException 409.
   Existing controller responds with its normal 303 validation redirect; HTTP retest confirms unchanged financial state.
3. Historical suite failures were fixture/dependency drift, not justification to weaken business rules.
   Added current standalone test dependencies, future service-fixture dates, missing milestone position,
   updated expected success messages and SELECT-all query expectation. No deferred HTTP harness was edited.

## Executed evidence
- Progressive runtime suite: 28 PASS using restricted account on gighub_restore_2611190801533c3e.
- Historical offline suites: milestones 100 PASS, submissions 252 PASS, settlement 152 PASS.
- Real loopback HTTP/render checks: 18 PASS at 127.0.0.1:18745, using current-code private application copy.
  Real login, sessions and CSRF tokens; no authentication bypass or development fallback.
  Owning Client page 200; wrong-role approval 403; invalid CSRF 403; unrelated Client and stale approvals 303 with no money change.
  Valid approval 303 pays RM3.00; out-of-order/premature-final requests 303 without payout.
  Legacy approval 303 pays no partial amount. Freelancer view 200 displays correct progressive totals.
  Cancellation preserves RM3.00 and refunds RM7.01. Admin dossier 200; resolution 303 preserves RM300 and refunds RM700.
- Migration 015 prior rehearsal: 9 statements, 34 tables, 4 triggers, historical row projection preserved.
- Actual immutable UPDATE/DELETE attempts rejected on wallet_entries and escrow_disbursements in isolation.
- Original gighub_dev row/schema fingerprints match Phase 0 baseline, 33 tables.
- Existing runtime grants match after order normalization: zero added/removed grants.
- Original local.php SHA256 B6557FCBF3D377A33A1C6B039D424966AE1CAC7201770A035C59AB418C73D327.
- Feature branch and HEAD/recovery/main refs unchanged; no index/commit/push changes.
The private application copy was served on loopback only with separate session storage, synthetic accounts and SMTP disabled.
Its listener was stopped after testing. Disposable resources remain private pending cleanup approval.
The restored historical data was not exposed through authenticated fixture accounts; only newly created synthetic accounts were used.

## Limitations
HTTP-render checks are not browser visual acceptance. Desktop/mobile layout, native confirmation rendering,
keyboard interaction and owner UI acceptance remain NOT TESTED.
No timeout/deadlock fault injection, lost-connection-at-commit simulation or long-running contention stress was performed.
Finite successful race tests do not prove absence of all deadlocks; transactions fail/roll back rather than auto-retry.
Banking/top-up/withdrawal/receipts remain out of Phase 1 scope.
No additional migration beyond reviewed 015 is required for these fixes.
Native browser automation was not used; Playwright is not installed in this checkout.

## Financial and migration assessment
Authoritative progressive calculations use bounded integer sen; targets are HALF_UP cumulative 30/50 percent.
Residual is principal-released-refunded; guarded allocation is positive and <=remaining.
Job locks serialize same-contract approval/cancellation/dispute; Client/Bid/Freelancer locks are acquired before progressive mutations.
Actual child lock sequences differ by entry workflow, but shared Job and participant locks serialize conflicting contract requests.
Different contracts sharing wallets serialize on participant/wallet rows; retain monitoring for deadlock/timeout errors.
Operation keys, per-milestone uniqueness, terminal uniqueness and ledger linkage protect retries and duplicate payouts.
All approval/status/credit/history/notification writes remain in caller-owned transactions.
All existing jobs retain explicit legacy policy. More-than-two and below-RM10 legacy contracts remain supported.
Migration changes only NEW escrow aggregate metadata based on existing terminal status; old ledger rows are unchanged.
DROP INDEX / DROP CONSTRAINT statements replace protections within their ALTER statements; they do not delete historical records.
Existing wallet triggers remain; two new disbursement immutable triggers are added.
MariaDB 10.4.32 compatibility verified in isolated rehearsal. DDL implicitly commits.
Required new grant only:
GRANT SELECT, INSERT ON gighub_dev.escrow_disbursements TO 'gighub_app'@'127.0.0.1';

## Future approved controlled deployment sequence
1. Verify feature branch, reviewed code hashes, unchanged recovery refs, activation false, target identity and 33-table prerequisites.
2. BEFORE backup, establish a separately approved external application maintenance gate and drain in-flight requests/transactions.
   Block all application requests, not only release endpoints: some GET wallet/funding views initialize wallets.
   No such gate is installed by this review. Do not invent a nonexistent application maintenance setting.
3. Record inventory, grants, trigger definitions and row/schema fingerprints while writes remain quiescent.
4. Run existing Backup-GigHub.ps1; independently verify 33 tables, 2 triggers, dump completion, nonempty data and SHA-256.
5. Confirm the currently served code is the reviewed 33/34-table-compatible version with activation false.
   Stage/deploy it under the maintenance gate before reopening traffic; do not expose an older financial writer after activation.
6. Execute ONLY database/migrations/015_progressive_escrow.sql through the authorized private administrator connection.
   Stop on the first failed statement. Do not automatically rerun or restore.
7. Apply ONLY the new-table SELECT/INSERT grant above; verify effective restricted runtime account access.
8. Verify 34 InnoDB tables, 4 triggers, generated columns, CHECK/unique/FK constraints and all 9 statements' resulting definitions.
9. Compare historical row projections (excluding new/generated columns), grants and immutable ledger fingerprints.
   Reconcile wallet balance to ledger totals, legacy terminal aggregate initialization and nonnegative remaining balances.
10. Update external backup inventory to 34 plus escrow_disbursements; preserve completeness/hash safeguards.
    Produce and independently verify a fresh post-deployment backup with 34 tables and 4 triggers.
11. Perform read-only legacy smoke checks. Avoid GET endpoints known to initialize wallets under a read-only verification claim.
12. Reopen application only with activation false and matching compatible code/schema; verify legacy traffic.
13. Request separate activation approval after owner visual acceptance and remaining fault-injection/risk review.
Recommended: approved migration-only deployment may proceed; do NOT activate progressive creation yet.

## Recovery
Before DDL: code-only failures can return to compatible reviewed code while preserving dirty work; Git does not restore database state.
Partial DDL: keep maintenance gate active, inventory exact completed statements and preserve a current backup.
Prepare reviewed forward recovery or restore into another disposable database; never blindly replay 015 over a partial state.
Before progressive activation, old financial writers still need compatibility proof because aggregate fields now exist.
After any progressive payout, checkpoint financial code is unsafe: it can attempt full-principal settlement.
Freeze writes, preserve current evidence, reconcile each operation; no automatic balance rollback or ledger editing.
Any compensating financial entries, development restore or privilege/schema correction require explicit approval.

