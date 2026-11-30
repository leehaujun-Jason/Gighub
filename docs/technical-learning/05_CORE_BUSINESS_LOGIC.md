# Core business logic

## Jobs and awards

A Client can save a draft and publish an open job. Freelancers submit bids while the job is eligible. The bid service distinguishes creation, editing and resubmission using the existing row and its status. A withdrawn bid is no longer eligible for award. The award service checks the selected pending bid against the owning Client and open job. Funding records escrow and starts the contract.

```mermaid
flowchart LR
  Draft --> Open --> Awarded --> InProgress["In progress"]
  InProgress --> Review["Final review"]
  Review -->|Revision| InProgress
  Review -->|Approval and settlement| Completed
```

This is the happy path plus revision. Cancellation and disputes have separate guards and settlement paths. See [source navigation](03_SOURCE_CODE_NAVIGATION.md) for handler names.

### BUG-BID-001

`AwardService::award` consumes the row returned by `BidRepository::bidOnJob`. The progressive minimum check reads the bid's `amount`. The previous projection omitted that field, so the missing-key error could surface after resubmission and on other progressive awards using the same branch. The working-tree patch adds `amount` to the SELECT. To debug similar failures, compare the fields a service reads with the repository's selected columns, then inspect the transaction boundary and the next state update.

## Money and payment policy

[EscrowService](../../app/Services/EscrowService.php) applies wallet debit, escrow creation, ledger recording and project transition within a transaction. Wallets represent current balances. Ledger entries are historical movements. Escrow represents reserved contract funds.

Legacy payment policy holds the agreed value for settlement. The progressive policy freezes its schedule during funding. [ProgressiveEscrowService::allocate](../../app/Services/ProgressiveEscrowService.php) calculates payment from cumulative targets and previous disbursements. With RM100 funded, the first milestone releases RM30, the second releases RM20 to reach RM50 cumulatively, and final settlement releases the remaining RM50 if both milestones were paid. The implementation uses its money helper for rounding and validates frozen policy and available escrow. Policy changes for new work need to preserve historical contracts.

## Deliverables and completion

- The owning Client sets milestones and their order. The awarded freelancer submits the relevant stage; progressive sequencing checks predecessors. Submission input may include notes, links and supported attachments.
- A milestone submission enters review. Revision feedback records a decision on the current attempt. Resubmission creates another attempt so prior work remains visible.
- The owning Client approves the eligible submission. Progressive milestone approval may release the scheduled amount within that transaction. Final submission and final approval are separate from the settlement checks that complete the job.
- Final settlement checks outstanding prerequisites and current escrow state. Repeated requests must be rejected or handled without posting a second movement.

## Banking, cancellation, disputes and reviews

| Workflow | What to explain |
| --- | --- |
| Simulated Banking | `WalletBankingService::start` prepares an intent. `confirmWithPassword` handles the final password-gated confirmation. Transactions are scoped by owner and reference. Successful confirmation updates balance, ledger and intent status atomically. Insufficient wallet balance blocks a withdrawal. An intent can remain as workflow evidence when settlement is rejected. |
| Mutual cancellation | `DisputeService::requestCancellation/respondCancellation` validates participants and pending request state. Settlement depends on party acceptance and the contract's payment policy. For progressive work, prior credits remain recorded and only the eligible remainder is settled. |
| Dispute | A participant raises a dispute and the counterpart may respond and provide evidence. An administrator reviews the dossier and resolves an eligible dispute. Financial handling follows the available escrow and policy. Investigation chat is a separate channel. |
| Review | `ReviewService::submitReview` verifies completion, reviewer eligibility and awarded freelancer. The app checks for duplicate review and validates the rating. |

When studying payment failure, ask what the locked state was, which event owns each ledger entry, and which writes have to succeed together. Do not infer financial correctness from a job label or wallet number by itself.
