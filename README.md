<a id="top"></a>

<p align="center">
  <img src="docs/screenshots/hero.webp" alt="Lebanon Tourism: the home page, the admin dashboard and a tour on a phone" width="100%">
</p>

<p align="center">
  <strong>A tour booking platform for Lebanon.</strong><br>
  Travelers book, operators publish, administrators run the platform.<br>
  A from-scratch rewrite of a student project, written to be <em>read</em> as much as run.
</p>

<p align="center">
  <img alt="Laravel 13" src="https://img.shields.io/badge/Laravel-13-FF2D20?logo=laravel&logoColor=white">
  <img alt="PHP 8.4" src="https://img.shields.io/badge/PHP-8.4-777BB4?logo=php&logoColor=white">
  <img alt="PostgreSQL 18" src="https://img.shields.io/badge/PostgreSQL-18-4169E1?logo=postgresql&logoColor=white">
  <img alt="React 19" src="https://img.shields.io/badge/React-19-61DAFB?logo=react&logoColor=black">
  <img alt="TypeScript strict" src="https://img.shields.io/badge/TypeScript-strict-3178C6?logo=typescript&logoColor=white">
  <img alt="Tailwind CSS 4" src="https://img.shields.io/badge/Tailwind_CSS-4-06B6D4?logo=tailwindcss&logoColor=white">
  <img alt="Docker Compose" src="https://img.shields.io/badge/Docker-Compose-2496ED?logo=docker&logoColor=white">
</p>

## Contents

