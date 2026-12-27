# AGENTS.md — Triage

A Laravel 12 support-helpdesk app on the TALL stack (Tailwind, Alpine, Laravel, Livewire).

## Where things live
- `app/Support/` — the **pure domain core** (no framework deps): `TicketStatus` / `TicketPriority` enums, `TicketStateMachine` (legal transitions), `Sla` (deadlines + breach logic). Change the rules here; they're unit-tested in `tests/Unit`.
- `app/Models/` — `Ticket` (status only ever changes via `transitionTo()`; SLA accessors delegate to `Sla`), `Message`, `Category`, `User` (has a `role`).
- `app/Policies/TicketPolicy.php` — ownership + agent gating (auto-discovered).
- `app/Livewire/` — full-page Livewire components (`Dashboard`, `Tickets\Index|Create|Show`); views in `resources/views/livewire/`.

## Conventions
- Never mutate `Ticket::status` directly — call `transitionTo()` so the state machine runs and `resolved_at` stays correct.
- SLA breaches are **derived**, never stored — compute via the `Sla` engine / the model's accessors.
- Authorize every ticket action (`view` / `reply` / `manage`); the queue is scoped with the `visibleTo($user)` scope.
- Money/time use Carbon; enums are string-backed and cast on the model.

## Commands
- `composer install && npm install && npm run build`
- `php artisan migrate --seed` then `php artisan serve` (http://127.0.0.1:8000)
- `php artisan test` (unit + Livewire feature tests; uses in-memory SQLite)
- Demo: `agent@triage.test` / `customer@triage.test`, password `password`.

## Gotchas
- After adding/renaming Blade views or classes with Tailwind utility strings, **rebuild** (`npm run build`) — and note `tailwind.config.js` also scans `app/Livewire` and `app/Support` (the enum badge classes live there).
- PHP is at `C:\xampp\php` on this machine; Composer is `php C:\Users\C2D\bin\composer.phar`. The `zip` PHP ext is absent but `unzip` on PATH covers Composer.
