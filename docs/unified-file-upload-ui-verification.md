# Unified file-upload UI verification

## Stable source recovery

The accepted version is identified by the annotated tag `stable-unified-file-upload-ui-20261128`. Resolve its commit with `git rev-parse stable-unified-file-upload-ui-20261128^{commit}`. The preceding version is `stable-pre-upload-ui-20261128`, commit `68ed767cfb9c16cf52413d1aa7112d8022b18e89`.

The earlier paired database and private files backup is at `C:/MariaDB_Recovery/GigHub_Clean_Test/private/stable-pre-upload-ui-20261128/paired`. It predates this UI enhancement. Its records must not replace newer database records or files without a separate recovery decision.

Before returning to either source version, preserve unfinished work, including untracked files, in a separate backup or commit. Check `git status --short` and resolve any checkout conflicts without discarding work. To inspect or restore the earlier source, use `git switch --detach stable-pre-upload-ui-20261128`. For the accepted upload version, use `git switch --detach stable-unified-file-upload-ui-20261128`. Return to development with `git switch feature/unified-file-upload-ui` when appropriate. Confirm compatible local configuration, application access and financial reconciliation after a source change. Decide separately whether data or file restoration is necessary.

## Completed authenticated marketplace acceptance

**PASS.** The existing synthetic Banking test database `gighub_bank017_261120015819f21d` supplied the full schema and target-only application privileges. The partial test schemas and retained recovery databases were left alone. A fresh application copy listened only on `127.0.0.1:18751` with a separate cookie, session directory and private file storage. Synthetic Client, Freelancer and unrelated Client accounts signed in through the normal HTTP login route. The test copy had mail, Banking and Progressive Payments disabled.

| Workflow | Authenticated result |
| --- | --- |
| Client job posting | Created a draft with two documents, verified owner download and unrelated-user denial, then published with retained attachments. |
| Client edit | A rejected file preserved the marked removal and original attachment. A successful edit retained one file, removed access to another and added a downloadable file. The approved browser check separately verified Undo before submission. |
| Freelancer bid | Rejected an unsupported file, persisted a valid proposal, verified byte-for-byte downloads for both participants, and denied an unrelated user. |
| Client and Freelancer disputes | Each role raised a separate dispute and uploaded evidence. Both participants could retrieve the stored WebP. An unrelated user was denied. |
| Internal Chat | The original thread accepted a document. Sender and recipient downloaded the original bytes, and an unrelated user was denied. The chat template, assets, controller, repository and storage source matched the stable checkpoint. |

The HTTP run recorded 46 passing checkpoints. Marketplace document removal revokes access through the application by removing its metadata. The existing backend retains the old blob in private storage. Test job and bid files used a dedicated private directory. Chat and dispute evidence used the existing shared storage implementation configured to a separate private test directory. Visual, submission and rollback results below were reused.

Normal GigHub home and login returned HTTP 200. Banking and Progressive Payments remained enabled. Read-only verification matched the stable development database's schema and record fingerprint, runtime grants and configuration. Wallet, escrow, disbursement and Banking reconciliation each reported zero violations.

No enhancement regression was found in the completed checks. The earlier standalone marketplace suite failures remain pre-existing. Final acceptance and a new Git checkpoint are recommended after user approval. Evidence is retained privately in `C:/MariaDB_Recovery/GigHub_Clean_Test/private/upload-marketplace-acceptance-20261128`.

## Final acceptance on 28 November 2026

The user approved the corrected design subject to consistency across forms. The desktop and mobile captures below cover all 12 rendered variants. Fresh Chrome checks on Edit Job, Milestone and Final Deliverable showed a white dashed grid with no outline at rest, the same white background with a solid outline during keyboard focus, and the original light blue-gray hover tint. The outline comes from `:focus-visible`. The focus indicator and approved component were preserved.

