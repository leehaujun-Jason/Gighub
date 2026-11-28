# Phase 2.3A — simulated banking deployment readiness

20 November 2026. **Pre-deployment verification only. No deployment or activation was performed.**

## 1. Current Git and development environment

Repository `C:\xampp\htdocs\GigHub`; branch `feature/progressive-escrow-demo-payments`;
HEAD `c6c53bbcdd57d6408b4559eb978e6e4f8952dd05`. The banking implementation and unrelated deferred
work remain uncommitted. No staging/reset/clean/merge/commit/push or recovery-reference change is
part of this review. A later deployment must freeze an explicit reviewed source-file/hash manifest:
HEAD alone is **not** a checkpoint of the current banking code.

The actual read-only development connection identified MariaDB **10.4.32**, host **127.0.0.1**, port
**3309**, database **gighub_dev**, datadir `C:/MariaDB_Recovery/GigHub_Clean_Test/data/`.
It contains **34 InnoDB tables and four financial-history triggers**. Migration 015 policy/aggregate/
disbursement structures and Migration 016 uploader/evidence-side structures are present. The banking
table and wallet bank-link column are absent: Migration 017 is unapplied, not partially installed.
Effective progressive creation is **ON**, simulated banking **OFF**. Existing eligible Client demo-credit
claim UI/POST/service remains available; no retirement flag or retirement operation was introduced.

## 2. Phase 2.2.6 implementation and subsequent refinement review

| Requested behavior | Current source finding |
|---|---|
| Available balance and validation | Exact MYR balance on both forms; authoritative Review validation and final locked recheck; retained accessible errors |
| GigHub password confirmation | Top Up only; existing login hash, dedicated CSRF, owner scope, private rolling throttle, no real bank credentials |
| History containers | Banking and Escrow movements separated, original demo credits labelled accurately, independent page parameters; attempts remain on their separate linked page |
| Remove Simulate Decline | Removed from user-facing review; backend failed/declined history remains supported |

**Latest code supersedes older documentation:** new Top Ups require **RM10.00–RM10,000.00**, not RM1.00.
Withdrawals remain RM0.01 through current available funds. Receipt download now returns an actual
`application/pdf` attachment; View receipt uses authenticated HTML in a popup with Close/Download
controls. Earlier HTML-download and RM1.00 acceptance descriptions are historical, not current proof.
No additional financial schema change accompanies these UI/receipt refinements.
The later request to remove inline Banking Attempts rows is also respected: the dedicated Banking
Attempts page/link remains, without duplicate inline attempt rows inside the movement container.

## 3. Targeted regression results and evidence limits

| Verification | Result and scope |
|---|---|
| Current banking integration | **31 PASS**, executed against the verified disposable 35-table/seven-trigger database; positive Top Up cases use RM10.00 |
| Pure banking checks | **31 PASS**, fresh coordinator execution |
| Exact Top Up boundaries | **6 PASS**, fresh coordinator execution: .01/1/9.99 rejected, 10/10000 accepted, 10000.01 rejected |
| Current PDF receipt checks | **28 PASS**, fresh coordinator execution |
| Existing offline Wallet | **50 PASS**, fresh coordinator execution |
| Narrow current HTTP minimum | **PASS**, RM9.99 Review returned 422 with RM10.00 limit feedback |
| Narrow current PDF HTTP | **PASS**, owner download returned 200/application-pdf/.pdf, PDF header/trailer, simulation warning, masked account and no executable PDF actions |
| Current popup markup | **PASS (static HTML only)**, successful result includes View receipt dialog, Close and PDF download controls |
| Current valid-amount password throttle | **PASS**, fresh RM10.00 pending intent: five wrong-password HTTP422 responses, sixth correct-password attempt HTTP429 |
| Wrong/throttled password financial effects | **PASS**, read-only SQL verified wallet RM0.00, zero banking ledger rows and the RM10.00 intent still Pending |
| Legacy/progressive regression | Reused **28 PASS** from Phase 2.2.6; nine owning financial service/repository/money files match the verified isolated copy byte-for-byte |
| New PDF/popup rendering, keyboard and responsive behavior | **NOT TESTED in a visual browser**; markup/PDF structure does not prove appearance or focus behavior |

