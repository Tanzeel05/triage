<?php

namespace App\Support;

/**
 * Ticket priority, which drives the service-level targets. The first-response and
 * resolution windows (in minutes) encode the SLA policy in one place; the
 * {@see Sla} engine turns them into concrete deadlines and breach checks.
 */
enum TicketPriority: string
{
    case Low = 'low';
    case Normal = 'normal';
    case High = 'high';
    case Urgent = 'urgent';

    public function label(): string
    {
        return ucfirst($this->value);
    }

    /** Minutes allowed for the first agent response. */
    public function firstResponseMinutes(): int
    {
        return match ($this) {
            self::Urgent => 30,
            self::High => 2 * 60,
            self::Normal => 8 * 60,
            self::Low => 24 * 60,
        };
    }

    /** Minutes allowed to resolve the ticket. */
    public function resolutionMinutes(): int
    {
        return match ($this) {
            self::Urgent => 4 * 60,
            self::High => 24 * 60,
            self::Normal => 3 * 24 * 60,
            self::Low => 7 * 24 * 60,
        };
    }

    public function weight(): int
    {
        return match ($this) {
            self::Urgent => 4,
            self::High => 3,
            self::Normal => 2,
            self::Low => 1,
        };
    }

    public function badge(): string
    {
        return match ($this) {
            self::Urgent => 'bg-red-100 text-red-700 dark:bg-red-900/40 dark:text-red-300',
            self::High => 'bg-orange-100 text-orange-700 dark:bg-orange-900/40 dark:text-orange-300',
            self::Normal => 'bg-slate-100 text-slate-700 dark:bg-slate-700 dark:text-slate-200',
            self::Low => 'bg-slate-100 text-slate-500 dark:bg-slate-800 dark:text-slate-400',
        };
    }

    /** @return array<string,string> value => label, for select inputs. */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn ($p) => [$p->value => $p->label()])->all();
    }
}
