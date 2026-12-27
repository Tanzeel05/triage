<?php

namespace App\Support;

/**
 * The lifecycle states of a support ticket. Allowed transitions between states
 * are enforced by {@see TicketStateMachine} — an agent can't jump a ticket from
 * Closed straight back to Pending, for example. Keeping the states (and their
 * presentation) in one enum means the UI, the policies and the tests all agree.
 */
enum TicketStatus: string
{
    case Open = 'open';
    case Pending = 'pending';       // waiting on the customer
    case Resolved = 'resolved';
    case Closed = 'closed';

    public function label(): string
    {
        return match ($this) {
            self::Open => 'Open',
            self::Pending => 'Pending',
            self::Resolved => 'Resolved',
            self::Closed => 'Closed',
        };
    }

    /** Tailwind badge classes for this status. */
    public function badge(): string
    {
        return match ($this) {
            self::Open => 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/40 dark:text-emerald-300',
            self::Pending => 'bg-amber-100 text-amber-700 dark:bg-amber-900/40 dark:text-amber-300',
            self::Resolved => 'bg-sky-100 text-sky-700 dark:bg-sky-900/40 dark:text-sky-300',
            self::Closed => 'bg-gray-200 text-gray-600 dark:bg-gray-700 dark:text-gray-300',
        };
    }

    /** Resolved and Closed are terminal for SLA purposes (clock stops). */
    public function isTerminal(): bool
    {
        return $this === self::Resolved || $this === self::Closed;
    }

    /** @return array<string,string> value => label, for select inputs. */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn ($s) => [$s->value => $s->label()])->all();
    }
}
