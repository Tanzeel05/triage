<?php

namespace Tests\Feature;

use App\Livewire\Tickets\Create;
use App\Livewire\Tickets\Show;
use App\Models\Message;
use App\Models\Ticket;
use App\Models\User;
use App\Support\TicketStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class TicketTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_can_open_a_ticket(): void
    {
        $customer = User::factory()->create();

        Livewire::actingAs($customer)
            ->test(Create::class)
            ->set('subject', 'My widget is broken')
            ->set('body', 'It stopped working after the update today.')
            ->set('priority', 'high')
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect();

        $this->assertDatabaseHas('tickets', [
            'subject' => 'My widget is broken',
            'requester_id' => $customer->id,
            'status' => 'open',
            'priority' => 'high',
        ]);
    }

    public function test_customer_cannot_view_another_customers_ticket(): void
    {
        $owner = User::factory()->create();
        $intruder = User::factory()->create();
        $ticket = Ticket::factory()->create(['requester_id' => $owner->id]);

        $this->actingAs($intruder)
            ->get(route('tickets.show', $ticket))
            ->assertForbidden();
    }

    public function test_agent_reply_stops_the_first_response_clock(): void
    {
        $agent = User::factory()->agent()->create();
        $ticket = Ticket::factory()->open()->create(['first_responded_at' => null]);

        Livewire::actingAs($agent)
            ->test(Show::class, ['ticket' => $ticket])
            ->set('reply', 'Looking into this for you now.')
            ->call('addReply')
            ->assertHasNoErrors();

        $this->assertNotNull($ticket->fresh()->first_responded_at);
        $this->assertDatabaseHas('messages', ['ticket_id' => $ticket->id, 'is_internal' => false]);
    }

    public function test_internal_note_is_hidden_from_the_customer(): void
    {
        $agent = User::factory()->agent()->create();
        $customer = User::factory()->create();
        $ticket = Ticket::factory()->open()->create(['requester_id' => $customer->id]);
        Message::factory()->internal()->create([
            'ticket_id' => $ticket->id, 'user_id' => $agent->id, 'body' => 'secret agent note',
        ]);

        Livewire::actingAs($customer)
            ->test(Show::class, ['ticket' => $ticket])
            ->assertDontSee('secret agent note');

        Livewire::actingAs($agent)
            ->test(Show::class, ['ticket' => $ticket])
            ->assertSee('secret agent note');
    }

    public function test_agent_can_make_a_valid_status_transition(): void
    {
        $agent = User::factory()->agent()->create();
        $ticket = Ticket::factory()->open()->create();

        Livewire::actingAs($agent)
            ->test(Show::class, ['ticket' => $ticket])
            ->call('changeStatus', 'resolved')
            ->assertHasNoErrors();

        $fresh = $ticket->fresh();
        $this->assertSame(TicketStatus::Resolved, $fresh->status);
        $this->assertNotNull($fresh->resolved_at);
    }

    public function test_illegal_status_transition_is_rejected(): void
    {
        $agent = User::factory()->agent()->create();
        $ticket = Ticket::factory()->create(['status' => TicketStatus::Closed->value]);

        Livewire::actingAs($agent)
            ->test(Show::class, ['ticket' => $ticket])
            ->call('changeStatus', 'pending')
            ->assertHasErrors('status');

        // Unchanged in the database.
        $this->assertSame(TicketStatus::Closed, $ticket->fresh()->status);
    }

    public function test_customer_cannot_manage_tickets(): void
    {
        $customer = User::factory()->create();
        $ticket = Ticket::factory()->open()->create(['requester_id' => $customer->id]);

        Livewire::actingAs($customer)
            ->test(Show::class, ['ticket' => $ticket])
            ->call('changeStatus', 'resolved')
            ->assertForbidden();
    }
}
