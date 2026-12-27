<?php

namespace App\Livewire\Tickets;

use App\Models\Message;
use App\Models\Ticket;
use App\Support\TicketPriority;
use App\Support\TicketStatus;
use DomainException;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class Show extends Component
{
    public Ticket $ticket;

    public string $reply = '';
    public bool $internal = false;
    public string $priority = '';

    public function mount(Ticket $ticket): void
    {
        $this->authorize('view', $ticket);
        $this->ticket = $ticket;
        $this->priority = $ticket->priority->value;
    }

    // --- replies -----------------------------------------------------------
    public function addReply(): void
    {
        $this->authorize('reply', $this->ticket);
        $this->validate(['reply' => ['required', 'string', 'min:2']]);

        $isAgent = auth()->user()->isAgent();
        $internal = $isAgent && $this->internal;

        Message::create([
            'ticket_id' => $this->ticket->id,
            'user_id' => auth()->id(),
            'body' => $this->reply,
            'is_internal' => $internal,
        ]);

        // An agent's first public reply stops the first-response SLA clock.
        if ($isAgent && ! $internal) {
            $this->ticket->markFirstResponded();
            $this->ticket->save();
        }

        $this->reset(['reply', 'internal']);
        $this->ticket->refresh();
    }

    // --- agent actions -----------------------------------------------------
    public function changeStatus(string $to): void
    {
        $this->authorize('manage', $this->ticket);
        try {
            $this->ticket->transitionTo(TicketStatus::from($to));
            $this->ticket->save();
        } catch (DomainException $e) {
            $this->addError('status', $e->getMessage());
            return;
        }
        $this->ticket->refresh();
    }

    public function updatedPriority(string $value): void
    {
        $this->authorize('manage', $this->ticket);
        $this->validate(['priority' => [Rule::in(array_column(TicketPriority::cases(), 'value'))]]);
        $this->ticket->update(['priority' => $value]);
        $this->ticket->refresh();
    }

    public function assignToMe(): void
    {
        $this->authorize('manage', $this->ticket);
        $this->ticket->update(['assignee_id' => auth()->id()]);
        $this->ticket->refresh();
    }

    public function unassign(): void
    {
        $this->authorize('manage', $this->ticket);
        $this->ticket->update(['assignee_id' => null]);
        $this->ticket->refresh();
    }

    public function render(): View
    {
        $user = auth()->user();

        $messages = $this->ticket->messages()
            ->with('author')
            ->when(! $user->isAgent(), fn ($q) => $q->where('is_internal', false))
            ->get();

        return view('livewire.tickets.show', [
            'messages' => $messages,
            'isAgent' => $user->isAgent(),
            'nextStatuses' => $this->ticket->allowedNextStatuses(),
            'priorities' => TicketPriority::options(),
        ]);
    }
}
