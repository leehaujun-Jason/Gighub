# Withdrawal final password confirmation Implementation Plan

> **For agentic workers:** Execute inline using superpowers:executing-plans; one focused review at the end. No Git operations authorized.

**Goal:** Require current account password only at final Withdrawal confirmation, as clarified by the owner on 22 November 2026.

**Architecture:** Reuse Top Up's confirmation field, password_verify and persistent BankingPasswordThrottle. Keep Review/pending intent creation unchanged; reject passwordless withdrawal money movement in the service as well as HTTP controller. Do not add stored approval tokens, password storage or a second prompt.

**Tech Stack:** Existing PHP/PDO/MariaDB, HTML and banking.js dialog.

**Spec:** Owner's Withdrawal enhancement request and subsequent “only for final confirmation” clarification. This replaces the original requirement to reject before pending-intent creation. Invalid confirmation must preserve the pending request, wallet, ledger and all other financial data.

## Global Constraints

- No migration, grants, development financial writes, Banking flag changes, service restart or unrelated changes.
- Stage the three coupled application files in the existing isolated HTTP copy before updating normal source.
- Use the previously explicitly approved synthetic Banking database/account only; never a retained restore copy or development account. Existing Banking-specific target guards override the generic schema-test harness for this authorized module test.
- Preserve all pre-existing uncommitted work and retained evidence.

## Review Focus

Missing/empty/malformed passwords; passwordless service bypass; owner/CSRF rejection before password work; shared throttle persistence; duplicate/concurrent confirmations and unchanged reconciliation.

## Task 1: Password enforcement and final UI

- [x] Add focused isolated regression tests; record an expected failure against original source.
- [x] Extend BankingController final-confirm password requirement to Withdrawal, retaining existing kind-specific CSRF purposes.
- [x] Extend WalletBankingService password verification to Withdrawal; reject passwordless withdrawal success through confirm(), retaining cancel/decline and existing terminal idempotency.
- [x] Render the same final dialog/non-JS password field for Withdrawal with label Confirm Account Password; retain Top Up text and shared JS.
- [x] Run focused service/concurrency and HTTP tests plus desktop/mobile visual verification in the isolated copy.
- [x] Review, publish only the verified three application files, syntax-check, perform non-mutating normal smoke, prove normal financial preservation and document results. Normal authenticated session had expired; that coverage limitation is explicit in the final report.

Completed: 44 focused service, 72 HTTP, 16 alternate HTTP, 31 workflow and 59 pure checks pass. Independent review: no blocking findings. Final report: `docs/banking-withdrawal-password-verification.md`.
