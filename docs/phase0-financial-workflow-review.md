# Phase 0: progressive escrow and simulated payments
Status: architecture proposal only. No financial implementation or schema change authorized.
Date: 2026-11-19. Recovery commit: 8805ffb2903a382b88d7cccca36db3fded3ca406.
Feature branch: feature/progressive-escrow-demo-payments.
The branch starts at the checkpoint but carries pre-existing uncommitted job UI and deferred files. They are not part of the committed recovery point.

## Verified recovery evidence
Clean MariaDB 10.4.32, 127.0.0.1:3309/gighub_dev, datadir C:/MariaDB_Recovery/GigHub_Clean_Test/data/.
33 InnoDB tables; 59 foreign-key column mappings; wallet ledger UPDATE/DELETE rejection triggers present.
Backup: C:/MariaDB_Recovery/GigHub_Clean_Test/backups/gighub_dev-20261119T074554Z-fafb05007b92.sql
SHA-256: ab5c40c533b7706e632d5f356035d0db0e6a05e3a68e88709691540b2e38d288
Independent checks: nonempty SQL, metadata PASS, 33 CREATE TABLE definitions, completion marker, both trigger definitions, matching checksum.
Backup helper also checked inserts for nonempty tables. No restore rehearsal performed; restoreability is not yet proven.
Private manifest: C:/MariaDB_Recovery/GigHub_Clean_Test/private/phase0-financial-baseline-20261119GMT074638-cfa5768b.json.
Manifest contains table DDL, row counts and order-independent row hashes, foreign keys, triggers and runtime grants, without row contents or credentials.
Live aggregates: 15 escrows (2 locked, 5 released, 8 refunded); 5 demo_credit, 15 escrow_fund, 5 escrow_release, 8 escrow_refund ledger entries.
Wallet/ledger balance mismatches: 0; negative wallets: 0; funded jobs with more than two milestones: 0.
These observations do not justify rewriting legacy contracts.

## Existing dependency map and one-time assumptions
- bootstrap/app.php -> WalletController -> WalletService/WalletRepository -> wallets and wallet_entries.
  Client/Freelancer GET wallet views; Client-only POST /client/wallet/claim-demo-credit.
  WalletService::getWalletOverview initializes missing Freelancer wallets: GET is not guaranteed read-only.
- MilestoneController -> MilestoneService/MilestoneRepository: up to 20 milestones before funding; immutable configuration after funding.
- EscrowController -> EscrowService/EscrowRepository: GET /client/jobs/fund, POST /client/jobs/fund/confirm.
  Full awarded-bid amount debited, one escrow created, one funding ledger row, job becomes in_progress and winner accepted.
- SubmissionController -> SubmissionService/SubmissionRepository: sequential milestone submission/approval; milestone approval changes status only, not money.
  Final approval records approval but does not itself release funds.
- POST /client/jobs/escrow/release -> EscrowService::releaseEscrowAndCompleteJob:
  requires every milestone and latest final submission approved; credits entire original escrow and completes job.
- DisputeService::respondCancellation: accepted cancellation refunds entire original escrow to Client.
- DisputeService::resolveDispute: binary refund_client/pay_freelancer allocates entire original escrow; no split decision currently.
- Dispute creation and submission/review guards require status locked and settled_at NULL.
- Reviews depend on completed jobs; chat/notifications/dossier/views display job and escrow terminal states.
- Escrows status is locked/released/refunded; amount is original principal, not remaining balance.
- uq_wallet_settlement on generated settlement_escrow_id allows only ONE release OR refund per escrow.
- uq_wallet_escrow_type prevents repeated escrow_release entries; uq_wallet_operation prevents duplicate operation keys.
- Ledger entry/source checks permit only current four event types and approved sources; immutable triggers prohibit UPDATE/DELETE.
- Existing hasSettlementLedger methods treat ANY release/refund as terminal.
- Some EscrowService amount preparation uses float conversions despite DECIMAL persistence; remove from financial calculations in approved implementation.
- Existing lock order varies: funding locks Job -> Client identity -> Bid -> Wallet -> Escrow;
  completion locks Job -> Client -> Bid -> Freelancer -> Wallet -> Escrow -> Milestones -> final submission;
  cancellation/resolution lock Job -> Bid -> cancellation/dispute -> Escrow -> Wallet.
  New implementation must inventory identity/profile locks and use explicit ordered queries, not rely on join lock order.

