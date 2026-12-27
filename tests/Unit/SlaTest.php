<?php

namespace Tests\Unit;

use App\Support\Sla;
use App\Support\TicketPriority;
use Carbon\CarbonImmutable;
use PHPUnit\Framework\TestCase;

class SlaTest extends TestCase
{
    private Sla $sla;
    private CarbonImmutable $created;

    protected function setUp(): void
    {
        parent::setUp();
        $this->sla = new Sla();
        $this->created = CarbonImmutable::parse('2026-01-01 09:00:00');
    }

    public function test_due_dates_follow_priority_windows(): void
    {
        $urgent = $this->sla->resolutionDueAt($this->created, TicketPriority::Urgent);
        $this->assertEquals('2026-01-01 13:00:00', $urgent->format('Y-m-d H:i:s')); // +4h

        $firstResp = $this->sla->firstResponseDueAt($this->created, TicketPriority::Urgent);
        $this->assertEquals('2026-01-01 09:30:00', $firstResp->format('Y-m-d H:i:s')); // +30m
    }

    public function test_first_response_breached_when_overdue_and_no_reply(): void
    {
        $now = $this->created->addMinutes(45); // past the 30m urgent window
        $this->assertTrue(
            $this->sla->isFirstResponseBreached($this->created, TicketPriority::Urgent, null, $now)
        );
    }

    public function test_first_response_not_breached_when_replied_in_time(): void
    {
        $repliedAt = $this->created->addMinutes(20);
        $now = $this->created->addHours(10);
        $this->assertFalse(
            $this->sla->isFirstResponseBreached($this->created, TicketPriority::Urgent, $repliedAt, $now)
        );
    }

    public function test_first_response_breached_when_replied_late(): void
    {
        $repliedAt = $this->created->addMinutes(90); // after 30m window
        $now = $this->created->addHours(10);
        $this->assertTrue(
            $this->sla->isFirstResponseBreached($this->created, TicketPriority::Urgent, $repliedAt, $now)
        );
    }

    public function test_resolution_not_breached_when_resolved_before_deadline(): void
    {
        $resolvedAt = $this->created->addHours(2); // within 4h urgent window
        $now = $this->created->addDays(1);
        $this->assertFalse(
            $this->sla->isResolutionBreached($this->created, TicketPriority::Urgent, $resolvedAt, $now)
        );
    }

    public function test_resolution_breached_when_unresolved_and_overdue(): void
    {
        $now = $this->created->addHours(5); // past 4h urgent window, still unresolved
        $this->assertTrue(
            $this->sla->isResolutionBreached($this->created, TicketPriority::Urgent, null, $now)
        );
    }

    public function test_low_priority_has_a_week_to_resolve(): void
    {
        $due = $this->sla->resolutionDueAt($this->created, TicketPriority::Low);
        $this->assertEquals('2026-01-08 09:00:00', $due->format('Y-m-d H:i:s')); // +7d
    }
}
