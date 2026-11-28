# Phase 2.1 — Simulated banking backend

Status: implementation prepared, development deployment and banking activation NOT authorized.
No banking controller, public route, UI or receipt renderer is registered in this backend phase.

## Application changes

- BankingTransactionRepository: explicit identity/profile/intent locks, owner-scoped lookup,
  bounded intent creation, exact guarded wallet movement and ledger linkage.
- WalletBankingService: start/find/confirm/cancel; transaction ownership, session-owner contract,
  duplicate-request binding and generic failure handling. Callers must supply the authenticated
  session ID; future HTTP adapters must enforce purpose-specific CSRF and never trust posted owner IDs.
- BankingValidator, DemoBankCatalogue, SimulatedBankProvider, BankingException; eight-bank trusted
  catalogue; synthetic aliases only, masked storage and digest; exact signed money formatting.
- Defaults/example banking flags remain disabled. No local configuration changes.
- Wallet Overview and Escrow Funding Preview GETs now use an in-memory zero wallet fallback;
  existing financial POSTs retain wallet initialization. Demo-credit claim remains unchanged.

## Schema and operational boundary

Migration 017_simulated_banking.sql creates banking_transactions, appends nullable bank linkage and
ledger enum branches, preserves existing branches/indexes and installs three banking guards.
Canonical schema includes the same SQL; fresh import requires a delimiter-aware MariaDB client.
Expected inventory after deployment: 35 tables, seven triggers. Current development remains 34/four.
The grant example adds only SELECT, INSERT, UPDATE on banking_transactions. No development grants applied.

The three triggers enforce pending creation, immutable request/terminal state, ledger-matched success
and no deletion. Matching success is a transition guard, not a deferred commit constraint: the service
transaction protocol and reconciliation remain necessary. Arbitrary administrator SQL is outside that
trust boundary. Cross-table success checks must never be bypassed to force a migration through.

Normal disabled state blocks new intents but permits existing intent servicing. Emergency suspension
blocks new intents and pending confirmations, retaining cancel, expiry and read access. A hard cutoff
requires maintenance gating and draining requests; changing configuration cannot undo a commit.

## Recovery and deployment

Do not run this migration against development until separately approved. Gate every financial writer,
including administrative tools, drain requests, back up and verify the 34/four baseline, apply once,
verify historical projections and reconciliation, apply only the reviewed scoped grant and update
backup inventories after verification. MariaDB DDL implicitly commits: any partial failure requires
inspection and an explicit forward-recovery decision; never blindly rerun or restore over newer funds.

UI, HTTP/CSRF wiring, receipt generation, browser acceptance, independent backup restore rehearsal and
development deployment/activation remain separate work. Existing recovery tags and references must stay intact.

## Verification performed

- PHP syntax checks on all banking PHP files and the two changed financial services.
- tests/banking-unit.php: 31 pure checks; tests/wallet.php: 50 offline checks.
- Restricted disposable runtime integration tests cover top-up, owner/role restrictions, money
  validation, both withdrawals, duplicate requests, flag behavior and reconciliation.
- MariaDB rehearsal confirms 35 tables/seven triggers, synthetic pre-migration ledger preservation,
  terminal guards, ownership FKs and rollback behavior. Existing development fingerprints are compared
  read-only; no copied development rows or private uploads are used.
- The existing progressive acceptance harness is executed through a private target adapter against
  the same synthetic database: 28 checks including legacy settlement, progressive payouts, cancellation,
  both dispute outcomes and financial reconciliation. No original harness or fixture is rewritten.

The old standalone tests/escrow.php offline harness cannot run unchanged: it lacks PaymentMoney
loading, and supplying that dependency still leaves its older funding mocks incompatible with current
progressive behavior. It is not reported as passing. The actual isolated financial regression above
provides the relevant integration proof; broad harness repair is outside this change.

Re-run pure checks with `C:/xampp/php/php.exe tests/banking-unit.php` and
`C:/xampp/php/php.exe tests/wallet.php`. Re-run the isolated service suite only after setting
GIGHUB_BANKING_TEST_CONFIG to its private JSON configuration and using
`C:/xampp/php/php.exe tests/banking-integration.php --run-isolated`. The harness verifies endpoint,
database prefix, dedicated account, datadir and MariaDB version before writing; it never loads
application local.php. It creates additional synthetic rows on repeat runs; do not point it at a
non-disposable target. Restricted credentials and setup/administrative fault-injection scripts remain
outside the repository. No disposable database/user is automatically destroyed.

## Observed results and limits

| Group | Actual passing checks |
|---|---:|
| Pure banking validation/formatting | 31 |
| Existing offline wallet suite | 50 |
| Restricted banking integration | 31 |
| Schema/guards/FK/expiry/injected ledger failure | 18 |
| Existing legacy/progressive financial regression | 28 |
| Mixed funding/payout/refund and missing-wallet races; lost-response retry | 7 |
| Observed database deadlock, retry and reconciliation | 3 |

The live MariaDB checks observed error 1205 affecting the banking service with safe rollback/error
and an explicit successful retry. An actual 1213 deadlock occurred with the opposing test worker as
victim; exact-once retry and reconciliation passed. A second attempt to force the banking service
itself to be the 1213 victim did not reproduce that outcome. That specific runtime branch remains
unverified; static review confirms it uses the same generic Throwable rollback path and no automatic
retry. This is not a claim that all possible schedules are deadlock-free.

Lost-response coverage discarded a successful service result then retried the identical intent; no
second movement occurred. It is not a physical network-failure-during-COMMIT test. Independent backup
restore testing, browser/CSRF behavior and production-like connection-loss injection remain unverified.

Final effective development configuration: gighub_dev on 3309; progressive enabled; banking disabled.
HEAD remains c6c53bbcdd57d6408b4559eb978e6e4f8952dd05; main and stable checkpoint references unchanged.
Nothing staged, committed, merged or pushed.

## File inventory

- app/Repositories/BankingTransactionRepository.php
- app/Services/WalletBankingService.php
- app/Services/BankingException.php
- app/Services/BankingValidator.php
- app/Services/DemoBankCatalogue.php
- app/Services/SimulatedBankProvider.php
- app/Services/WalletService.php
- app/Services/EscrowService.php
- config/demo-banks.php
- config/defaults.php
- config/local.example.php
- database/migrations/017_simulated_banking.sql
- database/schema.sql
- database/application-grants.example.sql
- docs/phase2-simulated-banking-design.md
- docs/phase21-banking-verification.md
- docs/local-installation.md
- tests/banking-unit.php
- tests/banking-integration.php

Isolated rehearsal target: gighub_bank017_261120015819f21d. It contains synthetic data only and
has a dedicated table-scoped runtime account. Final development row fingerprints matched across all
34 original tables. Disposable resources are retained privately for follow-up verification.