## Proposed progressive accounting
Use versioned immutable financial policy: legacy_full_v1 for all existing jobs, progressive_v1 only for newly created projects after activation.
Legacy jobs, including unfunded jobs with existing milestone plans, keep their current policy and up-to-20 limit.
For progressive jobs, require one or two milestones before funding and freeze the ordered schedule when funding.
Keep original escrow amount P immutable; add released_amount and refunded_amount with nonnegative checks and released+refunded <= P.
Remaining R = P - released - refunded. Keep escrow locked while R > 0; set terminal status and settled_at only on final allocation.
Mixed outcomes require an explicit closed/settled terminal status plus outcome information; do not mislabel historical payouts as fully refunded.
Add append-only escrow_disbursements:
id, escrow_id, nullable milestone_id, phase (milestone/final/cancellation/dispute), recipient_user_id,
amount DECIMAL, policy_version, actor_id, operation_key, created_at, and unique per-escrow milestone/final/terminal markers.
Use separate terminal uniqueness from milestone uniqueness. A milestone retry cannot create a second payout.
Add milestone_release ledger type: existing generated terminal marker continues to cover only final release/refund.
Replace/refine uq_wallet_escrow_type so it still protects funding and terminal events but allows distinct milestone events.
Add optional disbursement_id to ledger with unique linkage. Expand entry/source CHECK constraints without changing historical rows.
All balance, release history, ledger, approval and notification changes must commit atomically.

Convert DECIMAL strings to integer sen (or use BCMath throughout); never calculate using float.
Use cumulative HALF_UP targets: first target round(P*30/100); second target round(P*50/100).
First delta = first target; second delta = second target minus amount already paid under milestone schedule.
Final delta = remaining exactly. This avoids rounding drift; one-milestone final is approximately 70%, two-milestone final approximately 50%.
If a tiny principal produces a zero delta, record the approval without a zero-value payout; show it clearly.
Minimum contract/top-up/withdrawal limits and overflow caps need approval.
Normal workflow cannot claw back earlier payouts. Cancellation refunds R only; dispute allocates R only.
Recommend retaining binary Admin decisions for MVP. A Client/Freelancer split of R is a separate approval.
Canonical lock plan: Job -> relevant identity rows in stable order -> Bid -> cancellation/dispute -> Escrow ->
Milestones/Submissions in stable order -> all affected wallets in ascending user ID -> immutable history/ledger/notifications.
Prove compatibility with awarding, investigation chat, and wallet-only operations before adoption.
Use guarded amount updates, unique keys and locked state rechecks. No external work inside financial transactions.

## Proposed simulated banking
New wallet_payment_transactions table:
internal ID, unpredictable public receipt reference, owner/actor, kind topup/withdrawal,
bank_code, dummy account reference/masked suffix, amount DECIMAL, status,
unique request_key scoped to owner+kind, created_at/completed_at, immutable receipt snapshot and ledger linkage.
Recommended state: pending -> succeeded|failed|cancelled; no successful transaction can return to pending or fail later.
Execute final confirmation and wallet debit/credit/ledger/history atomically; unique keys protect double-click/retry.
For MVP, debit withdrawals only upon confirmation; no available-balance reservation until asynchronous withdrawals are explicitly designed.
If pending requests reserve money later, add reserved_balance and enforce available=balance-reserved; do not silently adopt that complexity.
Add simulated_topup positive ledger event and simulated_withdrawal negative event, each linked uniquely to a transaction; no escrow reference.
Client: top-up and withdraw. Freelancer: withdraw only. Admin: no self-service wallet actions.
Allowlisted bank catalogue configuration: stable code, display name, demo account length/pattern and explicit synthetic identifiers.
Candidate display names: Maybank, CIMB, Public Bank, RHB, Hong Leong, AmBank, Bank Islam, BSN.
Do not claim real banking validation: review each configured demo format before implementation.
No password/PIN/OTP/card-security inputs, real credentials or network gateway calls. Optional confirmation code must be clearly labelled demo-only.
Do not store confirmation codes. Prefer generated dummy account choices over arbitrary real account input.
Receipt page/download: authenticated owner authorization on every request; opaque ID is not authorization.
Use escaped self-contained HTML/printable receipt initially; PDF library requires separate dependency/license review.
Preserve original demo credits and balances. Disable the claim route and button only at successful activation, including old direct POSTs.
Update funding error messages that currently tell Clients to claim demo credit.

