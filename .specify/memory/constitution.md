# OpenKab Constitution

## Core Principles

### I. Database Safety (NON-NEGOTIABLE)
`migrate:fresh`, `migrate:refresh`, `db:wipe`, `migrate:fresh --seed`, and any other artisan
invocation that implicitly carries the same effect MUST NOT be run against a database that
already holds existing data. Migrations MUST be additive-only — use plain `php artisan migrate`,
and preview with `--pretend` before applying to a database with existing data.
Rationale: the production/existing database holds real data that must never be destroyed by a
tooling shortcut.

### II. Test Isolation (NON-NEGOTIABLE)
Every test case that writes to the database MUST use the `DatabaseTransactions` trait (never
`RefreshDatabase` or `DatabaseMigrations`). Witness data MUST be created via factories. External
systems (API Satu Data, OpenSID) MUST be mocked via `Http::fake()` / `Cache::put()` — tests MUST
NOT call real external systems. Tests MUST NOT hard-code IDs or emails that could collide with
existing data. Only the relevant test path MUST be run (`--filter` or a specific path); the full
suite MUST NOT be run as a matter of routine.
Rationale: prevents tests from mutating or deleting existing data and keeps test runs from
imposing unpredictable load or side effects on shared infrastructure.

### III. External Data Stays External (NON-NEGOTIABLE)
Domain data whose source of truth lives in an external system — API Satu Data for `ds_*`/spatial
data, or the OpenSID consolidated database ("database gabungan") for village/disaster-report
data — MUST NOT be duplicated into new OpenKab tables. It MUST always be read live through an API
service (the `DataSpasialApiService` / `LaporanBencanaApiService` pattern). New local tables in
OpenKab are permitted ONLY for OpenKab's own housekeeping/operational concerns (e.g., sync/cursor
state, sessions, roles & permissions) — NEVER to hold a copy of the domain data itself.
Rationale: preserves a single source of truth and prevents stale or inconsistent data between
OpenKab and the system it reads from; this is the exact distinction the 2508 spec's clarification
round (FR-001/FR-005) had to resolve explicitly, and it should not need re-deriving per feature.

### IV. Spec-Driven Change
Non-trivial features MUST go through the Speckit flow — `/speckit-specify` →
`/speckit-clarify` → `/speckit-plan` → `/speckit-tasks` → `/speckit-implement` — before code is
written. Ambiguity MUST be resolved in `spec.md` via clarification, not discovered mid-implementation.
Rationale: reduces rework and ensures decisions are documented and reviewable before implementation
effort is spent.

### V. Destructive Ops Need Confirmation
Operations that are destructive or hard to reverse (force-push, `reset --hard`,
`checkout`/`restore`/`clean` that discards uncommitted changes, dropping a table, amending a commit
already pushed) MUST NOT be run without first inspecting state (`git status`/`git show`) and without
explicit confirmation. Divergent remote history MUST be merged, never force-pushed over.
Rationale: prevents accidental loss of a collaborator's work.

### VI. Observability Baseline
By default, failures (a failed job, an external API timing out or unavailable, etc.) MUST be
logged through Laravel's standard logging (`Log::...`). New active alerting infrastructure
(email/Slack/etc. to admins) is NOT the default — it is an explicit, per-feature decision that
MUST be stated in that feature's own spec, never assumed.
Rationale: avoids over-engineering observability ahead of a stated, real need; consistent with the
FR-014 decision made in the 2508 spec.

### VII. Test-First (TDD)
Tests MUST be written before the implementation code they verify, following red-green-refactor:
a test MUST fail first (red) before any code is written to make it pass (green), and only then
may the code be refactored. This is distinct from, and complements, Principle II (Test Isolation)
— Principle II governs how a test is written (isolation/safety: `DatabaseTransactions`, mocking
external systems, never running the whole suite); this principle governs the order code and tests
are written in.
Rationale: adopted after team discussion — plan 2507 (`peta-gabungan-dashboard`) already used a
"Test-First" principle informally before this constitution was ever ratified; adopting it formally
sets the same expectation for every feature going forward instead of leaving it ad hoc per plan.

