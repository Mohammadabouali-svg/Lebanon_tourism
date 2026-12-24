# Decision log

Every project is a pile of decisions. Writing them down, with the reason and
the alternatives that were rejected, saves the next developer (often future
you) from re-arguing them, or from "fixing" something that was deliberate.

Each entry follows the same shape: **context → decision → consequences**.
Professional teams call these *Architecture Decision Records* (ADRs).

---

## D1. Laravel rather than Symfony

**Context.** Both are excellent, mature PHP frameworks. The developer this
project is written for knows plain PHP and mysqli.

**Decision.** Laravel 13.

**Why.**
- The learning curve is gentler: conventions over configuration, one obvious
  place for each thing (routes, controllers, requests, policies, resources).
- The pieces the original project got wrong come built in and battle-tested:
  password hashing, signed URLs, password reset tokens, rate limiting, CSRF,
  validation, authorization policies, queues.
- Very large community and documentation: answers are easy to find.

**Consequences.** Laravel hides some machinery (facades, magic methods). When
something feels like magic, open the class: `vendor/` is on your disk on
purpose, and "Go to definition" works.

## D2. A JSON API plus a React single-page app, not server-rendered templates

**Decision.** API + React, but kept boring: one origin, cookie
sessions, no JWTs, no state-management library.

**Why.**
- The separation *forces* the lesson the original project needs most: the
  server cannot trust anything the browser sends. With the browser being a
  separate program, it is obvious that a hidden `base_price` field can be
  edited.
- It mirrors how most companies build web products today.
- The boundary (HTTP + JSON) is easy to test: every rule is covered by
  backend tests without a browser.

**Alternative.** Laravel + Blade (+ Livewire) would be fewer files and one
language. A perfectly good choice for this app; the security lessons are the
same.

## D3. PostgreSQL

**Decision.** Postgres 18.

**Why.** Strict by default (no silent truncation of values, a real `boolean`,
real `CHECK` constraints), generated columns, partial indexes, `ILIKE`. These
let the database enforce rules itself (see D6).

## D4. Session cookies (Laravel Sanctum "SPA mode"), not tokens in localStorage

**Decision.** The SPA authenticates with Laravel's normal session cookie
(HttpOnly, SameSite=Lax). Sanctum adds CSRF protection with the XSRF-TOKEN
cookie and header.

**Why.** A token in `localStorage` is readable by any JavaScript on the page,
so one XSS bug leaks every session. An HttpOnly cookie cannot be read by
JavaScript at all. Details in [03-authentication.md](03-authentication.md).

**Consequence.** The browser must reach the API on the same site as the SPA.
That is the next decision.

**Update (D32).** This still holds for the web app. The mobile app is not a
browser: it uses a token, kept in the phone's secure storage and issued by
separate endpoints that the web app never calls.

## D5. One origin: the browser only ever talks to one host

**Decision.** In development the Vite server proxies `/api`, `/sanctum` and
`/storage` to nginx. In production nginx serves the built SPA and proxies the
API. The browser sees one origin in both cases.

**Why.** No CORS configuration, no third-party-cookie issues, and dev behaves
like prod.

## D6. The database enforces the critical rules too

**Decision.** Besides PHP validation, the schema has `CHECK` constraints, foreign
keys with `RESTRICT`, unique and partial unique indexes. Examples: a wallet
balance can never be negative, a tour can never be overbooked, a booking's
totals must add up, one review per traveler per tour.

**Why.** Code has bugs, scripts bypass the code, two requests race each other.
The database is the last line of defence and the only one that sees every
write. See [04-database.md](04-database.md).

## D7. Money is an integer number of cents

**Decision.** `price_cents`, `total_cents`, `balance_cents`... as integers,
everywhere: database, PHP, JSON. The React app formats them for display.

**Why.** Floating point cannot represent most decimal fractions exactly
(`0.1 + 0.2 !== 0.3`). The original stored money as `double` and as
`decimal(10,0)` (which silently dropped the cents).

## D8. Business logic lives in service classes, controllers stay thin

**Decision.** `BookingService`, `WalletService`, `PricingService`,
`TourService` hold the rules. Controllers translate HTTP to a method call and
back.

**Why.** Rules become reusable (an admin action, a CLI command, a seeder) and
testable. The seeder in this project books tours through `BookingService`, so
even demo data obeys the rules.

**Alternative.** "Action" classes (one class per use case) are also popular.
Services were chosen because the booking rules share private helpers.

## D9. Authorization is declared on route groups and policies, never sprinkled

**Decision.** `routes/api.php` groups routes by audience (`role:admin`, ...).
Ownership checks ("is this *your* tour?") live in policies.

**Why.** In the original, every admin file had to remember its own check and
most forgot. With groups, a new endpoint is protected by the group it is
added to.

## D10. Users are suspended, not deleted

**Why.** Bookings, payments and ledger entries must stay traceable. Deleting
a user would orphan them or delete financial history.

## D11. Wallet = balance + append-only ledger, updated under a row lock

**Why.** The balance alone cannot answer "where did my money go?". The lock
(`SELECT ... FOR UPDATE`) prevents two simultaneous payments from both
spending the same money. See [05-bookings-and-payments.md](05-bookings-and-payments.md).

## D12. Card payments go through a `PaymentGateway` interface with a fake driver

**Why.** Real card handling (Stripe, ...) needs an account and keys, and card
numbers must never touch our server. The interface shows where a real
provider plugs in. The fake gateway declines everything in production, so a
misconfiguration cannot give tours away. Exercise 9 added the Stripe driver
and changed the interface from `charge()` to `startPayment()`, because a
hosted payment page answers later, through a webhook (D26).

## D13. Uploaded images are re-encoded

**Why.** Validation alone trusts the file's claimed type. Re-encoding keeps
only the pixels: hidden payloads and GPS metadata are dropped, and the file
name and extension are ours. See [06-security.md](06-security.md).

## D14. Docker for everything, bind-mounted source in development

**Decision.** PHP, Composer, Node, Postgres and Mailpit all run in
containers. Your source folders are mounted into them.

**Why.** Same versions for everyone, whether they use Windows (WSL 2) or
macOS (Intel or Apple Silicon), nothing to install besides Docker and `make`,
and the production images are built from the same Dockerfiles. One
`make setup` works on both systems; the only per-machine values (user id,
file-watching mode) are detected by `make env`.