## Migration and least-privilege strategy
Provisional next migrations 015 progressive accounting, 016 simulated payment transactions (numbering must be rechecked before preparation).
Expected inventory with two new tables: 35, subject to final design.
Expand: nullable links/version columns, immutable history tables, expanded enums and checks; existing jobs default legacy policy.
Do not backfill financial ledger rows or infer historical partial releases. Verify current terminal records before introducing totals.
Legacy counters may need a carefully approved data migration for already settled principal; no live backfill is authorized now.
Runtime new-table grants: SELECT/INSERT disbursements; SELECT/INSERT/UPDATE transaction state table.
Ledger retains SELECT/INSERT only. Wallet/escrow guarded UPDATE remains; no runtime ALTER, DELETE or global privileges.
If immutable receipt/history is separated from mutable requests, review one additional table and count explicitly.
App flags alone are insufficient for old writers: stale financial POSTs must be disabled during transition.
Deploy new code capable of reading both policies first; activate progressive creation only after schema, permissions and rehearsal pass.
Do not run checkpoint code against partially paid new-policy contracts: it can attempt full refund/release.
Fresh schema, migration docs, grant manifest and external backup inventory must move together.

## UI reference review
Existing app/Views/client/wallet/show.php is shared by roles, with public/assets/wallet.css cards, paginated ledger and simulation notice.
Reuse tokens/components/shared-shell, existing accessible dialogs, alerts and responsive metadata layouts.
References: shadcn-ui/ui dialog/card/table interaction hierarchy (MIT, https://github.com/shadcn-ui/ui/blob/main/LICENSE.md);
Tabler dashboard/invoice patterns (MIT, https://github.com/tabler/tabler/blob/dev/LICENSE).
Reviewed upstream repositories/docs; no code or assets copied. Retain required copyright/license notices if code is adapted later.
No React/Tailwind/Bootstrap adoption is proposed.
Wallet: available balance, held escrow and irreversible paid totals separated; role-appropriate actions.
Top-up/withdrawal: bank choice -> amount/dummy account -> review -> explicit simulated confirmation -> receipt.
History: paginated owner-only rows, status/type/date filters, stable reference, signed amount, UTC storage with labelled display timezone.
Receipt: simulation banner, owner-safe details, amount/bank/reference/timestamp/status; print/download actions.
Contract: funded principal, each scheduled release, released/refunded/remaining totals; explicit irreversible-action confirmation.
Cancellation/dispute: show original principal, already-paid irreversible total and remaining amount being allocated.
Accessible labels, keyboard focus, live errors, disabled duplicate submit, mobile cards rather than squeezed tables.

## Recovery and release gates
Git does NOT restore database schema, data, uploads or runtime configuration.
Before migrations: preserve dirty/untracked work separately; use a new sibling checkout at checkpoint for clean code recovery, never reset this worktree.
Restore backups only to a separately approved isolated database on clean port 3309; never overwrite gighub_dev automatically.
Rehearse schema import, migration, old/new policy reads, triggers, runtime grants and restore checks with synthetic data.
No restore is claimed tested. Record full table/row/schema fingerprints and reconcile wallet balance to ledger and escrow conservation.
Partial DDL: stop, inventory completed statements, preserve evidence, prepare explicit forward recovery; do not blindly rerun.
After migration but before new writes: old code only after demonstrated compatibility.
After partial payouts: stop financial endpoints, preserve current-state backup, investigate and reconcile; never restore an old backup over later valid transactions.
Accounting defects require explicitly approved compensating append-only entries, never editing/deleting posted ledger/history.
Historical pre-change balances, new withdrawals, evidence files and transactions cannot be reversed safely by a Git switch.
Implementation sequence: approve policy/rounding/legacy rules -> isolated restore rehearsal -> additive schema/grants plan ->
progressive release service -> cancellation/dispute/final coordination -> simulated gateway -> unified UI -> isolated concurrency tests -> owner acceptance -> controlled deployment.
Tests must include exact-sen totals, 1/2/legacy>2 milestones, tiny amounts, double approval, concurrent cancellation/dispute/withdrawal,
timeouts/uncertain commits, receipt IDOR, Client/Freelancer RBAC, CSRF, no SMTP/external calls and unchanged legacy history.
Approval required before implementation, isolated database setup/restore, dependencies, grants, migrations or development financial writes.