Fresh real multipart requests through PHP CGI and the existing submission service passed against new synthetic records in `gighub_schema_test`. Milestone submission, client revision request, freelancer resubmission, and final submission persisted their attempts and attachment metadata. Both participant roles could download attachments, and cross-project access was rejected. A real duplicate-key failure rolled back metadata and cleaned up the staged files. The earlier 30 isolated HTTP checks exercised the actual auth guard and controller with fixture sessions and mock persistence. No fresh browser sign-in was performed for the MariaDB run.

| Remaining authenticated workflow | Evidence and blocker |
| --- | --- |
| Post and edit a job | Browser and multipart fixtures cover selection, retained totals, Undo, submitted removal IDs and file validation. The isolated database lacks `job_requirement_documents` and the test account lacks the job-skill writes used by the real service. |
| Submit bid with attachment | Browser and multipart fixtures pass. The isolated `bids` table lacks the proposal attachment columns. |
| Client and freelancer disputes with evidence, including counterpart response | Real dispute form fixtures and image validation pass. The isolated database lacks `dispute_evidence_images`. |
| Internal Chat file upload | Composer, controller, repository, storage and assets have no diff against the stable checkpoint. The isolated schema lacks chat attachment storage columns and tables, and the account lacks chat message insert privileges. |

No new enhancement regressions were found in the checks completed. The existing standalone job, bid and dispute suite failures were previously reproduced on the stable tag. Closing the remaining gaps requires an existing full-schema isolated GigHub environment with attachment-scoped writes, private upload storage and synthetic Client and Freelancer accounts. A normal development login cannot resolve the isolation requirement.

Normal home and login pages returned HTTP 200. Banking remained enabled and unsuspended and Progressive Payments remained enabled. Read-only development comparison matched the checkpoint's schema, data, grants and configuration fingerprints, with zero wallet, escrow, disbursement and Banking reconciliation violations. The stable tag still resolves to the approved commit and all 19 excluded files matched their saved hashes.

Overall acceptance is **PARTIAL**. Visual consistency and submission integration passed. The missing authenticated workflows remain open before a final Git checkpoint. Private run evidence is under `C:/MariaDB_Recovery/GigHub_Clean_Test/private/upload-ui-final-acceptance-20261128`.

## Visual correction awaiting approval

Chrome confirmed that the Job form's registration stylesheet overrode the stable picker styles with its generic button and input rules. The picker computed to a green flex button with no border and a height of 74.8 px. Saved checkboxes took the input's full width, and the template displayed raw bytes. The corrected picker is a neutral grid with a dashed border and a desktop height of 180.4 px. The stable and corrected Milestone and Final controls matched in size, colors and dashed border and both showed `47 B / 100 MB` for the same file.

This correction changes `public/assets/submission-attachments.css`, `public/assets/submission-attachments.js`, `app/Views/partials/attachment-picker.php`, `app/Views/partials/submission-attachment-fields.php` and `tests/upload-picker-fixture.php`. Saved documents now use the selected-file row layout with file-type badges and readable sizes. The underlying checkbox remains keyboard-operable and uses the same form field. The marked row shows **Removed on save** and **Undo**.

[Edit Job before](C:/Users/Acer/.codex/visualizations/2026/11/21/01a1fe59-5af6-7ce3-bc4e-4588aeb8d639/upload-review/edit-job-before.jpg) · [Edit Job after](C:/Users/Acer/.codex/visualizations/2026/11/21/01a1fe59-5af6-7ce3-bc4e-4588aeb8d639/upload-review/edit-job-after.jpg) · [Stable Milestone](C:/Users/Acer/.codex/visualizations/2026/11/21/01a1fe59-5af6-7ce3-bc4e-4588aeb8d639/upload-review/milestone-stable.jpg) · [Corrected Milestone](C:/Users/Acer/.codex/visualizations/2026/11/21/01a1fe59-5af6-7ce3-bc4e-4588aeb8d639/upload-review/milestone-corrected.jpg) · [Stable Final](C:/Users/Acer/.codex/visualizations/2026/11/21/01a1fe59-5af6-7ce3-bc4e-4588aeb8d639/upload-review/final-stable.jpg) · [Corrected Final](C:/Users/Acer/.codex/visualizations/2026/11/21/01a1fe59-5af6-7ce3-bc4e-4588aeb8d639/upload-review/final-corrected.jpg)

