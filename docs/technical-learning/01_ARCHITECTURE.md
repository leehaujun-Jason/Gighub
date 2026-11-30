# Architecture

GigHub is a server-rendered PHP monolith. One application handles the website, form submissions, chat polling, authorization and financial workflows. Its three logical tiers are presentation, application and data. MVC describes the organization inside the application. Controllers handle HTTP concerns, views render HTML, and services and repositories divide the work typically associated with the model.

```mermaid
flowchart LR
  Browser["Browser · HTML, CSS, JavaScript"] --> Apache["Apache · PHP"]
  Apache --> Entry["public/index.php"]
  Entry --> Router["bootstrap/app.php · Router"]
  Router --> Controller["Controllers"]
  Controller --> View["PHP views and partials"]
  Controller --> Service["Services · validation and workflows"]
  Controller --> Repo["Repositories · PDO SQL"]
  Service --> Repo
  Repo --> DB[("MariaDB")]
  Service --> Files["Private attachment storage"]
  View --> Browser
```

## Request lifecycle

1. Apache serves assets from `public/assets/` and routes application requests through [public/index.php](../../public/index.php). The front controller reads `route` from the query string, sets response headers and delegates to the router.
2. [bootstrap/app.php](../../bootstrap/app.php) wires dependencies and binds HTTP methods and paths. [Router.php](../../app/Core/Router.php) dispatches handlers. Inspect this file when a form and its submit endpoint appear to share a URL.
3. [SecureSession.php](../../app/Core/SecureSession.php), [AuthSession.php](../../app/Core/AuthSession.php) and [AuthGuard.php](../../app/Core/AuthGuard.php) provide session handling and identity checks. Session identity and resource ownership are different checks.
4. [Database.php](../../app/Core/Database.php) creates the PDO connection from configuration. Repositories bind SQL parameters. Services own many multi-step transactions so related reads and updates share a connection.
5. A controller returns a response array. PHP views render using prepared data and shared layout partials. The entry point emits HTTP status, headers and body or streams approved submission attachments.

## Simple trace · Browse jobs

```mermaid
sequenceDiagram
  participant B as Browser
  participant C as PublicJobController
  participant R as PublicJobRepository
  participant D as MariaDB
  B->>C: GET /jobs with filters
  C->>R: count and browse
  R->>D: Query eligible jobs
  D-->>R: Page and total
  R-->>C: Result rows
  Note over C: Eligible signed-in freelancer can get skill match annotations
  C-->>B: Render jobs/index.php
```

## Complex trace · Fund an awarded job

```mermaid
sequenceDiagram
  participant B as Client browser
  participant C as EscrowController
  participant S as EscrowService
  participant R as Escrow and wallet repositories
  participant D as MariaDB
  B->>C: POST /client/jobs/fund/confirm
  C->>C: Verify Client identity and CSRF
  C->>S: fundJob
  S->>R: Lock and validate funding state
  R->>D: Read job, bid, wallet and escrow
  S->>R: Apply wallet debit, escrow, ledger, job transition
  R->>D: Write within transaction
  Note over S,D: Commit on success or roll back on failure
  C-->>B: Redirect or show an error
```

Follow `EscrowService::getFundingDetails` for the preview and `fundJob` for the transaction. The preview is useful for the user, but confirmation must validate current state again because wallet balance and job status may change between requests.
