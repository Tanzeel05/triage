# Triage

**A support helpdesk / ticketing system built on the TALL stack (Laravel + Livewire + Alpine + Tailwind), with a real SLA engine and an enforced ticket lifecycle.**

Triage is the kind of internal tool every company runs on (Zendesk, Freshdesk, Jira Service Management): customers open tickets, agents triage them, and service-level targets keep everyone honest. It's deliberately more than CRUD — the two things that make it interesting are the parts most tutorials skip:

- **An SLA engine.** First-response and resolution deadlines are derived from each ticket's priority (Urgent → 30 min / 4 h, down to Low → 24 h / 7 d). Breaches are **computed on demand** from `created_at`, the priority, and the response/resolve timestamps — never stored — so they can't go stale. The logic is a pure class, exhaustively unit-tested against fixed clocks.
- **An enforced state machine.** A ticket's status only ever changes through `TicketStateMachine`, which rejects illegal moves (you can't jump `Closed → Pending`). Invalid transitions throw, so the status history is always coherent — surfaced in the UI as *only the valid next states are offered*.

Add real role-based authorization (agents vs. customers, enforced by policies at the data layer), internal notes, assignment, and a live-filtered queue, and it reads like production software.

## Why this project exists

A portfolio needs range. This one is **PHP / Laravel 12 on the TALL stack** — server-rendered, reactive-without-a-SPA via **Livewire 3** — a completely different paradigm from a REST-API-plus-JS-SPA. The rigor lives where it matters: a small, pure, tested core (`app/Support`) for the SLA and lifecycle rules, wrapped in a conventional, well-authorized Laravel app.

## Tech stack

| | |
|---|---|
| **Framework** | Laravel 12 (PHP 8.2) |
| **UI** | Livewire 3 + Blade + Tailwind CSS + Alpine (TALL stack), Breeze auth scaffolding |
| **Database** | SQLite (zero-config; swap the `DB_*` env for MySQL/Postgres) via Eloquent |
| **Auth** | Laravel Breeze (session auth), role column (agent / customer) |
| **Domain core** | Pure PHP: `TicketStatus`/`TicketPriority` enums, `TicketStateMachine`, `Sla` |
| **Authorization** | `TicketPolicy` — every ticket scoped to its owner; agent-only actions gated |
| **Testing** | PHPUnit — unit tests for the SLA engine + state machine, Livewire feature tests for the flows & policies |

## Features

- **Dashboard** — open/pending/unassigned counts and a live **SLA-breach** panel.
- **Ticket queue** — Livewire-powered live filtering by status, priority, search, and "assigned to me", with pagination and shareable URL state.
- **Ticket detail** — full conversation thread, public replies and agent-only **internal notes**, with the SLA clock in the sidebar.
- **Agent actions** — status transitions (only legal ones shown), priority changes, and self-assignment.
- **Roles & isolation** — customers only ever see and reply to their own tickets; agent actions return `403` for customers.
- **Seeded demo** — an agent, two customers, categories, and a spread of tickets (including an urgent one that has already breached its SLA).

## Getting started

Requires **PHP 8.2+**, **Composer**, and **Node**.

```bash
composer install
npm install && npm run build      # or: npm run dev  (for hot reload)
cp .env.example .env               # if not already present
php artisan key:generate
php artisan migrate --seed
php artisan serve                  # http://127.0.0.1:8000
```

**Demo logins** (password `password`):

| Role | Email |
|---|---|
| Agent | `agent@triage.test` |
| Customer | `customer@triage.test` |

## Testing

```bash
php artisan test
```

- **Unit** (`tests/Unit`): the `Sla` engine (deadlines + breach logic against fixed clocks) and `TicketStateMachine` (legal/illegal transitions).
- **Feature** (`tests/Feature`): a customer can open a ticket; a customer **cannot** view or manage another's ticket (`403`); an agent's public reply stops the first-response clock; internal notes are hidden from customers; legal status transitions succeed and illegal ones are rejected.

## Project layout

```
app/
├── Support/            # pure domain: TicketStatus, TicketPriority, TicketStateMachine, Sla
├── Models/             # Ticket (transitionTo + SLA accessors), Message, Category, User
├── Policies/           # TicketPolicy (ownership + agent gating)
└── Livewire/           # Dashboard, Tickets\Index, Tickets\Create, Tickets\Show
resources/views/livewire/   # Blade views for the Livewire components
database/{migrations,factories,seeders}
tests/{Unit,Feature}
```

## License

MIT.