The 31 integration checks cover Client Top Up/withdrawal, role/owner rejection, invalid amounts,
Review-time insufficient balance, idempotent Start/Confirm, cancel/decline, normal-disable/suspension,
concurrent withdrawals and duplicate confirms, safe timeout/rollback/retry, and ledger reconciliation.
The reused 28 financial checks cover milestone/final payments, legacy settlement, cancellation refunds,
both Admin dispute outcomes and conservation. Development has no progressive disbursements yet, so a
zero-violation live aggregate query is not a substitute for these isolated workflow results.

Phase 2.2.6 additionally recorded 24 actual HTTP checks for correct/incorrect password, CSRF, owner
scope, throttle/session persistence, expiry, duplicate confirmation, native non-JavaScript POST and
history pagination. The RM10.00 correct/incorrect-password checks remain relevant; the old RM1.00
throttling input alone does not establish a fresh valid-current-amount HTTP test after the minimum
changed; the new RM10.00 throttle checks above close that specific gap. Historical evidence is not
silently relabelled as a new run.

The prior rejected combined HTTP-suite/flag-helper workflow and Computer Use URL restrictions were
not bypassed. No complete HTTP harness, automated flag switching or visual browser test was rerun.

## 4. Development financial reconciliation — SELECT-only

The audit ran in a `START TRANSACTION READ ONLY` snapshot and rolled back that read transaction.
No repair, ledger update, fixture insertion or financial transaction was executed in development.

| Check | Observed result |
|---|---|
| Wallet balance equals signed ledger sum | PASS, zero mismatches |
| Negative wallet balance | PASS, zero |
| Escrow released + refunded + remaining = principal; no negative component | PASS, zero violations |
| Every disbursement has one owned/actor/escrow/amount-matched wallet entry | PASS, zero violations |
| Progressive release/refund aggregates match recipient disbursements | PASS, zero violations; currently no progressive disbursement rows |
| Duplicate demo-credit owners or disbursement operation keys | PASS, zero duplicates |

Aggregate inventory: 18 users, 29 jobs, 30 bids, 15 wallets, 33 ledger entries, 15 escrows and zero
disbursements. All 29 existing jobs retain `legacy_full_v1`; progressive activation only changes
eligible future job creation. Five historical demo credits total **RM50,000.00** and remain unchanged.
Private hashes of every development table's rows/schema, sanitized grants and ignored local config
were recorded for end-of-review comparison; no sensitive row contents are included in this document.

## 5. Migration 017 readiness

Reviewed `database/migrations/017_simulated_banking.sql`, canonical schema, runtime grant proposal,
banking repositories/services, routing and feature flags. The migration creates one InnoDB banking
table, adds a nullable unique wallet-ledger link and owner-composite FK, appends ledger enum values
and expands semantics while retaining old branches. It creates three banking guards. Expected final
inventory is **35 tables/seven triggers**. It contains no historical backfill, DROP TABLE, TRUNCATE,
financial UPDATE or activation/configuration operation. Canonical schema's Migration 017 tail matches.

MariaDB 10.4.32 compatibility has actual isolated rehearsal evidence. New guards enforce initial
pending state, frozen intent fields/terminal state, successful matching ledger and no deletion.
Existing four wallet/disbursement immutability triggers remain unchanged. User and owner-composite
ledger FKs use restrictive actions; unique request/operation/bank-ledger relationships support
idempotency. Old rows retain NULL bank links and their original financial semantics.

The current RM10.00 minimum is a service rule, not a historical CHECK backfill. Older successful RM1.00
isolated receipts remain readable; an older pending amount below the new minimum cannot be newly
confirmed and can be cancelled. Development has no banking records before Migration 017.

The migration has DDL implicit-commit boundaries and client DELIMITER directives for compound triggers.
Do not split it blindly on semicolons or assume transaction rollback can undo a partial application.
Create table -> expand ledger/constraints -> install guards is a controlled maintenance-only sequence;
no financial writer may run between intermediate statements. No automatic retry is safe.

## 6. Grants, triggers and password-attempt storage

Required additional runtime grant, **proposal only**:

```sql
GRANT SELECT, INSERT, UPDATE ON gighub_dev.banking_transactions
TO 'gighub_app'@'127.0.0.1';
```