| Rendered form | Desktop | Mobile |
| --- | --- | --- |
| Post a Job | [1280 × 900](C:/Users/Acer/.codex/visualizations/2026/11/21/01a1fe59-5af6-7ce3-bc4e-4588aeb8d639/upload-review/create-job-desktop.jpg) | [390 × 844](C:/Users/Acer/.codex/visualizations/2026/11/21/01a1fe59-5af6-7ce3-bc4e-4588aeb8d639/upload-review/create-job-mobile.jpg) |
| Edit Job | [1280 × 900](C:/Users/Acer/.codex/visualizations/2026/11/21/01a1fe59-5af6-7ce3-bc4e-4588aeb8d639/upload-review/edit-job-picker-desktop.jpg) | [390 × 844](C:/Users/Acer/.codex/visualizations/2026/11/21/01a1fe59-5af6-7ce3-bc4e-4588aeb8d639/upload-review/edit-job-picker-mobile.jpg) |
| Submit Bid | [1280 × 900](C:/Users/Acer/.codex/visualizations/2026/11/21/01a1fe59-5af6-7ce3-bc4e-4588aeb8d639/upload-review/create-bid-desktop.jpg) | [390 × 844](C:/Users/Acer/.codex/visualizations/2026/11/21/01a1fe59-5af6-7ce3-bc4e-4588aeb8d639/upload-review/create-bid-mobile.jpg) |
| Edit Bid | [1280 × 900](C:/Users/Acer/.codex/visualizations/2026/11/21/01a1fe59-5af6-7ce3-bc4e-4588aeb8d639/upload-review/edit-bid-desktop.jpg) | [390 × 844](C:/Users/Acer/.codex/visualizations/2026/11/21/01a1fe59-5af6-7ce3-bc4e-4588aeb8d639/upload-review/edit-bid-mobile.jpg) |
| Resubmit Bid | [1280 × 900](C:/Users/Acer/.codex/visualizations/2026/11/21/01a1fe59-5af6-7ce3-bc4e-4588aeb8d639/upload-review/resubmit-bid-desktop.jpg) | [390 × 844](C:/Users/Acer/.codex/visualizations/2026/11/21/01a1fe59-5af6-7ce3-bc4e-4588aeb8d639/upload-review/resubmit-bid-mobile.jpg) |
| Client Raise Dispute | [1280 × 900](C:/Users/Acer/.codex/visualizations/2026/11/21/01a1fe59-5af6-7ce3-bc4e-4588aeb8d639/upload-review/client-dispute-desktop.jpg) | [390 × 844](C:/Users/Acer/.codex/visualizations/2026/11/21/01a1fe59-5af6-7ce3-bc4e-4588aeb8d639/upload-review/client-dispute-mobile.jpg) |
| Freelancer Raise Dispute | [1280 × 900](C:/Users/Acer/.codex/visualizations/2026/11/21/01a1fe59-5af6-7ce3-bc4e-4588aeb8d639/upload-review/freelancer-dispute-desktop.jpg) | [390 × 844](C:/Users/Acer/.codex/visualizations/2026/11/21/01a1fe59-5af6-7ce3-bc4e-4588aeb8d639/upload-review/freelancer-dispute-mobile.jpg) |
| Counterpart Evidence | [1280 × 900](C:/Users/Acer/.codex/visualizations/2026/11/21/01a1fe59-5af6-7ce3-bc4e-4588aeb8d639/upload-review/dispute-response-desktop.jpg) | [390 × 844](C:/Users/Acer/.codex/visualizations/2026/11/21/01a1fe59-5af6-7ce3-bc4e-4588aeb8d639/upload-review/dispute-response-mobile.jpg) |
| Milestone Submission | [1280 × 900](C:/Users/Acer/.codex/visualizations/2026/11/21/01a1fe59-5af6-7ce3-bc4e-4588aeb8d639/upload-review/milestone-desktop.jpg) | [390 × 844](C:/Users/Acer/.codex/visualizations/2026/11/21/01a1fe59-5af6-7ce3-bc4e-4588aeb8d639/upload-review/milestone-mobile.jpg) |
| Final Deliverable | [1280 × 900](C:/Users/Acer/.codex/visualizations/2026/11/21/01a1fe59-5af6-7ce3-bc4e-4588aeb8d639/upload-review/final-desktop.jpg) | [390 × 844](C:/Users/Acer/.codex/visualizations/2026/11/21/01a1fe59-5af6-7ce3-bc4e-4588aeb8d639/upload-review/final-mobile.jpg) |
| Milestone Revision | [1280 × 900](C:/Users/Acer/.codex/visualizations/2026/11/21/01a1fe59-5af6-7ce3-bc4e-4588aeb8d639/upload-review/revision-desktop.jpg) | [390 × 844](C:/Users/Acer/.codex/visualizations/2026/11/21/01a1fe59-5af6-7ce3-bc4e-4588aeb8d639/upload-review/revision-mobile.jpg) |
| Final Deliverable Revision | [1280 × 900](C:/Users/Acer/.codex/visualizations/2026/11/21/01a1fe59-5af6-7ce3-bc4e-4588aeb8d639/upload-review/final-revision-desktop.jpg) | [390 × 844](C:/Users/Acer/.codex/visualizations/2026/11/21/01a1fe59-5af6-7ce3-bc4e-4588aeb8d639/upload-review/final-revision-mobile.jpg) |

