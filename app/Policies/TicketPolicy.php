<?php

namespace App\Policies;

use App\Models\Ticket;
use App\Models\User;

/**
 * Authorization for tickets. Auto-discovered by Laravel (Ticket → TicketPolicy).
 * The rule in one sentence: agents can do anything; a customer may only see and
 * reply to their own tickets, and may never perform agent actions.
 */
class TicketPolicy
{
    public function viewAny(User $user): bool
    {
        return true; // the query is scoped per-user; everyone may see *their* list
    }

    public function view(User $user, Ticket $ticket): bool
    {
        return $user->isAgent() || $ticket->requester_id === $user->id;
    }

    public function create(User $user): bool
    {
        return true;
    }

    /** Add a public reply: agents on any ticket, customers on their own. */
    public function reply(User $user, Ticket $ticket): bool
    {
        return $user->isAgent() || $ticket->requester_id === $user->id;
    }

    /** Agent-only actions: status changes, assignment, priority, internal notes. */
    public function manage(User $user, Ticket $ticket): bool
    {
        return $user->isAgent();
    }
}
