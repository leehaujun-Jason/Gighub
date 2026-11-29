# GigHub

GigHub is a freelance marketplace built as a Software Engineering Final Year Project. It connects Malaysian clients and freelancers through job discovery, bidding, project delivery, and dispute resolution.

![PHP 8.2](https://img.shields.io/badge/PHP-8.2-777BB4?logo=php&logoColor=white)
![MariaDB 10.4](https://img.shields.io/badge/MariaDB-10.4-003545?logo=mariadb&logoColor=white)
![Apache](https://img.shields.io/badge/Apache-HTTP%20Server-D22128?logo=apache&logoColor=white)
![JavaScript](https://img.shields.io/badge/JavaScript-Vanilla-F7DF1E?logo=javascript&logoColor=black)
![Composer](https://img.shields.io/badge/Composer-Dependencies-885630?logo=composer&logoColor=white)

![GigHub landing page with a keyword search and entry points for clients and freelancers](docs/screenshots/landing-page.png)

## Project overview

A client posts a brief, compares proposals, and awards the job. A freelancer can discover relevant work, discuss the brief in private chat, and submit milestones and final deliverables for review. An administrator can review evidence and resolve disputes in a separate workflow.

**Academic simulation.** Wallet balances, banking, escrow, and settlement are simulated within GigHub. The application does not move real money or connect to a payment gateway. The screenshots show demonstration workflows.

## Key features

| Role | Implemented workflows |
| --- | --- |
| Client | Post jobs with requirements and documents, review proposal attachments, award bids, fund simulated escrow, review milestone and final submissions, and request revisions. |
| Freelancer | Manage a profile, portfolio and skills, browse jobs, see rule-based Jaccard skill matches, manage bids, and submit deliverables with files and labelled links. |
| Admin | Triage disputes, inspect supporting evidence, contact each party in a separate private investigation chat, and record a decision. |

- **Collaboration.** Bid-scoped chat with private attachments, notifications, mutual cancellation, and two-way reviews.
- **Simulated funds.** Client top-ups, password-confirmed withdrawals, an append-only wallet ledger, and progressive milestone releases on eligible contracts.
- **Account access.** Email verification, password reset, role-specific onboarding, and authorization checks for protected resources.

## Application screenshots

### Client Workspace

Review job counts, active projects, pending reviews, and shortcuts.

![Client Workspace](docs/screenshots/client-workspace.png)

### Skill-based recommendations

Explore job recommendations ranked against a freelancer’s registered skills.

![Skill-based recommendations](docs/screenshots/freelancer-skill-recommendations.png)

### Bid review

Review an accepted proposal, delivery estimate, and attachment.

![Bid review](docs/screenshots/client-bid-review.png)

### Project chat

Exchange messages, documents, and images in a bid conversation.

![Project chat](docs/screenshots/project-chat-attachments.png)

### Milestone submission history

Review deliverable attempts and revision history for a milestone.

![Milestone submission history](docs/screenshots/milestone-submission-history.png)

### Completed project and simulated escrow

View the completed project handover, simulated escrow settlement, and review.

![Completed project and simulated escrow](docs/screenshots/completed-project-escrow.png)

### Notifications

Follow project reviews, disputes, and simulated wallet activity.

![Notifications](docs/screenshots/notifications.png)

### Admin dispute dossier

Review the formal statements, contract parties, and milestone history for a dispute.

![Admin dispute dossier](docs/screenshots/admin-dispute-dossier.png)

### Dispute evidence and adjudication

Inspect submitted evidence and the available simulated settlement decisions.

![Dispute evidence and adjudication](docs/screenshots/admin-dispute-evidence-adjudication.png)

## System architecture

`Browser → public/index.php → router → controller → service → repository → MariaDB`

[The public entry point](public/index.php) accepts HTTP requests, and [the bootstrap](bootstrap/app.php) wires routes and dependencies. Controllers coordinate requests, services enforce workflow rules and transactions, and repositories handle SQL through PDO. PHP views render HTML, with CSS and vanilla JavaScript handling presentation and interaction. Ordinary bid chat and Admin investigation chat have separate authorization and persistence.

| Directory | Purpose |
| --- | --- |
| [app/](app/) | Controllers, services, repositories, authentication helpers, mail, and views |
| [bootstrap/](bootstrap/) | Application composition and routing |
| [config/](config/) | Defaults and the example local override |
| [database/](database/) | Canonical schema, migrations, and example grants |
| [public/](public/) | HTTP entry point and browser assets |
| [docs/](docs/) | Installation, design notes, and screenshots |
| [tests/](tests/) | Offline checks and guarded integration harnesses |

## Technology stack

| Layer | Tools |
| --- | --- |
| Backend | PHP 8.2 and PDO |
| Database | MariaDB 10.4 |
| Frontend | Server-rendered PHP, HTML, CSS, and vanilla JavaScript |
| Local server | Apache, with XAMPP for Apache and PHP in the original Windows setup |
| Dependencies and mail | Composer and PHPMailer |

## Local installation and setup

1. Install PHP 8.2, Apache, Composer, and a dedicated MariaDB instance. Enable `pdo_mysql`, `mbstring`, `bcmath`, and `openssl`. Upload validation also uses `fileinfo`, GD with JPEG/PNG/WebP support, and Zip. Verify extensions in Apache's PHP runtime as well as the CLI.
2. Run `composer install`. Copy [config/local.example.php](config/local.example.php) to the ignored `config/local.php` and configure your local database endpoint and application account. Keep credentials out of Git.
3. Create an **empty** database with a separate administrator and import [database/schema.sql](database/schema.sql) using a MariaDB client that supports `DELIMITER`. The canonical schema defines **35 tables and seven triggers** and already incorporates Migrations 001–017. For an existing installation, verify its baseline, take a backup, and apply only missing migrations. Review the [table-level grant template](database/application-grants.example.sql) and the [database setup instructions](docs/local-installation.md#initialize-the-database). Fresh-install runtime verification of the grant template remains incomplete.
4. Serve `public/` through Apache and set `verification.base_url` to the public URL. When using the original XAMPP parent document root, verify that direct HTTP access to `config/`, `database/`, and other non-public directories is blocked.
5. Configure separate writable, canonical directories outside the checkout and document root for `avatar_storage`, `chat_attachment_storage`, `marketplace_document_storage`, and `submission_attachment_directory`. Verify the Apache PHP settings before enabling submission attachments. GigHub allows up to five deliverable files, 50 MiB per file and 100 MiB combined. Use `upload_max_filesize = 50M`, `post_max_size = 128M`, and `max_file_uploads` above five so excess uploads can be rejected by the application. See the [private storage guidance](docs/local-installation.md#configure-private-storage-and-verify) for directory access and isolation.
6. Use disposable Client and Freelancer accounts, verify their emails, and complete onboarding. Mail is disabled in the example configuration. Configure SMTP privately if testing real email delivery. Follow the [Admin provisioning procedure](docs/local-installation.md#provision-the-first-admin) and the [skills catalogue procedure](docs/skills-catalogue-plan.md).

For the full configuration and verification workflow, see the [local installation guide](docs/local-installation.md).
