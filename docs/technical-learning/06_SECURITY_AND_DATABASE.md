# Security and database

## Implemented application controls

| Control | Actual source and reason |
| --- | --- |
| Passwords | `RegistrationService::register` uses `PASSWORD_ARGON2ID`. `AuthenticationService::authenticate` uses `password_verify` and a dummy hash for absent accounts. Banking confirmation has its own password-attempt control in `WalletBankingService` and requires the current account password at confirmation. |
| Email verification | `EmailVerificationService::issue/verify` and `VerificationTokenRepository` manage hashed, expiring tokens, row locks, consumption and account activation. Mail transport belongs to `app/Mail/`. |
| Session and identity | `SecureSession` configures session handling. `AuthSession` stores session identity and a credential stamp. `AuthGuard` resolves eligible identity for protected routes. Login and logout handle session transitions. |
| Role and ownership | Role checks answer whether an identity can use a workflow at all. Domain queries and services separately check ownership, awarded freelancer, recipient or conversation participation. An ID in a URL is only a selector. |
| CSRF | `app/Core/Csrf.php` compares the submitted value to the session token with `hash_equals`. State-changing handlers validate CSRF. Role and business-state checks still apply. |
| SQL and inputs | `app/Core/Database.php` configures PDO with native prepared statements. Repositories bind values and use server-selected SQL fragments for dynamic query shapes. Services validate domain inputs and state before writes. |
| Files | Upload rules differ by feature. Follow the service or handler for count, size and type validation. Feature-specific data links filenames and private storage objects to the owning job, bid, evidence, message or submission. Download routes authorize access and resolve the file before responding. The shared picker is a browser convenience. |
| Headers and errors | `public/index.php` sets CSP, nosniff, referrer and caching headers and emits a generic unhandled-error response. Receipt and submission downloads have specialized handling. |

## Schema relationships

- `users` connects to Client and Freelancer profiles. `user_skills` and `job_skills` map their owning records to canonical `skills` IDs.
- `jobs` links to the Client and selected `bids` row. A bid belongs to a job and freelancer. `milestones` and `work_submissions` represent contract stages and attempts; `work_submission_links` and `uploaded_files` store associated references.
- `wallets` holds balances, `wallet_entries` holds transaction history, and `escrows` relates reserved funds to jobs. `escrow_disbursements` and `banking_transactions` capture specific payment workflows.
- `cancellation_requests`, `disputes`, evidence, chat and reviews link to the relevant job, actor or bid context. Consult [schema.sql](../../database/schema.sql) for exact foreign keys, keys and CHECK definitions.

## Financial integrity

Wallet and escrow writes pair with ledger events inside transactions. Repositories lock rows for payment-sensitive state checks. Unique operation keys constrain duplicate events, and the Banking workflow also checks owner/request keys, references and final state. Ledger and disbursement triggers prevent updates and deletes. Banking triggers constrain initial state, state changes and deletion. The safeguards work together: a unique key limits duplicate recording, while the transaction keeps wallet and ledger changes consistent.

Operational evidence should reconcile balances and ledger movements, escrow totals and disbursements, and successful Banking records against their linked ledger events. The documentation task did not run reconciliation or verify live grants. Deployment reports are historical evidence. Production controls such as a managed external payment provider or independently verified operational hardening are outside the demonstrated FYP scope.