**Trade-off.** Bind-mounted folders are slower than the container's own file
system. It matters most for a project on a Windows drive reached from WSL
(`/mnt/c`, `/mnt/j`): the first requests after a change are slower and file
watching needs polling. Keeping the project in the WSL file system (Windows)
or in your home folder with VirtioFS or OrbStack (macOS) avoids most of it.
See [01-getting-started.md](01-getting-started.md#performance-notes).

**Alternative.** Named Docker volumes for `vendor/` and `node_modules/` are
faster, but those folders then disappear from your editor, and reading the
framework's source is part of learning it.

## D15. Tests run against Postgres, not SQLite

**Why.** Row locks, `CHECK` constraints, partial indexes and `ILIKE` behave
differently (or not at all) in SQLite. A test suite must exercise the database
that production uses.

## D16. What was deliberately left out

To keep the project teachable, some things are listed as exercises instead of
being built: e-mail address change with re-verification (since built in
Exercise 4, see D20), cleanup of stale
`pending` card bookings (since built in Exercise 5, see D18), a real Stripe
driver (since built in Exercise 9, see D26), recurring departures (since built in Exercise 10, see D23), full-text
search (Exercise 11 made the search fast with trigram indexes instead, see
D24), admin "lock" on moderated tours (since built in Exercise 6, see D19).
See [10-exercises.md](10-exercises.md).

## D17. The tour price cap is validation only, not a database constraint

**Context.** Exercise 2 caps tour prices at $10,000 (`max:1000000` cents in
`TourRequest`). Invariant 15 says critical rules are also database
constraints, so a `CHECK (price_cents <= 1000000)` was considered.

**Decision.** The cap lives only in `TourRequest`. The existing
`tours_price_positive CHECK (price_cents > 0)` stays the database's guard.

**Why.** Constraints protect *integrity*: a negative price or an overbooked
tour is corrupt data, whatever the product wants. A price of $12,000 is not
corrupt, it is just above today's business policy, and policies change. Every
change of a CHECK needs a migration, and adding one to a live table fails
outright if any existing row breaks it. The only way to write a tour price is
the operator create/update endpoint, which always runs `TourRequest`, so a
hostile client (curl) cannot get round the rule.

**Consequences.** Server code (seeders, tinker, a future import) could store
a higher price. A tour created before the cap with a higher price can still
be read and booked, but must be lowered to $10,000 before the operator can
save any edit to it.

**Rejected.** A `CHECK` constraint (couples a product limit to the schema;
would need `NOT VALID` or a data clean-up on a real database). Enforcing the
limit in `TourService` (it is a plain input bound, which is the Form
Request's job, and the 422 field error is what the form displays).

## D18. Stale pending card bookings expire after 15 minutes

**Context.** A card booking holds its spots as `pending` while the card is
charged outside any transaction (chapter 05, "Booking with a card"). If the server crashes
between the charge and the confirmation, the booking is never confirmed or
released. Exercise 5 asks for a scheduled command that marks such bookings
`failed` and releases their spots.

**Decision.**
- `bookings:expire-pending` runs **every minute** with `withoutOverlapping()`
  and calls a new public `BookingService::expireStalePending()`. The timeout is
  `config('payments.pending_timeout_minutes')` (15), next to the gateway
  configuration it must stay above.
- `releaseSpots()` stays **private**. The public method locks each booking and
  re-checks that it is still `pending` and older than the cutoff before
  releasing, one short transaction per booking (the `cancel()` pattern).
- `markPaid()` also locks the booking and confirms it **only if it is still
  pending**. A charge that succeeds after expiry leaves the booking `failed`,
  credits the amount to the wallet as travel credit, and returns the new code
  `booking_expired`.
- A booking expired after a crash is **not refunded** automatically; it is
  logged for manual reconciliation. No e-mail is sent.
- **No new index** on `(status, created_at)`.

**Why.** Making `releaseSpots()` public would let a caller release the spots of
a booking that is already cancelled or failed, counting them back twice. Without
the check in `markPaid()`, a slow charge could confirm a booking whose spots
were already given to someone else: overbooking (proven by
`test_a_charge_that_succeeds_after_expiry_does_not_confirm_the_booking`, which
got 201 before the fix). In the late-charge case we *know* the card was
charged, so the traveler is made whole, consistent with the cancellation
policy. In the crash case we do not know, and the fake gateway cannot be
asked, so an automatic credit could hand out money for an unpaid booking. One
transaction per booking keeps locks short and isolates failures. Every minute
bounds how long spots are held (about 16 minutes); the query is cheap at this
project's size, since few rows are ever pending.

**Consequences.** A traveler whose card was charged just before a crash ends
up with a `failed` booking until someone reconciles it by hand; a real
provider's webhook (Exercise 9) should settle that case. (Since Exercise 9,
D26: with Stripe the payment is reported by the webhook even if our request
died, a late payment is credited once, and the timeout is 35 minutes because
a Checkout Session stays payable for 31.) Travelers are not
notified of an expiry. The scheduler only runs in the production compose file,
so in development the command must be run by hand. If the bookings table grows
large, a partial index `ON bookings (created_at) WHERE status = 'pending'`
would make the query constant-time (see Exercise 11).

**Rejected.** Making `releaseSpots()` public as it is (no re-check). One
transaction for all stale bookings (long locks, one failure rolls back all).
Crediting the wallet on every expiry (free money when the card was never
charged). An e-mail to the traveler (in the crash case we cannot say whether
they paid). Running every five minutes (spots held up to 20 minutes for no
real saving).

## D19. The admin moderation lock is a service rule, not a policy or Form Request

**Context.** An operator could re-publish a tour an admin had archived.
Exercise 6 adds `moderated_at`: while it is set, the operator cannot change
the tour's status. The exercise asks where that rule belongs: Form Request,
policy or service. Two facts shape the answer. Every operator save sends a
`status` (`TourRequest` requires it), so the rule must compare the requested
status with the stored one. And the operator remains the tour's owner, who
may still fix its other fields.

**Decision.**
- The rule lives in **`TourService`**. `save()` already locks the tour row to
  check `booked_spots`; it now reads `status` and `moderated_at` from the
  locked row too, and throws `BusinessRuleException::tourModerated()` (422,
  code `tour_moderated`) when a locked tour's status would change. Sending the
  current status again is allowed, and so are edits to all other fields.
- The admin side moves into **`TourService::moderate()`**: one transaction,
  the same row lock, `forceFill` for the non-fillable `moderated_at`.
  Archiving sets the lock (keeping the original time if it was already set);
  any other status reinstates the tour and clears it. There is no separate
  unlock endpoint, and an admin publishing does not lock.
- A **`CHECK (moderated_at IS NULL OR status = 'archived')`**
  (`tours_moderated_means_archived`) states what the lock means.
- `TourResource` exposes `moderated_at`; the operator's form disables the
  status select and shows the reason.

**Why.** A **Form Request** would read the stored tour *before* the
transaction. An admin archiving between validation and save would then not be
seen (a time-of-check/time-of-use race). It would also put a business rule
into the validation layer (§5). A **policy** answers "may this user act on this
record?". The honest answer here is yes: the operator may edit their tour.
Refusing `update()` would block every edit of a locked tour. A separate
`changeStatus` ability would need the controller to compare the input with the
stored status, which is business logic outside the service. Either way the
answer would be a 403 "This action is unauthorized", which misleads the
operator. In the **service** the check runs under the row lock, so admin and
operator requests on the same tour are serialised (invariant 13). The error
has a stable code (invariant 22) that the form maps to the status field. Any
future caller (an import, a command) gets the rule for free. All three options
run on the server, so none of them can be got round with curl; the
differences are the race, the meaning of the error and the layer.
The CHECK is integrity, not a tunable limit like D17's price cap: a locked
*and* published tour would be contradictory data.

**Consequences.** Every published tour has `moderated_at` NULL, so the
field can be shown publicly without revealing anything. An admin who wants to
lift the lock but leave the tour hidden sets it to `draft`. An operator may
still delete a locked tour that has no bookings (unchanged; a possible
follow-up). If moderation ever needs a lock on non-archived tours (e.g. "locked
as published"), the CHECK must be replaced in a new migration.

**Rejected.** A Form Request `after()` rule (race, wrong layer). A
`TourPolicy` ability (403 with the wrong meaning, blocks other edits, input
logic in a policy). Locking on every admin status change plus an unlock
endpoint (a new route and button for a case the exercise does not need). A
lock independent of the status (most flexible, most to build, and no
constraint could state its meaning).

## D20. E-mail change: a pending column, verified before the swap

**Context.** Exercise 4 lets users change their e-mail address. Changing it
directly would be dangerous: a typo locks the user out (login, password
reset and every notification use the address), and an attacker holding a
stolen session could move the account to their own inbox and then reset the
password. `email` is fillable (sign-up needs it), so adding it to
`UpdateProfileRequest` would have changed it instantly.

**Decision.**
- **One nullable `users.pending_email` column**, not fillable, lower-cased by
  a mutator, written only by `EmailChangeService`. A new request overwrites
  it, which also invalidates every older link. A **CHECK
  `users_pending_email_differs`** states that a pending address differs from
  the current one. There is **no unique index** on `pending_email`.
- **Requesting** (`POST /api/user/email-change`) requires the **current
  password** (as for a password change) and is throttled to 6 per minute. The
  Form Request refuses the current address and a taken one with ordinary 422
  field errors.
- **The link** reuses the verification design: a relative temporary signed
  route (60 minutes), the hash of the *pending* address, a React page that
  calls `POST /api/email/change/{id}/{hash}`, no login needed.
- **The swap** (`EmailChangeService::confirm()`) runs in one transaction under
  a row lock: the hash must match the address pending now (403 otherwise),
  the address must still be free (`BusinessRuleException::emailTaken()`,
  code `email_taken`, with the unique index on `email` as the backstop), then
  `email` = new, `pending_email` = null, `email_verified_at` = now, and the
  old address's password reset tokens are deleted. After the commit, the
  **old address is notified**.
- Sessions are left alone; `DELETE /api/user/email-change` cancels.

**Why.** Verifying before swapping is the exercise's point: the account keeps
a working address at every moment. The password re-check means a stolen
session is not enough; the notice to the old address warns the owner if the
password was stolen too. A unique index on `pending_email` would let anyone
*block* an address by requesting it first, so uniqueness is enforced where it
matters: on `email`, at the swap. Refusing a taken address at request time
leaks nothing new (the public sign-up form already answers "taken") and is
behind login, password and a rate limit. The reset-token cleanup closes a
real hole: the tokens are keyed by e-mail, so a token for the old address
would otherwise reset the password of whoever signs up with that address
next. The rules are in a service (§5) because they need the row lock and the
re-check at swap time; the Form Request only shapes input.

**Consequences.** `UserResource` gains `pending_email` (additive, backward
compatible). A user who requests A, cancels, and requests A again within the
hour makes the first link valid again. It only ever reaches the same inbox,
for the same address, so this is accepted. The old-address notice has no
"undo" link; a user who did not make the change must contact support. A
suspended user's link still works if they were suspended after requesting
(the request itself needs `active`); a possible follow-up.

**Rejected.** An `email_changes` table (history and several open requests:
nothing needs them; Exercise 12's audit log is the place for history).
Swapping immediately and verifying afterwards (the typo/lock-out problem the
exercise describes). Notifying the old address at request time (earlier, but
without a cancel link in that e-mail it cannot stop anything). Ending all
sessions at the swap (would log out the real owner as easily as an attacker,
and the password did not change). Removing `email` from `#[Fillable]` (sign-up
and admin creation set it legitimately; it would touch code outside this
exercise. A possible separate clean-up).

## D21. Review photos: a capped child table, cleaned up by the service after commit

**Context.** Exercise 8 allows up to three photos per review. Reviews already
had one optional photo in `reviews.photo_path`, written by the controller.
Files are not part of database transactions, and three 5 MB photos did not fit
in the 10 MB request limit (PHP `post_max_size`, nginx `client_max_body_size`).

**Decision.**
- **A `review_photos` child table** (`review_id`, `position`, `path`), FK
  `ON DELETE CASCADE` (photos are owned by their review). "At most three" is a
  database fact without a trigger: CHECK `review_photos_position_range`
  (`position BETWEEN 1 AND 3`) plus a unique index on `(review_id, position)`.
- **`photo_path` is migrated and dropped** in a separate migration
  (`INSERT ... SELECT` as position 1, then `DROP COLUMN`). `down()` copies
  position 1 back; photos 2 and 3 are lost on rollback (files stay on disk).
- **API:** `photo_url` is replaced by `photos: [{id, url}]` (upload order); the
  request field `photo` is replaced by `photos[]` (`array|max:3`, each
  `image|mimes:jpg,jpeg,png,webp|max:5120`). No transition period: the React
  app is the only client and ships with the API.
- **Size:** 5 MB per photo is kept; the request limit is raised to 20 MB
  (`post_max_size = 20M`, `client_max_body_size 20m` in dev and prod).
- **`ReviewService`** (`create`, `delete`) owns the file handling: photos are
  stored first (outside any transaction), the review and its photo rows are
  inserted in one transaction, and on *any* failure (a photo that GD cannot
  decode, the unique index refusing a duplicate review) every file already
  written is deleted again. On delete, the paths are read, the review is
  deleted (rows cascade), and the files are deleted **after the commit**.

**Why.** A child table makes "how many" and "in what order" plain data, and
the CHECK + unique index enforces the cap even under a race or a future code
path that forgets validation, at almost no cost (unlike D17's price cap, the
limit is part of the storage shape, not a business number that may change).
Keeping one source of truth avoids every reader having to merge two places.
Phone photos are often 3-6 MB, so lowering the per-photo limit would have
refused ordinary uploads; the bigger body is bounded by `throttle:uploads`
(10/min) and the verified-traveler route group, and ImageUploader shrinks
every photo to 1600 px. The service follows `TourService::save()`: the
controller stays thin, and the cleanup sits next to the code that created the
files.

**Consequences.** The database cascades (review → photos, and tour/user →
reviews) never touch files. Today the tour/user cascades cannot fire with
reviews present: users are never deleted (invariant 21), and
`TourService::delete()` refuses a tour with bookings, which every reviewed
tour has (`bookings.tour_id` is also `restrictOnDelete`). A future "delete
user/tour" feature must delete review photo files itself. A request above
20 MB gets a 413 from nginx/PHP without a field error (the UI shows a generic
message). Photos can only be added when the review is written.

**Rejected.** `photo_1..3` columns (order and count become code, not data). A
trigger counting rows (more to explain, and racy without a lock). Validation
only (cheap to enforce in the schema, so no reason not to). Keeping
`photo_path` alongside (two sources of truth). Accepting both `photo` and
`photos[]` (a code path for a client that does not exist). Lowering photos to
3 MB (refuses ordinary phone photos). Deleting files in a model `deleting`
event (runs before the commit, so a rollback would leave rows pointing to
deleted files, and hides a side effect in the model).

## D22. Content-Security-Policy: strict, enforced, from one nginx snippet

**Context.** Exercise 7 asks for a strict `Content-Security-Policy` in
`docker/nginx/prod.conf`. A `curl -I` on the production stack first showed a
worse gap: nginx copies `add_header` from the server block only into
locations that define **no** `add_header` themselves. `location /`
(`Cache-Control`), `/assets/` (`Cache-Control`) and `/storage/` (its own
`nosniff`) each had one, so `index.html` and the bundles got **none** of the
server-level `X-Content-Type-Options`, `X-Frame-Options` and `Referrer-Policy`
headers; only `/api` and `/sanctum` did. A CSP added at server level would
never have reached the page.

**Decision.**
- **One snippet**, `docker/nginx/security-headers.conf`, copied by the nginx
  Dockerfile to `/etc/nginx/snippets/` (not `conf.d/`, which nginx loads at
  http level). It is included at server level and in every location that has
  an `add_header` of its own. It sends the three existing headers and
  `Content-Security-Policy $content_security_policy`.
- **Two policies, one header.** The server block sets the variable to
  `default-src 'none'; frame-ancestors 'none'` (API JSON, uploads, bundles,
  errors never need to load anything); `location /` sets it to the page
  policy. A variable instead of two `add_header` lines, because a browser
  enforces every CSP header it receives, so two would intersect and break
  the page.
- **The page policy:** `default-src 'self'; script-src 'self'; style-src
  'self'; img-src 'self' blob:; connect-src 'self'; font-src 'self';
  object-src 'none'; base-uri 'none'; form-action 'self'; frame-ancestors
  'none'`. No `'unsafe-inline'` / `'unsafe-eval'`. `blob:` is for the upload
  previews (`URL.createObjectURL`); `data:` (in the exercise's example) is
  left out because the build and the code use none. `X-Frame-Options: DENY`
  stays next to `frame-ancestors` for old browsers.
- **Enforced right away**, not `Content-Security-Policy-Report-Only`, and no
  `report-uri` / `report-to` endpoint.
- **Nothing in development.** Vite serves the pages there and needs inline
  scripts and a websocket for hot reload.
- **No `upgrade-insecure-requests`.** Every URL is relative (same origin), so
  there is nothing to upgrade; HTTPS belongs to the TLS proxy (and HSTS).

**Why.** The snippet fixes the inheritance trap once for every location and
gives the headers one source of truth, with a rule a reader can follow ("a
location with `add_header` includes the snippet"). Repeating the lines per
location would drift, and nginx's newer `add_header_inherit` directive is
less obvious to a reader. Each source in the policy is one the app really
uses; anything wider would allow attacks without serving a feature. The
browser check on the production stack (every role, every page with images,
previews, charts and lazy chunks) found nothing blocked, so a Report-Only
phase would have added nothing, and a report endpoint would be a new
unauthenticated public write endpoint (spam, storage) for a single-origin app
we fully control. A dev CSP would have to allow inline scripts and so prove
nothing.

**Consequences.** No PHP test can check nginx headers: the proof is `nginx
-t`, `curl -I` per location and the browser console on the prod stack. Any new
third-party resource (CDN, web fonts, analytics, maps, payment widgets) is
blocked until the policy lists it, which is intended. Any new nginx location
with an `add_header` must include the snippet, or it loses every security
header again. CSP problems only show on the prod stack, never on Vite.

**Exercise 9 (Stripe) note.** Exercise 9 uses hosted Stripe Checkout. If the
API returns the Checkout URL and the browser goes there with
`window.location` (or a link), that is a *navigation*: CSP does not restrict
it, so the policy needs no change. It needs one in these cases:
- a `<form>` that posts to Stripe: `form-action 'self' https://checkout.stripe.com`;
- Stripe.js / Elements or embedded Checkout on our page: `script-src 'self'
  https://js.stripe.com`, `frame-src https://js.stripe.com https://checkout.stripe.com`
  (or `https://*.stripe.com`, following Stripe's published CSP list at that
  time), and `connect-src 'self' https://api.stripe.com`.
The webhook is server to server and needs nothing.

**Rejected.** `add_header` repeated in each location (drifts; the next
location forgets it). `add_header_inherit merge` (newer, less familiar). The
same page policy on every response (wider than JSON and images need).
`'unsafe-inline'` for styles (not needed: no inline styles in the build, and
React style props are not blocked). `data:` in `img-src` (unused). Report-Only
first and a report endpoint (see Why). A CSP on the Vite dev server.

## D23. Recurring departures: a `departures` table, moved in three migrations

**Context.** Exercise 10: a tour had exactly one date (`tours.starts_on`,
`ends_on`), one `capacity` and one `booked_spots` counter, so "the same tour
every Saturday" needed one copy of the tour per Saturday. The exercise asks
for a `departures` table that takes over booking and capacity, with the
migration of existing data planned before any code. Dev data at the time:
11 tours, 4 bookings on 3 of them, every counter equal to its bookings.

**Decision.**
- **Data model.** `departures (tour_id, starts_on, capacity, booked_spots)`.
  Price, itinerary, status and **length** stay on the tour: `duration_days`
  becomes a plain column (1..30, CHECK `tours_duration_range`), and a
  departure's end date is computed as `starts_on + duration_days − 1`. No
  status on departures.
- **Bookings keep `tour_id`** next to the new `departure_id`. A composite
  foreign key `(departure_id, tour_id) → departures (id, tour_id)` lets
  Postgres guarantee they agree.
- **Constraints**: `departures_capacity_positive`, `departures_no_overbooking`,
  `departures_booked_spots_not_negative` (new: `unsignedSmallInteger` is a
  signed `smallint` in Postgres), unique `(tour_id, starts_on)`
  (`departures_one_per_day`). `departures.tour_id` cascades on delete; the
  bookings FK restricts, so a departure with bookings can never disappear.
- **Migration plan: expand → migrate → contract**, three migrations in one
  release. (1) create the table; (2) one departure per tour by `INSERT ...
  SELECT`, `bookings.departure_id` added nullable, backfilled by `UPDATE ...
  FROM`, then `NOT NULL` + composite FK; (3) `duration_days DROP EXPRESSION`,
  drop `capacity`, `booked_spots`, `starts_on`, `ends_on`. Each `down()` puts
  the old shape back from the departures and **refuses** when a tour has
  several departures (or, for step 3, none).
- **Locking.** `BookingService` locks the tour `FOR SHARE`, then the
  departure `FOR UPDATE`, always in that order. `DepartureService` locks only
  the departure.
- **Operators manage departures** through four endpoints in the operator
  group (list, add, change, delete), ownership via `DeparturePolicy` →
  `TourPolicy::update`, checked in the Form Requests' `authorize()`. Adding
  takes an optional `weeks` (1..26): a weekly series, all or nothing. A
  departure with any booking (even cancelled) keeps its date and cannot be
  deleted; capacity cannot go below the booked spots; a started departure
  cannot change. New codes: `departure_has_bookings`, `departure_started`.
- **API contract.** Booking and quote move to `POST
  /api/departures/{departure}/bookings` and `/quote`; the old `tours/{tour}`
  URLs are gone. `TourResource` drops `capacity`, `booked_spots`,
  `available_spots`, `starts_on`, `ends_on`, `is_bookable` and gains
  `upcoming_departures`, `next_departure`, `is_sold_out`; `BookingResource`
  gains `departure`. Every consumer (our React app) changed in the same
  change.
- **Catalogue.** A tour is listed while it has an upcoming departure;
  "soonest" sorts by the next one (correlated `MIN(starts_on)` subquery on the
  unique index); upcoming departures are eager-loaded for the cards.

**Why.** One length per tour keeps the itinerary true for every date; a
departure with its own end date could last 2 days under a 3-day itinerary.
Keeping `bookings.tour_id` leaves the review rule, operator scoping
(invariant 6), exports, statistics and the `(tour_id, status)` index
untouched, and the composite key removes the usual risk of denormalising (two
columns that disagree). Before the change each tour had exactly one date, so
the data move is one to one and guesses nothing. Doing it in Postgres keeps
it atomic and fast. A `down()` that refuses is honest: the old shape cannot
hold several dates, and silently keeping one would leave counters that
disagree with the bookings. The `FOR SHARE` lock keeps what the old `FOR
UPDATE` on the tour gave (price and status stable during a booking; an
operator save waits) without making bookings of different dates queue behind
each other. Generated dates for "every Saturday" cover the exercise without
a recurrence engine. Moving or deleting a booked date is a product decision
(travelers were promised that day; refunded bookings must keep their date),
so it is refused, not handled.

**Rejected.** `starts_on` + `ends_on` per departure (length could disagree
with the itinerary). Dropping `bookings.tour_id` (every tour-level query joins
through departures, more change, no gain). Keeping the old tour columns "for
compatibility" (two sources of truth that drift; `tours.booked_spots`
stopped changing the moment bookings moved). A two-release deploy (the right
call with live traffic; here code and migrations ship together). Departures
inside the tour form as an array, replaced on every save, like the itinerary
(booked departures must never be deleted). Stored recurrence rules (RRULE):
much more to build and explain. Per-departure prices, waitlists, cancelling a
whole departure with refunds: out of scope. A nested booking URL
`tours/{tour}/departures/{departure}/bookings` (the tour adds nothing but a
pair to check).

**Consequences.**
- A tour without an upcoming departure is not in the catalogue, even when
  published. A new tour needs its dates added after it is created (the form
  goes straight to its edit page).
- Rolling back past these migrations is only possible while every tour has
  exactly one departure.
- `BookingFactory` derives `departure_id` from the tour (or `tour_id` from the
  departure), so both `->for($tour)` and `->for($departure)` work.
- True parallel bookings cannot be tested inside `RefreshDatabase`; the lock
  order is checked through the query log, and the CHECK refuses overbooking
  whatever happens.
- Moving a booked departure to another date (with traveler notification),
  cancelling a departure with refunds, per-departure prices and a date
  filter in the catalogue are follow-ups.

## D24. Fast search: trigram GIN index, city ids bound as values

**Context.** The public search (`GET /api/tours?search=`) is "the title or
the city name contains the term, ignoring case": `title ILIKE '%term%' OR
EXISTS (cities whose name matches)`. A btree index cannot answer a pattern
starting with `%`, and `tours` had no index besides its primary key (Postgres
does not index foreign keys). Exercise 11 asks to try `pg_trgm` or full-text
search and to measure on 100,000 tours.

**Decision.**
- Extension `pg_trgm` and a GIN index `tours_title_trgm ON tours USING gin
  (title gin_trgm_ops)`, plus a btree `tours_city_id_index`, in one migration
  (`2026_11_26_000400_add_search_indexes_to_tours`), inside its transaction
  (not `CONCURRENTLY`). `down()` drops both indexes and the extension, without
  `CASCADE`.
- `TourController::index()` looks up the matching city ids first (`cities`
  has ~25 rows) and searches `title ILIKE ? OR city_id IN (?, ...)`, or only
  the title when no city matches. The results are identical: every tour has
  exactly one city.
- Nothing special for terms under 3 characters: they keep working and scan.

**Why.** Measured on 100,000 generated tours, 250,000 departures
(`backend/database/benchmarks/`, median of 5 warm runs):

| Term | Tours found | COUNT before → after | Page before → after | Plan on `tours` after |
|---|---|---|---|---|
| hike (5% of titles) | 4,500 | 485 → 59 ms | 431 → 83 ms | BitmapOr (trgm + city_id) |
| zaatar (10 titles) | 10 | 386 → 3.9 ms | 453 → 1.3 ms | Bitmap (trgm) |
| byb (a city) | 4,167 | 531 → 27 ms | 511 → 38 ms | BitmapOr |
| by (2 letters) | 4,167 | 478 → 109 ms | 508 → 100 ms | Seq Scan (no trigram) |
| no match | 0 | 234 → 0.5 ms | 194 → 0.5 ms | Bitmap (trgm) |

Before, every query read all 100,000 tours. The index alone changed nothing:
with `OR EXISTS (...)` (which Postgres turns into a hashed subplan) one side of
the `OR` has no index, so a `BitmapOr` is impossible and the planner keeps the
sequential scan, as `test_the_planner_can_use_the_trigram_index_for_the_public_search`
proved (red with the index in place). Rewriting the city side as
`city_id = ANY (ARRAY(subquery))` made the index usable but left the planner
guessing: it estimated 34,662 matching tours for a city side that matched none,
and picked a full scan of `departures`. Bound ids give it real numbers, so for
few matches it checks departures through `departures_one_per_day` per tour.
That is also why "by" got faster without using the trigram index. The `::text`
cast Laravel adds (`"title"::text ilike ?`) does not block the index.

`pg_trgm` keeps the exact `ILIKE` semantics (the trigram match is re-checked),
so substring search ("byb", "dish" in "Qadisha") and escaped wildcards
("100%") behave as before. It ships with Postgres and is a *trusted*
extension (PG 13+): the database owner can create it without superuser
rights. GIN reads faster than GiST and writes slower; tours are read far more
often than saved. `CONCURRENTLY` cannot run in a transaction; the lock on a
table of this size lasts milliseconds, and an all-or-nothing migration is
worth more here.

**Rejected.** Full-text search (`tsvector`, `simple` or `english`): matches
words or prefixes, not substrings; "byb" would stop finding Byblos (a product
change, and `test_search_also_matches_the_city_name` would fail). Both
mechanisms: two things to maintain for no requirement. GiST: slower reads.
A trigram index on `cities.name`: 25 rows are faster to scan. `ARRAY(subquery)`
in one query: wrong estimates (above). A minimum search length of 3: would
change what users can search for. `CREATE INDEX CONCURRENTLY`: see above.

**Consequences.**
- A search runs one more tiny query (the city lookup, ~0.1 ms).
- Every tour insert or title change also updates the GIN index (slightly
  slower writes).
- Terms under 3 characters still scan `tours` (about 100 ms at 100,000 tours).
- Follow-ups, not done: the admin searches (tours by title, users by name and
  e-mail, bookings by reference and traveler) still use unindexed `ILIKE`;
  `tours.operator_id` and `tours.category_id` have no index; the "Hike" page
  query still sorts every match by its next departure.

## D25. Audit log: explicit events in the services, append-only table

**Context.** Exercise 12 asks to record who changed what in the admin area
(approvals, suspensions, wallet credits, tour status) in an `audit_events`
table, and to show it on an admin page. Most of those actions were a plain
`save()` in the controller, with no transaction. Wallet credits already
leave a ledger row with `created_by_id`; tour moderation already ran in
`TourService::moderate()` under a row lock (D19).

**Decision.**
- **Scope: 7 actions.** The four the exercise lists, their reverses, and
  creating an admin: `admin.created`, `operator.approved`,
  `operator.suspended`, `tour.status_changed`, `user.suspended`,
  `user.unsuspended`, `wallet.credited`. PHP enum `AuditAction` plus
  CHECK `audit_events_action_valid`.
- **Written explicitly by the service that makes the change, in the same
  transaction**, through `AuditLog::record()`. The account actions moved
  from the controllers into a new `AdminUserService`; `TourService::moderate()`
  takes the acting admin. Each action locks the row it changes, reads the
  "before" value under the lock, and records an event **only if something
  changed**. E-mails (operator approval, admin invitation) go out after commit.
- **Schema.** `actor_id` (FK `RESTRICT`, users are never deleted),
  `action`, a polymorphic subject (`subject_type` in `('user', 'tour')`,
  CHECK `audit_events_subject_type_valid`, morph map entry `tour`, **no FK**),
  `changes jsonb` with only what changed (`{"status": {"from", "to"}}`,
  `{"locked": ...}`, or `{"amount_cents", "wallet_transaction_id"}`),
  `created_at` only. Indexes `(actor_id, id)`, `(action, id)`,
  `(subject_type, subject_id, id)` for the page's filters, sorted by `id`.
- **Append-only in the database too.** Triggers refuse `UPDATE`, `DELETE`
  (row level) and `TRUNCATE` (statement level).
- **No copied personal data.** The event stores ids, statuses and amounts.
  Names, e-mails and tour titles are joined from the current rows by
  `AuditEventResource`; a deleted tour shows `label: null`.
- **Read-only API:** `GET /api/admin/audit-events` in the admin group,
  filters `action`, `actor_id`, `subject_type` + `subject_id`, 25 per page,
  newest first. Admin page `/admin/audit`.

**Why.** Explicit calls keep the rule visible where the action happens
(invariants 4–5 style): a refused action (`cannot_suspend_self`, 404, 422)
never reaches `record()`, a crash rolls back the change and its event
together, and every case is a plain feature test. Recording only real
changes under the lock means two admins clicking at once leave one event,
and a "from" value is always one that was really there. Pointing at the
ledger row instead of copying it keeps the ledger the single source of truth
for money. Without a subject FK, an operator can still delete a booking-free
tour (as today) and the event keeps the id; a FK would either block that
(`RESTRICT`) or lose which tour it was (`SET NULL`). Not copying names means
personal data lives in one place: correcting or anonymising a user also
corrects the log.

**Consequences.** The triggers stop bugs and careless sessions, **not** the
database owner: the app connects as the owner (a superuser in dev), which
can drop a trigger. Real tamper resistance needs a separate, less
privileged role for the app, or shipping events off the server. A repeated
suspend now keeps the original `suspended_at` instead of overwriting it.
`moderate()` now syncs the route-bound tour with the row it locked, so a
stale model cannot skip the write. The admin page shows *current* names, so
it cannot answer "what was this user called when it happened".

**Rejected.**
- *Eloquent observers:* they would have to guess the actor from `auth()`,
  fire for seeders, tests and operator edits too, and cannot see work that is
  not one model save (sessions deleted on suspend, the ledger row).
- *Database triggers that write the events:* the database does not know
  which admin acted unless every request runs `SET LOCAL app.user_id`; they
  would log operator edits too and hide the rule from readers of the PHP.
- *`REVOKE UPDATE, DELETE`:* useless while the app is the table owner.
- *Typed nullable FKs per subject* (`subject_user_id`, `subject_tour_id`):
  see the FK trade-off above; also one column per future subject type.
- *Before/after snapshots of whole rows:* would copy personal data (and,
  for users, the password hash) into a table that is never cleaned.
- *A `reason` column:* needs a reason input on every admin action; a
  possible follow-up.
- *Also logging discounts, catalogue CRUD and the bookings CSV export:*
  left as follow-ups (the export, a read of every traveler's data, is the
  strongest candidate).

## D26. Stripe Checkout, confirmed only by the signed webhook

**Context.** Exercise 9 asks for a `StripePaymentGateway` against Stripe's
test mode, with Stripe Checkout (Stripe hosts the card form), bookings
confirmed by Stripe's webhook rather than the browser redirect, a verified
webhook signature, and a binding for `PAYMENT_GATEWAY=stripe`. The existing
`PaymentGateway::charge()` was synchronous (approved/declined at once);
`markPaid()` treated "booking no longer pending" as "late charge, credit the
wallet" (D18); the pending timeout was 15 minutes; the confirmation e-mail
was sent by the booking controller.

**Decision.**
- **Interface:** `startPayment(Booking): PaymentStart` replaces `charge()`.
  The answer is *paid* or *declined* (fake gateway), *redirect* with a
  session id and URL (Stripe), or *unavailable* (Stripe unreachable or
  refusing: spots released, new code `payment_unavailable`).
- **No SDK.** `StripePaymentGateway` makes one form-encoded call with
  Laravel's `Http` client (10 s timeout, `Idempotency-Key` = booking
  reference). One line item with the server's `total_cents`;
  `allowed_payment_method_types=[card]` (current API versions refuse the
  older `payment_method_types`); no traveler e-mail or name sent. `StripeWebhookSignature` checks the signature by
  hand: HMAC-SHA256 over `"<t>.<raw body>"`, `hash_equals`, 5-minute
  tolerance, any of several `v1`, empty secret refuses all.
- **Webhook route** `POST /api/webhooks/stripe` in its own block of
  `routes/api.php`, outside the auth groups (Stripe has no session), with a
  `webhooks` rate limit (120/min per IP). The signature is checked before
  the body is decoded; bad signature 400, everything accepted 200.
  Four events are used: `checkout.session.completed` and
  `async_payment_succeeded` confirm (only with `payment_status=paid`),
  `checkout.session.expired` and `async_payment_failed` release. The async
  pair exists because Stripe's Link wallet still offered a bank debit on a
  card-only session in the manual check; without it, such a payment would
  complete `unpaid`, the booking would expire, and the later success would
  never reach us.
- **Service:** `BookingService::confirmCheckout()` and `expireCheckout()` are
  public for the webhook; both look the booking up by its unique
  `payment_session_id` and lock it. Confirmation goes through one private
  `settlePayment()` shared with the fake path: a booking whose
  `payment_reference` is already set is left alone (repeat event); a
  booking no longer pending is refunded to the wallet once and gets the
  reference; otherwise it is confirmed. An amount or currency that differs
  from the booking never confirms it. The e-mail is sent by the webhook
  controller only when this event confirmed the booking.
- **Schema** (`2026_11_27_000100`): `payment_session_id` (unique) and
  `checkout_url` on bookings, not fillable; `payment_reference` becomes
  unique; CHECK `bookings_checkout_only_for_cards`.
- **Timeouts:** Checkout Sessions expire after 31 minutes (Stripe's minimum
  is 30, plus a margin for clock skew); `pending_timeout_minutes` is 35 with
  Stripe and stays 15 with the fake gateway. Stripe's
  `checkout.session.expired` releases the spots first; the command remains
  the safety net.
- **Abandoned payments** wait for that expiry. *My bookings* shows a
  "Continue to payment" link (the stored URL, only to the booking's owner,
  only while pending) and refetches every 3 s while a booking is pending.
- **Local development:** a `stripe` compose service (official Stripe CLI,
  profile `stripe`, not started by default) runs `stripe listen` and
  forwards those four event types to nginx. `DemoSeeder` always books with the
  fake gateway.

**Why.** Two API calls and a 20-line signature check do not justify a
dependency, and `Http::fake()` makes every Stripe answer (success, outage)
a plain feature test; the signature code is small enough to read and is
unit-tested with the attacks (tampered body, wrong secret, replay, empty
secret). The webhook is the only thing that cannot be forged, which is why
the success URL confirms nothing. Making repeats harmless was required, not
optional: the old `markPaid()` rule would have refunded a confirmed booking
when Stripe delivered `completed` twice (the repeat test failed with
`18000 is identical to 0` with the check removed). State on the booking
row, under its lock, plus a unique index, is enough; no extra table.
Keeping 15 minutes for the fake gateway kept every existing test's meaning.

**Consequences.** A Stripe-paid booking is `pending` for a few seconds after
payment; the frontend polls. If the webhook is down for longer than 35
minutes, the booking expires and the later webhook credits the wallet
instead of confirming. Spots of an abandoned checkout are held up to 31
minutes. The webhook trusts the configured secret: rotating it means
updating `STRIPE_WEBHOOK_SECRET`. Refunds still go to the wallet (product
decision, chapter 05); a card refund through Stripe's API is not built.
`stripe listen` is for development; production registers the endpoint in
the Stripe dashboard (chapter 09). The CSP needs no change: Checkout is a
top-level navigation (D22).

**Rejected.**
- *The `stripe/stripe-php` SDK:* less code to own, but a dependency for two
  calls, and its static client is clumsier to fake in tests.
- *Confirming on the success redirect:* anyone can open that URL.
- *Stripe Elements / embedded Checkout:* scripts and frames from Stripe on
  our page (CSP changes, D22) for no gain in an exercise.
- *A `processed_webhook_events` table:* a second place that says "done";
  the booking's own state is checked under its lock anyway.
- *Keeping 15 minutes and expiring the session through Stripe's API from
  the command:* an external call per expiry and a new failure mode.
- *A "cancel payment" button:* a new endpoint that must expire the session
  before releasing spots; left as a follow-up.

---

## D27. README screenshots: generated from a showcase database

**Context.** The README should show every feature with real screenshots.
The demo data (DemoSeeder) is made for development and tests: no tour
photos, one-line descriptions, four bookings all dated today (so every
chart has one bar), a draft titled "(draft)". Screenshots taken by hand go
stale after the first UI change and cannot be checked by anyone else. The
app's font is `system-ui`; the frontend must not gain dependencies.

**Decision.**
- **A separate `ShowcaseSeeder`**, never called by `DatabaseSeeder`, so
  `make fresh`, the tests and the demo accounts are unchanged. It builds on
  Catalog + Demo data: it rewrites the ten demo tours through
  `TourService::update()` (photo, text) instead of adding duplicates, and
  adds 13 tours, 4 operators, 30 travelers and a year of history.
- **Only through the services**, like DemoSeeder: tours, departures,
  bookings, cancellations, reviews, wallet credits, approvals, suspensions
  and moderation run through `TourService`, `DepartureService`,
  `BookingService` (fake gateway), `ReviewService` and `AdminUserService`.
  Tour and review data pass the same Form Request rules as the forms.
- **History with a moved clock:** each event runs under
  `Carbon::setTestNow()` at the moment it "happened". All events are planned
  first, then run in time order from a priority queue, so ids and
  timestamps agree (every list in the app is ordered by id). One fixed
  random seed makes the result repeatable.
- **A throwaway database** `lebanon_tourism_showcase`, selected by a compose
  override (`tools/readme-shots/compose.showcase.yaml`: `DB_DATABASE`,
  `PAYMENT_GATEWAY=fake` as environment variables, which win over
  `backend/.env`). The seeder refuses any other database.
- **Capture and compose with Playwright** in its own Docker image
  (`tools/readme-shots/`), outside `frontend/`. It joins the `frontend`
  container's network namespace, so the browser opens
  `http://localhost:5173`, the origin Sanctum treats as stateful, and logs
  in through the real form. Final images are rendered from one HTML/CSS
  template in the brand colours and encoded as WebP by Chromium itself.
- **Inter instead of the system font** in the capture image (fontconfig
  maps `system-ui` to it): the Linux fallback has no medium weight, and the
  macOS and Windows fonts may not be redistributed.
- **Screen recordings as storyboards:** four short flows (`record.mjs`) are
  driven step by step; each frame is a real screenshot (pointer moving,
  typing, page loaded) with its own duration, joined by ffmpeg (installed
  in the capture image) into looping **animated WebP**. Only the waiting
  is cut. They run after the screenshots, because their flows change data.
- **Photos from Wikimedia Commons** (CC BY / CC BY-SA / public domain),
  committed at 1600 px, credited in
  `backend/database/seeders/showcase/images/CREDITS.md`.

**Why.** Generated screenshots can be rebuilt with one command (`make
screenshots`) after any UI change, and they show what the code really
produces: the counters, ledgers and audit events are the services' own
work. A separate database means wiping and reseeding needs nobody's
permission and never risks development data.

**Consequences.** The repository carries about 8 MB of source photos and
the WebP screenshots. A full run takes 20 to 40 minutes on a OneDrive
checkout. The showcase traveler is not a demo account (the demo
travelers' credit is dated today, which would make a year of earlier
bookings read backwards in their ledgers). Pending card bookings are not
shown: the fake gateway approves at once, and inventing a Stripe redirect
would be fake data. Images under CC BY-SA keep that licence in the
screenshots that show them. While the showcase is on, the app on
:5173 shows showcase data until `make showcase-off`.

**Rejected.**
- *Extending DemoSeeder behind a flag:* changes the data tests and
  `make fresh` rely on.
- *Inserting rows directly (or with factories) for speed:* counters, ledger
  and audit log could disagree with what the app would do.
- *Playwright inside `frontend/`:* a dev dependency of the app for a docs
  task.
- *Capturing from the Windows host's Chrome:* real Segoe UI, but nobody on
  macOS or Linux could reproduce the images.
- *Hand-edited screenshots:* not reproducible, not reviewable.
- *Downloading the photos at seed time:* breaks when a file moves upstream
  or offline.
- *Real-time video (Playwright's WebM recording) for the flows:* minutes of
  spinners on a slow machine, different on every run, and trimming it
  automatically is guesswork.
- *MP4 in the repository:* GitHub shows a committed video file only as a
  link; only animated images play inline. *GIF:* plays everywhere but is
  several times larger than animated WebP.
- *Voice-over:* a README cannot play audio.

## D28. Load test: k6 in Docker, on a throwaway database

**Context.** The feature tests prove each rule for one request at a time,
and `BookingTest` proves the locking logic, but nothing showed how the API
behaves with many visitors, or that the row locks (docs/04 "Locking")
still prevent overbooking when requests really arrive together
from many sessions.

**Decision.** `make loadtest` runs `tools/loadtest/load.js` in the official
`grafana/k6` image (pinned) on the stack's Docker network, against nginx.
Like the showcase (D27), it uses its own database, `lebanon_tourism_load`,
seeded with the demo data plus `LoadTestSeeder`, and switches `php` and
`queue` back afterwards (also on failure). Two scenarios run together: a
`browse` ramp with a latency threshold, and a `race` where 10 travelers send
30 one-spot bookings at once for a departure of 15. k6 checks the answers;
the script then checks the database (counter, bookings, every wallet against
its ledger), because only the database shows what was really written.
The run stays inside the rate limits: 10 logins, 3 bookings per traveler.

**Consequences.** No dependency in the app: k6 is a Docker image and a
script. On the OneDrive development checkout the race passes but the
latency target (p95 < 1500 ms) does not; the numbers measure the bind
mount, so the target is meant for the production image (follow-up). The
load test needs the dev stack up and takes about three minutes.

**Rejected.**
- *Loosening the rate limiters for the test (an env flag):* AGENTS.md §9;
  and a flag that disables limits is one wrong `.env` away from production.
- *Pre-creating sessions in the database to skip logins:* tests something
  other than what a user does.
- *Running against the dev database:* the race books spots and debits
  wallets.
- *JMeter / Locust / Artillery:* heavier (Java, Python, Node packages); k6
  scripts are plain JavaScript like the frontend.
- *A PHPUnit "concurrency" test:* PHPUnit runs requests one after another in
  one process; it cannot produce real simultaneous requests.

## D29. Backups: a pg_dump sidecar with a restore check

**Context.** docs/09 told the reader to back up the database, the uploads
and `APP_KEY`, and to test a restore, but nothing in the repository did it.
A backup nobody restores is a hope, not a backup.

**Decision.** A `backup` service in `compose.prod.yaml`, built on
`postgres:18` (the database's major version, so the dump format always
matches), runs `docker/backup/backup.sh`: once a day at `BACKUP_TIME` it
writes a `pg_dump -Fc` and a `.tar.gz` of the uploads volume (read-only
mount), under temporary names renamed when complete, then `LAST_SUCCESS`,
then deletes backups older than `BACKUP_KEEP_DAYS`, only after a success.
`restore-check.sh` restores the newest dump into a scratch database and
checks it against the app's own rules (wallets against ledgers, departure
counters against bookings), plus the uploads archive and row counts.

**Consequences.** No dependency in the app, two short shell scripts. The
backups sit on the same server until the operator copies the `backups`
volume elsewhere (documented, not automated: it depends on the host).
`APP_KEY` stays in the secret store, never in a backup next to the data it
protects. The full restore procedure is documented but not yet rehearsed
on a production stack.

**Rejected.**
- *`spatie/laravel-backup`:* a dependency, and the PHP image would need the
  Postgres client tools.
- *A Laravel scheduled command calling `pg_dump`:* same client-tools
  problem, and a backup job inside the app dies with the app.
- *Volume snapshots of `pgdata` while Postgres runs:* not consistent
  without stopping the database.
- *Continuous archiving (WAL, point-in-time recovery):* the right answer
  for a busy production database (or a managed Postgres), more than a
  single-server teaching setup needs today. Noted as the next step.

## D30. Monitoring: a scheduled self-check plus /up for an outside monitor

**Context.** Production had `GET /up` (always 200 while PHP answered) and
logs on stderr that nobody reads. A dead queue worker (no e-mails), failing
jobs, a stream of 500s or a backup that stopped (D29) would go unnoticed
until a user complained.

**Decision.** `monitor:check`, scheduled every 5 minutes, collects problems
in `HealthMonitor` (database, jobs waiting over 10 minutes, failed jobs in
24 h, reported exceptions since the last check, age of the backup's
`LAST_SUCCESS`) and e-mails `MONITOR_ALERT_EMAIL`: at once when the set of
problem kinds changes, a reminder every 6 hours, an "all clear" at the end.
Alerts use `notifyNow()`, never the queue. It leaves a heartbeat in the
cache, and a `DiagnosingHealth` listener makes `/up` answer 500 when the
database is down or (with `MONITOR_REQUIRE_HEARTBEAT`) the heartbeat is
over 15 minutes old, so an outside uptime monitor catches what the
scheduler cannot report about itself. Server errors are counted from the
exception handler's `report` callback, so only unexpected exceptions count.

**Consequences.** No dependency and no outside service in the app. Shared
data (heartbeat, error count) is in the database cache because the web and
scheduler containers share no files; the command's own "last alert" state
is in its container's file cache, so it still knows what it sent while the
database is down. No metrics (latency, CPU, disk) yet. `/up` fails for the
first 5 minutes after a fresh deploy (no heartbeat yet).

**Rejected.**
- *Sentry (or another error tracker):* a dependency, an account, personal
  data leaving the server, and a CSP change for the browser SDK.
- *Laravel Pulse:* a dashboard nobody watches is not an alert, and its
  Livewire scripts need `unsafe-*` in the CSP (D22).
- *Alerting on every error immediately:* one bad deploy would send
  hundreds of e-mails; people learn to ignore that inbox.
- *A queued alert notification:* would never leave when the queue is the
  problem.

## D31. Scaling: several PHP replicas behind nginx, migrations as a one-off step

**Context.** The app was built stateless (sessions, cache, rate limits and
the queue in Postgres, uploads on a shared volume), but it had only ever
run as one `php` container. Two things stood in the way of more: every
`php` container migrated on start (`RUN_MIGRATIONS=true`), so replicas
starting together would race; and nginx resolved `php:9000` once at start,
so it never saw a replica added later and kept a dead container's address
after a restart (the "restart nginx or 502" note in AGENTS.md §14).

**Decision.** In `compose.prod.yaml`, a one-off `migrate` service runs the
migrations and exits; `php`, `queue` and `scheduler` start only after it
succeeded. `php` runs `PHP_REPLICAS` copies (default 2). Both nginx configs
pass requests to a variable (`set $php_fpm php:9000`) with
`resolver 127.0.0.11 valid=10s`, so nginx asks Docker's DNS at request time
and spreads requests round-robin over every replica. `make loadtest` now
runs the race on 3 replicas (`PHP_REPLICAS`), started *after* nginx, and
fails unless every replica served requests.

**Result (dev stack, 2026-12-03).** 96 requests split 31 / 30 / 35 over the
three replicas; the race still ended 15 confirmed, 15 refused, 0
unexpected, and the database checks agreed. Each traveler logged in on one
replica and booked through the others, which only works because no state
lives in a container. The browse p95 fell from 36 s to 25 s, still bound
by the OneDrive bind mount (D28), so it says nothing about production speed.

**Consequences.** Scaling the web tier is one number. A failed migration
stops a deploy before new code meets an old schema. Still on one server:
the uploads volume, `queue` and `scheduler` are single. More servers need
uploads in an S3-compatible bucket and an orchestrator; Postgres
connections (replicas × 5 FPM workers) and Postgres itself become the next
limits (docs/09 "Scaling").

**Rejected.**
- *An nginx `upstream` block listing php-1, php-2, ...:* must be edited for
  every change in the replica count.
- *Restarting nginx after every scale:* the step people forget, and the
  cause of the old 502s.
- *A separate load balancer (Traefik, HAProxy):* another service for what
  nginx, already in front, does with two lines.
- *Keeping `RUN_MIGRATIONS` on one of the replicas:* the others would start
  against an old schema, and a failed migration would not stop them.
- *Redis for sessions and cache now:* nothing measured shows Postgres is
  the bottleneck yet (D28); a dependency added on a guess.

## D32. Mobile app login: expiring Sanctum tokens, on separate endpoints

**Context.** A mobile app for travelers will use this API. D4 chose session
cookies because a token in `localStorage` can be read by any script on the
page. An app has no such page, and has secure storage for a token; cookies
and CSRF tokens would only be browser machinery to imitate. Sanctum, already
installed, supports both, so no dependency is needed.

**Decision.**
- `POST /api/mobile/login`, `/register` and `/logout` issue and delete
  Sanctum bearer tokens. The web endpoints are unchanged and never return a
  token.
- A token lives 30 days from login and use does not extend it.
- Travelers only: operators and admins get 422 `mobile_travelers_only`, after
  the password check, so the answer reveals no roles to strangers.
- Both logins share the lockout counter and the error message.
- `LoginRevoker` ends sessions and tokens together. Password change keeps
  only the login that made it; password reset and suspension end them all.

**Consequences.**
- Mobile requests have no session. Code shared by both clients checks
  `$request->hasSession()` before using it; without that check a suspended
  app user and a password change in the app got a 500.
- Travelers log in again on the phone once a month. For the app, 401 always
  means "show the login screen".
- A suspended app user normally sees 401 (the token is gone), not the 403 of
  the `active` middleware, and must log in again after an unsuspend.
- Sanctum updates `last_used_at` on token requests: a small extra write.
- A new feature that ends logins must go through `LoginRevoker`.

**Rejected.**
- *Returning a token from `/api/login`:* JavaScript in the web page could
  then read it, which is what D4 prevents.
- *Session cookies in the app:* the app would have to fake an `Origin`, store
  cookies and fetch CSRF tokens, for no gain in safety.
- *JWT:* a new dependency, and a JWT cannot be revoked without a server-side
  list, which is what the tokens table already is.
- *Extending the lifetime on every use:* a stolen token would live as long as
  the thief keeps using it.
- *7 days:* safer, but a weekly login is a lot for an app opened now and then;
  password change and reset already end a stolen login at once.
- *Keeping tokens on suspension* and relying on the 403: the old tokens would
  work again after an unsuspend.