Existing wallet SELECT/INSERT/UPDATE and ledger/disbursement SELECT/INSERT grants were confirmed.
There is no banking-table grant yet. No DELETE, ALTER, DROP, TRIGGER, grant option or database-wide
runtime grant is required. Trigger installation remains an authorized deployment-administrator task;
verify definer validity and effective table-level rights afterward without inserting test money.

The four current trigger names are `trg_wallet_entries_no_update`, `trg_wallet_entries_no_delete`,
`trg_disbursements_no_update`, `trg_disbursements_no_delete`. Add only `trg_bank_initial`,
`trg_bank_transition`, `trg_bank_no_delete`; preserve definitions of the original four.

Password confirmation fails closed unless `password_throttle_directory` is a configured private,
writable directory outside the checkout/webroot. Development currently has an empty setting. Proposed
dedicated path `C:\MariaDB_Recovery\GigHub_Clean_Test\private\banking-password-attempts` does not exist.
It was not created. Actual running Apache processes were queried and are owned by
`LAPTOP-2858CI86\Acer`; do not assume this remains true at deployment/activation.
Later provision only the dedicated directory with that verified runtime principal's Modify access,
SYSTEM/Administrators Full Control, protected inheritance/no broad entries. Preserve unrelated ACLs.
The isolated throttle directory already has only Acer/SYSTEM/Administrators and is not the production
configuration. Missing development throttle storage blocks activation, not a disabled-schema expansion.

## 7. Backup and restore readiness — inspected, not executed

`Backup-GigHub.ps1` invokes the existing private `operations/database-tools.php`. It presently strictly
expects **34 tables/four named triggers**. Preserve that expectation for the pre-migration backup.
After successful schema verification, change its required inventory to **35/seven**, adding the banking
table and three guards without weakening checksum, completion-marker or nonempty-table data checks.
No helper file was modified in this phase and no new development backup was created.

Existing latest development backup metadata reports PASS, 34/four, completion and nonempty dump;
its SHA-256 was independently recomputed and matches. Its metadata explicitly says `restore_tested=false`.
Earlier synthetic 35/seven independent-restore evidence and its retained dump checksum also remain
valid. Neither proves that a future development deployment backup is current or independently restorable.
Fresh pre/post deployment backups and restore comparisons remain required under separate approval.

**Critical restore targeting:** the existing helper uses `--databases gighub_dev`, so the dump can
contain CREATE DATABASE and USE directives. Merely supplying `mysql --database=new_target` does not
override a later `USE gighub_dev`. Never blindly pipe such a dump into a privileged client.
Review the existing Phase 0.5 guarded restore procedure: verify the exact expected source selectors,
remove only those selectors in a new retained adapted copy, reject unexpected database/account/grant
SQL and any source-qualified references, then import into an independently verified new target.
The historical restore script hardcodes its old baseline inventory and is **not a ready-to-rerun command**.
Prefer a narrowly privileged restore account that cannot access development; review trigger definers
and routines/events as part of that authorization. Compare data/schema/index/FK/trigger fingerprints,
not only a checksum or SQL completion marker. Preserve the original backup and every verified checksum.

## 8. Controlled deployment procedure — requires explicit approval

1. Reconfirm endpoint/datadir, 34/four baseline, 015/016 applied, 017 absent, bank OFF and reconciliation.
   Freeze migration checksum and a reviewed manifest of the uncommitted compatible source files.
2. Establish an effective application maintenance gate for **all development financial writers**:
   demo claims, funding, milestone/final approvals, cancellation/dispute settlements and any CLI workers.
   Cover all PHP endpoints/services, not just the Wallet UI. GET previews now avoid wallet creation.
3. Drain active requests and transactions and verify no writer can restart. Do not deploy if a real
   gate cannot be established. Leave the separate isolated browser listener out of development routing.
4. Record data/schema/grants/config/source fingerprints and policy counts under the gate. Create a
   fresh timestamped 34/four backup using the unchanged helper; independently verify checksum,
   definitions, nonempty-table data and completion. Guardedly restore to a new isolated target and compare.
5. Execute only the frozen Migration 017 once using the authorized private administrator connection.
   Stop at the first error; record successful statements and actual partial metadata.
6. Verify expected columns/types/nullability/enums/CHECKs/FKs/indexes and seven triggers. Compare all
   original row-column projections and original financial guards; do not mistake the new NULL column
   for a historical-data change. Apply only the scoped banking-table grant after successful DDL.
