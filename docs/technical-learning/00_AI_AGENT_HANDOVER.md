# GigHub technical handover

GigHub is a university FYP marketplace for hiring freelancers. Clients publish jobs, review bids, fund contracts with simulated money, and review work. Freelancers manage skills, find jobs, bid, and submit milestone or final deliverables. Administrators handle escalated disputes. Participants can use internal chat, notifications, reviews, and authorized attachment downloads.

## Source and operating context

| Item | Observed or documented state |
| --- | --- |
| Repository | `C:/xampp/htdocs/GigHub` |
| Branch | `feature/uat-ui-refinements` |
| HEAD | `d540c4e9a4932f0bbab5b711317b4cac3b596b4d` |
| Working tree | Dirty. Study the working copy and inspect its diff before changing anything. HEAD alone omits pending UAT and bid-award work. |
| Stack | PHP 8.2, PDO, MariaDB 10.4, Apache/XAMPP, server-rendered PHP views, CSS and vanilla JavaScript |
| Development setup | MariaDB loopback `127.0.0.1:3309`, database `gighub_dev`. Local overrides live in ignored `config/local.php`. See the installation guide and inspect setting names without exposing values. |
| Stable checkpoints | `stable-fyp-phase-f2`, `stable-pre-upload-ui-20261128` at `68ed767cfb9c16cf52413d1aa7112d8022b18e89`, and `stable-unified-file-upload-ui-20261128` at the inspected HEAD. |

## Status and open items

- The owner reports completing manual UAT through Phase 7. This is historical testing evidence. Acceptance of pending refinements, including Phase 4–7 changes, remains a separate question.
- The working source contains Banking, Progressive Payments, withdrawal password confirmation, submission attachments and shared upload UI. Feature flags, grants, storage permissions and service state need fresh verification for operational claims.
- The pending BUG-BID-001 patch restores the amount field in the award lookup. See [Core business logic](05_CORE_BUSINESS_LOGIC.md).
- The cancellation-request schema has a field for the original request reason. Persisting a distinct rejection reason requires a separately approved schema change. Consult the current UAT evidence for remaining screenshots, downloads and end-to-end top-up checks.
- No FYP report was available in the inspected repository. A report-to-code comparison remains open. The [installation guide](../local-installation.md) contains historical text describing `uploaded_files` as unused, while current submission code writes attachment metadata there.

## Continue safely

1. Start with the [README](../../README.md), [architecture](01_ARCHITECTURE.md) and [source map](03_SOURCE_CODE_NAVIGATION.md). In Antigravity, open the local repository and give the agent this handover. Ask it to check the branch and working diff before drawing conclusions.
2. Read schema and route handlers before proposing changes. Prefer current code over historical deployment status. Consult [Banking deployment verification](../phase23b-banking-deployment-verification.md) and [Banking activation evidence](../phase23b-banking-activation.md) when the task concerns those operations.
3. Keep write tests on an explicitly identified isolated schema and private storage with synthetic accounts. Preserve stable tags, existing changes, excluded files and recovery evidence. Obtain scope-specific approval for migrations, grants, financial writes and runtime changes.
4. Preserve transaction boundaries, row locks, state checks, ledger guards and authorization on downloads. A successful interface render provides limited evidence about those controls.

## Study sequence

Read [architecture](01_ARCHITECTURE.md) → [folders](02_FOLDER_STRUCTURE.md) → [source navigation](03_SOURCE_CODE_NAVIGATION.md) → [matching](04_JOB_MATCHING_ALGORITHM.md) → [business logic](05_CORE_BUSINESS_LOGIC.md) → [security and data](06_SECURITY_AND_DATABASE.md). Attempt the [presentation exercises](07_PRESENTATION_PREPARATION.md) before reading their answers.