[Empty state](C:/Users/Acer/.codex/visualizations/2026/11/21/01a1fe59-5af6-7ce3-bc4e-4588aeb8d639/upload-review/empty-job-desktop.jpg) · [Maximum count with pending removal](C:/Users/Acer/.codex/visualizations/2026/11/21/01a1fe59-5af6-7ce3-bc4e-4588aeb8d639/upload-review/maximum-undo-guard-desktop.jpg) · [Undo restored](C:/Users/Acer/.codex/visualizations/2026/11/21/01a1fe59-5af6-7ce3-bc4e-4588aeb8d639/upload-review/undo-restored-desktop.jpg) · [Validation error with valid selection retained](C:/Users/Acer/.codex/visualizations/2026/11/21/01a1fe59-5af6-7ce3-bc4e-4588aeb8d639/upload-review/validation-desktop.jpg) · [Mobile saved and selected rows with a long filename](C:/Users/Acer/.codex/visualizations/2026/11/21/01a1fe59-5af6-7ce3-bc4e-4588aeb8d639/upload-review/edit-job-mobile.jpg)

Visually inspected the rendered screenshots. The isolated browser checks passed 71 assertions per width. The offline submission suite passed 252 checks, attachment boundaries passed seven, and isolated multipart HTTP passed 30. The previous standalone marketplace failures also reproduced on the stable tag. Authenticated, database-backed marketplace coverage remains incomplete. The dispute fixtures render the real dispute banner and forms with synthetic context.

Internal Chat has no source diff. Authenticated chat uploads were outside this verification. Git HEAD and the stable tag both resolve to the approved commit, and all 19 excluded files matched their saved hashes. Visual acceptance is pending user approval.

## Scope and behavior

The shared attachment picker follows the approved submission layout with a browse and drop area, selected files, removal controls, a file count, combined size, and a usage bar. Images get thumbnails in the dispute workflows. The native file input remains available when JavaScript is unavailable.