7. Verify runtime effective grants with metadata/SELECT/non-executing EXPLAIN, not test deposits.
   Confirm compatible source is active and banking remains OFF. Reconcile wallets, ledger, escrow,
   disbursements, demo credits, policy counts and nonnegative balances against the baseline.
8. Update the backup helper to 35/seven and require all new table/trigger names. Create a verified
   post-migration backup and independently guarded restore/fingerprint comparison. Preserve the pre-backup.
9. Reopen normal access only after complete schema/data/grant/code verification. Leave banking disabled
   and the existing demo-credit claim intact. Document residual runtime/manual checks accurately.

### Separate activation and claim-retirement decisions

Activation is a later explicit approval, not part of Migration 017. Provision/verify private throttle
storage and its actual runtime identity, accept the latest RM10.00/password/PDF/popup UI, then enable
new banking through ignored local configuration. Verify Client Top Up and both-role withdrawals in an
approved environment, owner receipts, normal-disable/emergency suspension and progressive servicing.
Do not create development financial test records without authorization.

Normal disable stops new intents but preserves existing pending servicing/history/receipts; emergency
suspension also blocks confirmation but preserves cancellation/read access. Never downgrade to old
code after banking history exists or change progressive activation as a banking rollback.

Legacy-claim retirement is independent and later. The existing claim remains functional, including
its button for eligible unclaimed Clients. There is no implemented independent retirement switch to
turn off today: propose a separately approved guarded UI/POST/config change only after replacement
acceptance. Do not invent a flag or silently retire the claim when activating banking.

## 9. Forward recovery

DDL does not roll back as an ordinary transaction. On any statement/grant/verification failure keep
the maintenance gate and banking OFF, retain partial schema/error-category evidence and inventory
exact tables/columns/constraints/triggers. Never replay all of Migration 017 blindly. Propose a reviewed
minimal forward-completion operation and seek approval if it exceeds the approved sequence.

A grant failure is not reason to grant global rights or recreate data. A post-check mismatch is not
permission to edit ledger rows, delete banking attempts or restore over newer legitimate activity.
If financial writes occurred unexpectedly, preserve both states, reconcile and escalate. A restore is
an independently authorized recovery decision to a verified target, not automatic deployment cleanup.
After any committed bank operation, retain compatible readers/servicing and disable new creation
rather than attempting destructive schema/code downgrade.

## 10. Risks, outstanding checks and preservation

- Latest PDF rendering, popup/focus, keyboard, mobile/200% zoom and error-dialog appearance remain
  **NOT TESTED in a browser** after those refinements. The owner reported earlier manual acceptance,
  which does not silently accept subsequent changes.
- The current private throttle path must be provisioned/reviewed before activation; blank defaults
  intentionally prevent password-confirmed money movement.
- Complete disabled-34-table HTTP acceptance remains unverified; the actual metadata capability
  query and offline/source checks do not claim an end-to-end HTTP PASS.
- Future backups/restore, maintenance gate, grants and deployment have not been executed or approved.
- Earlier 1213-service-victim and physical COMMIT-ack-loss isolated results remain historical evidence;
  no destructive fault campaign was repeated here. No such fault was injected into development.

Final before/after comparison **PASS**: all 34 development tables' row/schema fingerprints, sanitized
runtime grants, ignored local.php hash and all four trigger definitions match the initial read-only
snapshot. HEAD, feature branch, main and stable tag remain unchanged. No new backup/restore, database
DDL, grant, Apache stop/restart, development flag change, private-upload modification or Git mutation
was performed. The isolated listener remains available for manual testing and is not deployment.

## 11. GO / NO-GO recommendation

**Conditional GO to request a separately authorized controlled Migration 017 deployment, keeping
banking disabled.** Current schema compatibility and read-only financial audit pass; the conditions
are an effective maintenance/drain gate, frozen reviewed code/SQL, fresh independently verified
pre-backup/restore, exact scoped deployment/grants, preservation checks and verified post-backup/restore.
Stop if any prerequisite or unexpected schema difference fails; this report is not execution approval.

**NO-GO for banking activation now.** Latest UI/PDF/popup browser acceptance, private throttle provisioning
and separate activation authorization remain outstanding. Legacy demo-credit retirement additionally
requires its own later acceptance and approval. Progressive activation and existing policies stay intact.