### VIII. Secure-by-Default (NON-NEGOTIABLE)
Every new route/controller action MUST sit behind an explicit `spatie/laravel-permission` check
(`permission:*-read`/`-write` or equivalent) — no route ships reachable without one unless
explicitly justified in that feature's `plan.md`. API tokens, credentials, and signing keys
(Setting values, JWT keys, etc.) MUST NOT be logged, exposed in error messages, or rendered to a
view — technical detail stays in backend logs only. Personal data (victim identities,
demographics, contact details) MUST be exposed as aggregate/summarized data wherever a feature's
purpose is satisfied by that, not as individual-level detail beyond what's actually needed. New
routes that accept user input or call an external API MUST have throttle/rate-limit middleware by
default unless explicitly justified otherwise in that feature's plan.
Rationale: codifies four security defaults already practiced ad hoc across existing features
(permission gates everywhere, `DataSpasialResult`'s never-leak-technical-detail pattern, 2508's
`ringkasan_korban` aggregation, password-reset's `throttle:10,1`) into one checkable,
non-negotiable rule instead of leaving each future feature to rediscover them independently.

### IX. Contract-First (for external-API integrations)
For any feature that integrates with an external API/system (not a purely internal CRUD/UI
feature), the request/response contract MUST be written down (`contracts/*.md`) and shared with
that external system's maintainers — e.g. a tracked issue on their repo — before implementation
begins. Implementation MUST NOT be blocked waiting for their confirmation: build and test against
`Http::fake()` per Principle II in the meantime. If the real contract differs once confirmed, only
the integration's parsing layer should need to change.
Rationale: matches exactly what 2508 already did (`contracts/laporan-bencana-api.md` + the issue
filed against `API-Database-Gabungan`) — formalizes it so the next external-API feature does the
same instead of skipping the coordination step or, conversely, blocking on it.

## Technology Stack

Core stack: PHP 8.4 + Laravel 13 (monolith). Frontend: Bootstrap 4.6 + jQuery 3.6 + AdminLTE 4
via Vite 8. Authorization: `spatie/laravel-permission`. Audit logging where needed:
`spatie/laravel-activitylog`. Data tables: `yajra/laravel-datatables`. External HTTP calls: Guzzle
via the Laravel HTTP client. CSP: `spatie/csp`. Maps: Leaflet 1.9.4 + Leaflet.markercluster (CDN)
for map features.

New features MUST use this stack rather than introducing a competing library or tool without
explicit justification in that feature's `plan.md`. The live, versioned detail of this stack is
maintained in `AGENTS.md` under "Active Technologies" — this section points there rather than
duplicating the full list.

## Development Workflow

Linting MUST be run via `vendor/bin/pint` (or `composer lint`) before a commit. New migrations
MUST be previewed with `--pretend` before being run against a database holding existing data.
Non-trivial changes MUST go through code review (`/code-review`) before merge. Git safety
protocol: hooks MUST NOT be skipped (`--no-verify`) and signing MUST NOT be bypassed without the
user's explicit request; a commit already pushed MUST NOT be amended — create a new commit instead
unless the user explicitly asks for an amend.

## Governance

This constitution supersedes any conflicting practice. Amendments happen ONLY through
`/speckit-constitution` — never by editing this file directly outside that flow — and follow
semantic versioning: MAJOR for a backward-incompatible removal or redefinition of a principle,
MINOR for a new principle/section or a material expansion, PATCH for wording/clarification only.

Every amendment MUST go through a pull request — a constitution change MUST NEVER be committed
directly to the main development branch. Every constitution-amendment PR MUST be reviewed and
approved by **vickyrolanda**, as the coordinator for the team responsible for OpenKab, before it
is merged; no such PR may be merged without that approval. A different required reviewer may only
replace this one through a future constitution amendment that says so explicitly — never silently.

Compliance is checked automatically via the Constitution Check in `/speckit-plan` (before and
after design) and is treated as non-negotiable by `/speckit-analyze` — any conflict is
automatically CRITICAL and MUST be resolved by adjusting the spec, plan, or tasks, never by
diluting or reinterpreting the principle. Use `AGENTS.md` for day-to-day, more operational
development guidance that sits below this constitution.

**Version**: 1.1.0 | **Ratified**: 2026-12-31 | **Last Amended**: 2026-12-31
