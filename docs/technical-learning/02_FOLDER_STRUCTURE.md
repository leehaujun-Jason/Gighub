# Folder structure

```text
GigHub/
├── app/
│   ├── Controllers/
│   ├── Core/
│   ├── Mail/
│   ├── Repositories/
│   ├── Services/
│   └── Views/
├── bootstrap/app.php
├── config/
├── database/
│   ├── schema.sql
│   └── migrations/
├── docs/
├── public/
│   ├── index.php
│   └── assets/
└── tests/
```

| Location | Responsibility and boundary | Examples |
| --- | --- | --- |
| `public/` | Entry point and browser assets. JavaScript improves interactions and server code enforces policy. Keep private uploads and configuration outside publicly served paths. | `index.php`, `assets/browse-jobs.js`, `assets/submission-attachments.js` |
| `bootstrap/` | Route registration and wiring. Start here to find which handler receives a request. | `app.php` |
| `app/Controllers/` | Read request input, enforce entry guards, call feature code, respond with HTML, JSON, redirects or downloads. | `BidController.php`, `PublicJobController.php` |
| `app/Core/` | Shared runtime primitives for routes, configuration, session identity and database connections. | `Router.php`, `Database.php`, `AuthGuard.php`, `Csrf.php` |
| `app/Services/` | Rules and orchestration, including transactional workflows and pure calculations. | `EscrowService.php`, `SubmissionService.php`, `MatchingService.php` |
| `app/Repositories/` | SQL and persistence for the rest of the application. Repositories also express ownership and expected-state predicates close to the data. | `BidRepository.php`, `JobMatchingRepository.php` |
| `app/Views/` | Server-rendered templates and reusable partials. Render prepared state and forms without owning financial transactions. | `freelancer/workspace.php`, `partials/attachment-picker.php` |
| `app/Mail/` | Transport abstraction and message delivery. Verification logic issues and checks tokens in its service. | `MailTransportFactory.php`, `PhpMailerTransport.php`, `VerificationMail.php` |
| `config/` | Configuration inputs and local overrides. Keep sensitive machine settings out of version control. | `local.php` is ignored |
| `database/` | Baseline definitions and incremental SQL. Check actual schema state before considering a migration. | `schema.sql`, migrations 015–017 |
| `tests/` | Focused checks for application rules and UI behavior. Read prerequisites before running anything against a database. | `matching.php`, `upload-picker-checks.js` |
| `docs/` | Installation, decisions, verification and study materials. Historical reports describe a moment in time. | `local-installation.md`, `technical-learning/` |

Start navigation with a route or a form action. Follow the controller call into its service, then find the SQL and state predicates in the repository. For rendering questions, follow the view and its asset includes instead.