| Workflow | Existing limits and behavior |
| --- | --- |
| Client job create and edit | Five saved or new documents, 10 MiB each, with PDF, DOCX, XLSX, TXT and CSV accepted. Files already saved count toward capacity. Removal takes effect when the job is saved. |
| Freelancer bid create, edit and resubmit | One optional document, 10 MiB, with the same document types. The saved document remains linked until replaced. The size meter measures the pending replacement because the bid has no saved size metadata. |
| Client and Freelancer disputes and counterpart responses | Six JPEG, PNG or WebP images, 5 MiB each. The existing 12-megapixel server limit remains in effect. |
| Milestone, final deliverable and revisions | Five attachments, 50 MiB each and 100 MiB combined, with the existing file types, required description, optional link, and attempt history. |

The upload audit covered multipart forms, file inputs and server file handlers. Internal Chat and Admin Investigation Chat share an unchanged message composer. Profile avatar inputs are outside the attachment workflows. No migration, grant, feature-flag, storage-policy or service configuration change was required.

## Implementation

- `app/Views/partials/attachment-picker.php` and `public/assets/submission-attachments.{css,js}` render and manage the shared picker, including retained files and per-form submission protection.
- `app/Views/client/jobs/form.php`, `app/Controllers/ClientJobController.php`, and `app/Services/MarketplaceDocuments.php` show retained documents and sizes and preserve pending removal selections on validation errors.
- `app/Views/bids/form.php` and `app/Views/partials/dispute-evidence-uploader.php` configure the bid and dispute variants.
- `app/Views/partials/submission-attachment-fields.php` and `app/Views/freelancer/submissions/{create,final}.php` use the shared picker for submissions and revisions.
- `tests/upload-picker-fixture.php` and `tests/upload-picker-checks.js` exercise the picker with synthetic files on an opt-in loopback PHP server.

## Verification

| Check | Result |
| --- | --- |
| PHP syntax, JavaScript syntax, Git whitespace | PASS |
| `php tests/submissions.php` | 252 passed |
| `php tests/submission-attachment-limits.php` | 7 passed |
| `python tests/submission-attachments-http.py` against the isolated PHP fixture | 30 passed, including multipart parsing, rejection and rollback, download authorization, milestone revisions and final submission |
| Browser fixture `?checks=1` | 52 assertions passed across job create/edit, bid create/edit/resubmit, and three dispute panels. Checked synthetic drop events, removal, retained totals, limits, previews, and publish intent. |
| Focused isolated multipart fixture | Six cases passed, including document, bid and image upload validation and rejection of an unsupported type. Files were synthetic and isolated from application records. |
| Responsive evidence | Desktop at 1280 × 900 and mobile at 390 × 844. The mobile picker fit the viewport without horizontal overflow. |
| Normal Apache | Home page and both shared assets returned HTTP 200. |
| Financial reconciliation | Zero wallet, escrow, disbursement and Banking violations. The development schema/data, runtime grants and configuration fingerprints matched the stable checkpoint. Banking and Progressive Payments remained enabled. |

The standalone job-posting, bidding and dispute suites exited 255 on both the candidate and an archived copy of the stable tag. The focused fixtures exercised the affected controls and multipart boundaries. Browser drop events were synthetic. This run did not create persisted marketplace rows, submit forms under normal accounts, or rerun the earlier paired restore. Verification is partial for authenticated, database-backed end-to-end marketplace workflows.

## Git review and evidence

Branch `feature/unified-file-upload-ui` and the tagged baseline still point to `68ed767cfb9c16cf52413d1aa7112d8022b18e89`. All 19 excluded untracked files matched their checkpoint backup SHA256 hashes. The diff contains the picker, its workflow integration, test fixtures and this report. Chat has no diff. Implementation changes remain unstaged.

Private evidence is under `C:/MariaDB_Recovery/GigHub_Clean_Test/private/upload-ui-verification-20261128`. Screenshots `unified-upload-desktop.jpg` and `unified-upload-mobile.jpg` are in the Codex workspace output directory.