- [At a glance](#at-a-glance)
- [See it in action](#see-it-in-action): four short recordings
- [Features by role](#features-by-role): [Traveler](#traveler) · [Operator](#operator) · [Administrator](#administrator) · [E-mails](#e-mails) · [On a phone](#on-a-phone)
- [Roles and permissions](#roles-and-permissions)
- [How it works](#how-it-works): architecture, booking and payment flow
- [Tech stack](#tech-stack)
- [Security highlights](#security-highlights)
- [Testing and quality](#testing-and-quality)
- [Quick start](#quick-start), [demo accounts](#demo-accounts), [everyday commands](#everyday-commands), [troubleshooting](#troubleshooting)
- [Project structure](#project-structure)
- [Documentation](#documentation)
- [Known limitations](#known-limitations)
- [Contributing](#contributing)
- [Regenerating the screenshots](#regenerating-the-screenshots)
- [Credits and licence](#credits-and-licence)

## At a glance

<table>
  <tr>
    <td width="50%"><img src="docs/screenshots/traveler-home.webp" alt="Home page with upcoming departures"></td>
    <td width="50%"><img src="docs/screenshots/traveler-tour.webp" alt="Tour detail page with itinerary and reviews"></td>
  </tr>
  <tr>
    <td><img src="docs/screenshots/traveler-checkout.webp" alt="Checkout with a discount code and wallet payment"></td>
    <td><img src="docs/screenshots/operator-dashboard.webp" alt="Operator dashboard with a year of bookings"></td>
  </tr>
  <tr>
    <td><img src="docs/screenshots/admin-dashboard.webp" alt="Administrator dashboard with monthly revenue"></td>
    <td><img src="docs/screenshots/admin-audit.webp" alt="Audit log of administrator actions"></td>
  </tr>
</table>

The screenshots show the app with [showcase data](#regenerating-the-screenshots):
the same code and the same rules, with a year of bookings and real photos.

## See it in action

Four main flows, recorded in the running app (each loops after 10 to 20
seconds; the time spent waiting for the server is cut).

<table>
  <tr>
    <td width="50%"><strong>Book a tour</strong><br>Search, open a tour, apply a code, pay from the wallet.<br><br>
      <img src="docs/screenshots/flow-book.webp" alt="Recording: a traveler searches for cedars, opens a tour, books two places with the code WELCOME10 and pays from the wallet"></td>
    <td width="50%"><strong>Cancel and get a refund</strong><br>The full amount goes back to the wallet.<br><br>
      <img src="docs/screenshots/flow-cancel.webp" alt="Recording: the traveler cancels the booking and finds the refund in the wallet history"></td>
  </tr>
  <tr>
    <td><strong>Add a season of dates</strong><br>An operator adds six weekly departures at once.<br><br>
      <img src="docs/screenshots/flow-dates.webp" alt="Recording: an operator adds a date repeated weekly for six weeks"></td>
    <td><strong>Approve a company</strong><br>The administrator's decision lands in the audit log.<br><br>
      <img src="docs/screenshots/flow-approve.webp" alt="Recording: an administrator approves a pending operator, then opens the audit log"></td>
  </tr>
</table>

## Features by role

### Traveler

#### Discover tours

The home page leads with the next departures. The catalogue filters by
region, city, category, length, price and rating; every filter is part of the
URL, so a search can be bookmarked or shared. On a tour page a full date is
marked *Sold out*; a tour whose every upcoming date is full gets a *Sold out*
badge in the catalogue.

<img src="docs/screenshots/traveler-home.webp" alt="Home page: hero, categories and upcoming departures">
<img src="docs/screenshots/traveler-search.webp" alt="Tour catalogue filtered by region">

#### Read before you book

A tour page has the photo, a day-by-day itinerary, the meeting point, the
upcoming dates with the spots left on each, and the reviews.

<img src="docs/screenshots/traveler-tour.webp" alt="Tour detail page">

<details>
<summary>Reviews with photos</summary>
<br>
<img src="docs/screenshots/traveler-reviews.webp" alt="Reviews with traveler photos">
</details>

#### Book with a discount, pay from the wallet or by card

Travelers choose the number of people, apply a discount code and pay from
their wallet or by card. **The browser never sends a price:** the quote and
the booking both come from the same server-side pricing service.

<img src="docs/screenshots/traveler-checkout.webp" alt="Checkout with a discount code applied">

<details>
<summary>The quote, zoomed in</summary>
<br>
<img src="docs/screenshots/traveler-quote.webp" alt="Quote with subtotal, discount line and total">
</details>

#### My bookings, cancellations and reviews

All trips in one list. Cancelling before the departure day refunds the full
amount to the wallet as travel credit. Travelers with a confirmed booking can
review the tour once, with up to three photos.

<img src="docs/screenshots/traveler-bookings.webp" alt="My bookings with upcoming, past and cancelled trips">

<details>
<summary>Cancelling a booking, and writing a review</summary>
<br>
<img src="docs/screenshots/traveler-cancel.webp" alt="Cancel dialog explaining the wallet refund">
<img src="docs/screenshots/traveler-review-form.webp" alt="Review form with a star rating and two photos">
</details>

#### Account and wallet

Profile, password, an e-mail change that is confirmed from the new inbox,
and the wallet: a balance plus an append-only history of every credit,
payment and refund.

<img src="docs/screenshots/traveler-account.webp" alt="Account page with a pending e-mail change and the wallet history">

<details>
<summary>The wallet ledger, zoomed in</summary>
<br>
<img src="docs/screenshots/traveler-wallet.webp" alt="Wallet history with credits, payments and a refund">
</details>

### Operator

#### Sign-up and approval

Companies register with their details. They can publish nothing until an
administrator approves them.

<img src="docs/screenshots/operator-pending.webp" alt="Operator area while waiting for approval">

<details>
<summary>Operator registration</summary>
<br>
<img src="docs/screenshots/operator-register.webp" alt="Registration form for tour companies">
</details>

#### Dashboard

Bookings, travelers and revenue per month (computed in SQL), and how full
the next departures are.

<img src="docs/screenshots/operator-dashboard.webp" alt="Operator dashboard with a monthly chart">

#### Tours and departures

Tours start as drafts. One form holds the photo, description, meeting point,
itinerary and departures; a date can be repeated weekly for up to 26 weeks.
Departures that already have bookings cannot be moved or deleted.

<img src="docs/screenshots/operator-tours.webp" alt="List of the operator's tours">
<img src="docs/screenshots/operator-editor.webp" alt="Tour editor with photo, itinerary and departures">

<details>
<summary>Weekly departures, and validation messages from the API</summary>
<br>
<img src="docs/screenshots/operator-departures.webp" alt="Departures section with the weekly repeat option">
<img src="docs/screenshots/operator-validation.webp" alt="Price field with the error message for a price above the limit">
</details>

#### Bookings and CSV export

<img src="docs/screenshots/operator-bookings.webp" alt="Operator bookings with filters and an export button">

### Administrator

#### Dashboard

<img src="docs/screenshots/admin-dashboard.webp" alt="Administrator dashboard with monthly revenue">

#### Users, operators and tours

Accounts are suspended, never deleted, so financial history stays
traceable. Wallet credits go through the same ledger as payments. Suspending
an operator hides its tours at once; archiving a tour locks it, so its
operator cannot publish it again.

<img src="docs/screenshots/admin-users.webp" alt="User list with a suspended account and the wallet credit dialog">
<img src="docs/screenshots/admin-operators.webp" alt="Operators: pending, approved and suspended">
<img src="docs/screenshots/admin-tours.webp" alt="Tour moderation with an archived and locked tour">

#### Bookings, discounts and catalogue

<img src="docs/screenshots/admin-discounts.webp" alt="Discount codes: active, expired, used up and paused">

<details>
<summary>All bookings, and the catalogue</summary>
<br>
<img src="docs/screenshots/admin-bookings.webp" alt="All bookings with statuses and the export button">
<img src="docs/screenshots/admin-catalog.webp" alt="Regions, cities and categories">
</details>

#### Audit log

Every administrator action (approvals, suspensions, credits, moderation,
new administrators) is recorded in an append-only table that the database
itself refuses to update or delete.

<img src="docs/screenshots/admin-audit.webp" alt="Audit log of administrator actions">

### E-mails

E-mails are queued and sent only after the database committed. In
development they are caught by [Mailpit](http://localhost:8025).

<img src="docs/screenshots/emails-trips.webp" alt="E-mails: verify address, reset password, booking confirmed">

<details>
<summary>Account e-mails</summary>
<br>
<img src="docs/screenshots/emails-account.webp" alt="E-mails: operator approved, confirm a new address, address changed">
</details>

### On a phone

<img src="docs/screenshots/mobile.webp" alt="Home, tour page and checkout on a phone">

<p align="right"><a href="#top">Back to top ↑</a></p>

## Roles and permissions

Access is declared once, on route groups in
[`backend/routes/api.php`](backend/routes/api.php); ownership of a record is
checked by policies. Hidden buttons in the frontend are only a convenience.

| What | Guest | Traveler | Operator | Admin |
|---|:-:|:-:|:-:|:-:|
| Browse and search tours, read reviews | ✓ | ✓ | ✓ | ✓ |
| Register, log in, reset a password | ✓ | | | |
| Profile, password, e-mail change, wallet history | | ✓ | ✓ | ✓ |
| Get a quote, book, cancel own bookings | | ✓ ¹ | | |
| Review a tour (after a confirmed booking, once) | | ✓ ¹ | | |
| Delete a review | | own | | any |
| Create and edit own tours and departures | | | ✓ ² | |
| See own bookings, export CSV, dashboard | | | ✓ ² | |
| Users: suspend, credit wallets, invite admins | | | | ✓ |
| Approve or suspend operators | | | | ✓ |
| Moderate any tour | | | | ✓ |
| All bookings, discounts, catalogue, audit log | | | | ✓ |

¹ with a verified e-mail address. ² with a verified e-mail address, once
the company is approved by an administrator.
Suspended accounts can do nothing that needs a login.

## How it works

### Architecture

One origin in development and production, so no CORS and the session cookie
just works.

```mermaid
flowchart LR
    B[Browser] -->|":5173 dev / nginx prod"| F[Vite or static React app]
    F -->|"/api, /sanctum, /storage"| N[nginx]
    N --> P[PHP-FPM: Laravel]
    P --> D[(PostgreSQL)]
    Q[Queue worker] --> D
    Q -->|e-mail| M[Mailpit / SMTP]
    P -.->|card payments| S[Stripe Checkout, optional]
    S -.->|signed webhook| N
```

A request goes through middleware (session and CSRF, authentication, active,
verified, role, rate limit), then a Form Request (validation), a thin
controller, a service (business rules, transactions and row locks) and a
Resource (the JSON shape). [Chapter 02](docs/02-architecture.md) follows one
booking through every layer.

### Booking and payment flow

```mermaid
sequenceDiagram
    participant T as Traveler
    participant API as Laravel
    participant DB as PostgreSQL
    participant G as Payment gateway
    T->>API: book departure (spots, method, code)
    API->>DB: transaction: lock departure, check spots, price via PricingService
    alt Wallet
        API->>DB: same transaction: booking confirmed, wallet debited
    else Card
        API->>DB: booking pending (spots held), commit
        API->>G: start payment (no lock held)
        G-->>API: paid / declined / redirect to Stripe
        API->>DB: confirm, or release the spots
    end
    API-->>T: booking (confirmation e-mail queued)
```

Money is integer cents everywhere. The wallet is a balance plus an
append-only ledger. Card payments use a fake gateway in development; with
`PAYMENT_GATEWAY=stripe` they go through Stripe Checkout and are confirmed
only by Stripe's signed webhook, never by the browser coming back
([chapter 05](docs/05-bookings-and-payments.md), [D26](docs/decisions.md)).

## Tech stack

| Layer | Technology | Why (see [decisions](docs/decisions.md)) |
|---|---|---|
| API | Laravel 13, PHP 8.4 | Hashing, signed URLs, rate limiting, CSRF, validation, policies and queues built in |
| Auth | Sanctum | Web: HttpOnly session cookie and CSRF, no tokens in `localStorage`. Mobile app: expiring bearer tokens |
| Database | PostgreSQL 18 | CHECK constraints, partial unique indexes, row locks; also sessions, cache and job queue |
| Frontend | React 19, TypeScript (strict), Vite, React Router, TanStack Query | Server state in React Query, UI state in components; no UI kit or state library |
| Styling | Tailwind CSS 4 | Design tokens in one file (`frontend/src/index.css`) |
| Runtime | Docker Compose: nginx, PHP-FPM, queue worker, Postgres, Mailpit, Vite | Same setup on Windows (WSL 2) and macOS; nothing to install but Docker |

## Security highlights

The original project had SQL injection, plain-text passwords, client-side
prices and more. [Chapter 06](docs/06-security.md) lists each weakness with
its fix and the test that proves it. In short:

- **The browser is never trusted:** prices, totals, discounts, owners, roles
  and file types are decided on the server.
- **Authorization in two places only:** route groups for "who may call
  this", policies for "is this record yours".
- **Validation in, Resources out:** every input is validated, every output
  is shaped; models are never returned directly.
- **Money and concurrency:** integer cents, row locks inside transactions,
  no external call while a lock is held, and the critical rules repeated as
  database constraints.
- **Uploads** are decoded and re-encoded, renamed and stripped of metadata.
- **Sessions, not tokens, in the browser:** HttpOnly cookies, CSRF, session regeneration,
  rate-limited logins with identical error messages, signed links for
  e-mails.
- **Headers:** a strict Content-Security-Policy without `unsafe-*`.

## Testing and quality

```bash
make test        # backend feature and unit tests, against a real Postgres test database
make pint        # PHP formatting (Laravel Pint)
make npm c="run build"   # TypeScript type check + production build
make npm c="run lint"    # oxlint
```

Feature tests send real HTTP requests to the app and check both the response
and the database afterwards. Security fixes come with a test that performs
the attack. [Chapter 08](docs/08-testing.md) explains how to write one.

<p align="right"><a href="#top">Back to top ↑</a></p>

## Quick start

Everything runs in Docker: you do **not** need PHP, Composer, Node or
Postgres on your machine. You need Docker, `make` and a terminal.

### 1. Prerequisites

**Windows**: WSL 2 with a Linux distribution (Ubuntu, Fedora, ...) and
Docker inside it (Docker Engine, or Docker Desktop with the WSL backend).
Run every command from a **WSL terminal**, not PowerShell.

**macOS** (Intel or Apple Silicon):

- Docker Desktop, [OrbStack](https://orbstack.dev) or Colima. Start it before
  continuing.
- The Xcode Command Line Tools, which provide `make` and `git`:

```bash
xcode-select --install
```

Details and alternatives: [docs/01-getting-started.md](docs/01-getting-started.md).

### 2. Run it

Open a terminal in the project folder, for example:

```bash
cd /mnt/c/Users/you/code/lebanon-tourism   # Windows, from WSL
cd ~/code/lebanon-tourism                  # macOS
```

Then, on both systems:

```bash
make setup
```

`make setup` checks that Docker is running, writes `.env` with your user id,
builds the images, installs PHP and npm dependencies, starts everything and
loads demo data. It takes a few minutes the first time.

| What | Where |
|---|---|
| The app | http://localhost:5173 |
| E-mails (Mailpit) | http://localhost:8025 |
| API directly | http://localhost:8080/api/tours |
| Postgres | `localhost:54320`, user/password `lebanon_tourism` / `secret` |

### Demo accounts

Every password is `password`.

| E-mail | Role |
|---|---|
| `traveler@lebanon-tourism.test` | Traveler with $1,500 wallet credit |
| `traveler2@lebanon-tourism.test` | Traveler with a few bookings |
| `unverified@lebanon-tourism.test` | Traveler who never verified the e-mail |
| `operator@lebanon-tourism.test` | Approved operator (Cedars Trails) |
| `operator2@lebanon-tourism.test` | Approved operator (Phoenician Journeys) |
| `pending@lebanon-tourism.test` | Operator waiting for approval |
| `admin@lebanon-tourism.test` | Administrator |

Discount codes: `WELCOME10` (10%), `SUMMER25` ($25 off), `EXPIRED5` (expired, to see the error).

### Everyday commands

```bash
make help        # list every command
make check       # is Docker installed and running?
make up          # start the stack
make down        # stop it (data is kept)
make logs        # follow the logs
make test        # run the backend test suite
make fresh       # wipe the database and reload demo data
make shell       # a shell inside the PHP container
make artisan c="route:list --path=api"
```

No `make` (Windows without WSL)? Every target is a thin wrapper around a
`docker compose` command: read the recipe in the [Makefile](Makefile), for
example `docker compose exec php php artisan test` for `make test`.

### Troubleshooting

| Symptom | Fix |
|---|---|
| `make check` says Docker is not running | Start Docker Desktop / OrbStack, run `colima start`, or start the Docker service in WSL. |
| `port is already allocated` | Another program uses 5173, 8080, 8025 or 54320. Change it in `.env` (e.g. `API_PORT=8090`), then `make up`. The app stays on http://localhost:5173. |
| Everything is slow on Windows (saves and logins take seconds) | The project is on a Windows drive (`/mnt/c/...`, OneDrive). Move it into the WSL file system (`~/code/...`) for native speed. |
| 502 Bad Gateway | The php container is still installing dependencies or migrating: `docker compose logs php`. |
| `419` in the browser | The CSRF cookie expired (e.g. after `make fresh`). Reload the page. |

More in [docs/01-getting-started.md](docs/01-getting-started.md#troubleshooting).

<p align="right"><a href="#top">Back to top ↑</a></p>

## Project structure

```
backend/                 Laravel API
  routes/api.php         every endpoint, grouped by who may call it
  app/Http/              middleware, Form Requests, thin controllers, Resources
  app/Policies/          record ownership
  app/Services/          business rules (booking, pricing, wallet, tours, ...)
  app/Payments/          payment gateways (fake, Stripe) and the webhook signature
  database/              migrations (with CHECK constraints), factories, seeders
  tests/                 feature tests (HTTP + Postgres) and unit tests
frontend/src/            React app
  router.tsx             every page, layouts and guards
  lib/                   API client, types, money and date helpers
  features/<area>/       pages and API hooks per area (tours, bookings, operator, admin, ...)
  components/ui/         small in-house components
docker/                  Dockerfiles and nginx / PHP / Postgres configuration
docs/                    the manual, the decision log, exercise write-ups, screenshots
tools/readme-shots/      generates the README screenshots
compose.yaml             development stack
compose.prod.yaml        production-like stack (example)
Makefile                 shortcuts for everyday commands
```

## Documentation

The [manual in `docs/`](docs/README.md) explains the why behind the code.

| Read | For |
|---|---|
| [Decision log](docs/decisions.md) | Every important choice, why, and what was rejected (D1–D32) |
| [01 Getting started](docs/01-getting-started.md) | Setup on Windows (WSL 2) and macOS, daily workflow, troubleshooting |
| [02 Architecture](docs/02-architecture.md) | The path of one request through every layer |
| [03 Authentication](docs/03-authentication.md) | Sessions, mobile tokens, CSRF, verification, password reset, roles, policies |
| [04 Database](docs/04-database.md) | Schema, constraints, money, transactions and locking |
| [05 Bookings and payments](docs/05-bookings-and-payments.md) | Booking flow, discounts, wallet ledger, card payments |
| [06 Security](docs/06-security.md) | Each weakness of the original project and its fix |
| [07 Frontend](docs/07-frontend.md) | Structure, data fetching, forms, guards |
| [08 Testing](docs/08-testing.md) | How the suite works and how to write a test |
| [09 Deployment](docs/09-deployment.md) | Production images, configuration, go-live checklist |
| [10 Exercises](docs/10-exercises.md) and [write-ups](docs/exercises/README.md) | Features built on top of the base, one write-up each |

**Where to start reading the code:** [`backend/routes/api.php`](backend/routes/api.php)
(every endpoint and who may call it), then
[`backend/app/Services/BookingService.php`](backend/app/Services/BookingService.php)
(the core business logic).

## Known limitations

Taken from the decision log and the exercise write-ups, where each is
explained:

- There is no scheduler in the development stack: stale pending card
  bookings are expired by `bookings:expire-pending`, which only the
  production stack schedules ([D18](docs/decisions.md)).
- Refunds always go to the wallet as travel credit; refunds to the card
  through Stripe are not built ([D26](docs/decisions.md)).
- A pending Stripe payment cannot be cancelled by the traveler; its spots
  are held until the Checkout Session expires
  ([exercise 9](docs/exercises/09-stripe-gateway.md)).
- Review photos cannot be changed after a review is posted
  ([exercise 8](docs/exercises/08-review-photos.md)).
- The admin searches (tours, users, bookings) are not indexed yet; the
  public search is ([D24](docs/decisions.md)).
- The production image built from a Windows/OneDrive checkout had read-only
  folders in a local test ([exercise 7](docs/exercises/07-csp-header.md)).

## Contributing

This is coursework and a teaching codebase, so changes follow a written
workflow ([AGENTS.md](AGENTS.md) §6): understand the code path first, plan,
write the failing test, make the smallest change, update every layer it
touches and the docs, then run the tests, Pint, the frontend build and lint.
One branch per change, cut from `main`.

## Regenerating the screenshots

The screenshots and recordings are generated, not edited by hand:

```bash
make screenshots   # every image and recording
make recordings    # only the four recordings
```

It builds a throwaway showcase database (your own data is untouched), drives
a headless browser through the app as each role, and composes the images and
recordings in [`docs/screenshots/`](docs/screenshots/). How it works, and how
to rebuild a single image:
[docs/screenshots/README.md](docs/screenshots/README.md).

## Credits and licence

- Tour and review photos: [Wikimedia Commons](https://commons.wikimedia.org),
  credited one by one in
  [backend/database/seeders/showcase/images/CREDITS.md](backend/database/seeders/showcase/images/CREDITS.md)
  (CC BY, CC BY-SA and CC0 licences).
- Screenshot font: [Inter](https://rsms.me/inter/) (SIL Open Font License).
- The project itself has no licence file yet: all rights are reserved by the
  author until one is added.

<p align="right"><a href="#top">Back to top ↑</a></p>
