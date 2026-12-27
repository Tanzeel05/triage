<?php

namespace App\Support;

use DomainException;

/**
 * Enforces the legal transitions of a ticket's status. Status changes don't go
 * through a plain setter anywhere — they go through here, so an invalid move
 * (e.g. Closed → Pending) is impossible rather than merely discouraged. Pure and
 * unit-tested; the same rules power the UI (which only offers valid next states).
 */
final class TicketStateMachine
{
    /**
     * Adjacency list of allowed transitions.
     *
     * @var array<string, list<string>>
     */
    private const TRANSITIONS = [
        'open' => ['pending', 'resolved', 'closed'],
        'pending' => ['open', 'resolved', 'closed'],
        'resolved' => ['open', 'closed'],   // can reopen, or close out
        'closed' => ['open'],               // only a deliberate reopen
    ];

    public static function canTransition(TicketStatus $from, TicketStatus $to): bool
    {
        if ($from === $to) {
            return false;
        }

        return in_array($to->value, self::TRANSITIONS[$from->value] ?? [], true);
    }

    /**
     * @return list<TicketStatus> the states a ticket may move to next
     */
    public static function allowedNext(TicketStatus $from): array
    {
        return array_map(
            static fn (string $v) => TicketStatus::from($v),
            self::TRANSITIONS[$from->value] ?? [],
        );
    }

    /**
     * @throws DomainException when the transition is not permitted
     */
    public static function assertTransition(TicketStatus $from, TicketStatus $to): void
    {
        if (! self::canTransition($from, $to)) {
            throw new DomainException("Cannot move a ticket from {$from->label()} to {$to->label()}.");
        }
    }
}
