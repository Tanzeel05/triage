<?php

namespace App\Livewire;

use App\Models\Ticket;
use App\Support\TicketStatus;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class Dashboard extends Component
{
    public function render(): View
    {
        $user = auth()->user();

        $openStates = Ticket::query()->visibleTo($user)->openStates();

        $counts = [
            'open' => (clone $openStates)->where('status', TicketStatus::Open->value)->count(),
            'pending' => (clone $openStates)->where('status', TicketStatus::Pending->value)->count(),
            'unassigned' => (clone $openStates)->whereNull('assignee_id')->count(),
        ];

        // SLA breaches are computed per ticket by the engine, not stored.
        $active = (clone $openStates)->with(['requester', 'assignee'])->get();
        $breaching = $active->filter(fn (Ticket $t) => $t->isResolutionBreached())->values();

        $recent = Ticket::query()
            ->visibleTo($user)
            ->with(['requester', 'assignee'])
            ->latest()
            ->limit(6)
            ->get();

        return view('livewire.dashboard', [
            'isAgent' => $user->isAgent(),
            'counts' => $counts,
            'breaching' => $breaching,
            'recent' => $recent,
        ]);
    }
}
