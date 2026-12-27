<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * The SLA engine. Given when a ticket was created and its priority, it computes
 * the first-response and resolution deadlines, and decides whether either target
 * has been breached. It is a pure function of its inputs (created time, priority,
 * the response/resolve timestamps, and "now"), which makes the breach logic
 * exhaustively unit-testable without touching the database or the clock.
 */
final class Sla
{
    public function firstResponseDueAt(CarbonInterface $createdAt, TicketPriority $priority): CarbonImmutable
    {
        return CarbonImmutable::instance($createdAt)->addMinutes($priority->firstResponseMinutes());
    }

    public function resolutionDueAt(CarbonInterface $createdAt, TicketPriority $priority): CarbonImmutable
    {
        return CarbonImmutable::instance($createdAt)->addMinutes($priority->resolutionMinutes());
    }

    /**
     * First-response breach: either an agent has still not replied and the window
     * has already passed, or the first reply landed after the deadline.
     */
    public function isFirstResponseBreached(
        CarbonInterface $createdAt,
        TicketPriority $priority,
        ?CarbonInterface $firstRespondedAt,
        CarbonInterface $now,
    ): bool {
        $due = $this->firstResponseDueAt($createdAt, $priority);

        return $firstRespondedAt === null
            ? $now->greaterThan($due)
            : $firstRespondedAt->greaterThan($due);
    }

    /**
     * Resolution breach: not yet resolved and overdue, or resolved after the
     * deadline.
     */
    public function isResolutionBreached(
        CarbonInterface $createdAt,
        TicketPriority $priority,
        ?CarbonInterface $resolvedAt,
        CarbonInterface $now,
    ): bool {
        $due = $this->resolutionDueAt($createdAt, $priority);

        return $resolvedAt === null
            ? $now->greaterThan($due)
            : $resolvedAt->greaterThan($due);
    }

    /**
     * Whole-number minutes until (positive) or since (negative) the resolution
     * deadline — handy for a "due in 2h" / "overdue by 15m" badge.
     */
    public function minutesToResolution(
        CarbonInterface $createdAt,
        TicketPriority $priority,
        CarbonInterface $now,
    ): int {
        return (int) round($now->diffInMinutes($this->resolutionDueAt($createdAt, $priority), false));
    }
}
