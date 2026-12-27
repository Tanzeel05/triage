<?php

namespace Tests\Unit;

use App\Support\TicketStateMachine;
use App\Support\TicketStatus;
use DomainException;
use PHPUnit\Framework\TestCase;

class TicketStateMachineTest extends TestCase
{
    public function test_allowed_transitions(): void
    {
        $this->assertTrue(TicketStateMachine::canTransition(TicketStatus::Open, TicketStatus::Pending));
        $this->assertTrue(TicketStateMachine::canTransition(TicketStatus::Open, TicketStatus::Resolved));
        $this->assertTrue(TicketStateMachine::canTransition(TicketStatus::Resolved, TicketStatus::Closed));
        $this->assertTrue(TicketStateMachine::canTransition(TicketStatus::Closed, TicketStatus::Open)); // reopen
    }

    public function test_disallowed_transitions(): void
    {
        // Closed can only reopen, not jump straight to pending/resolved.
        $this->assertFalse(TicketStateMachine::canTransition(TicketStatus::Closed, TicketStatus::Pending));
        $this->assertFalse(TicketStateMachine::canTransition(TicketStatus::Resolved, TicketStatus::Pending));
    }

    public function test_no_self_transition(): void
    {
        $this->assertFalse(TicketStateMachine::canTransition(TicketStatus::Open, TicketStatus::Open));
    }

    public function test_allowed_next_lists_targets(): void
    {
        $next = TicketStateMachine::allowedNext(TicketStatus::Open);
        $this->assertEqualsCanonicalizing(
            [TicketStatus::Pending, TicketStatus::Resolved, TicketStatus::Closed],
            $next,
        );
    }

    public function test_assert_transition_throws_on_illegal_move(): void
    {
        $this->expectException(DomainException::class);
        TicketStateMachine::assertTransition(TicketStatus::Closed, TicketStatus::Pending);
    }
}
