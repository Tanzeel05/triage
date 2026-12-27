<?php

namespace App\Livewire\Tickets;

use App\Models\Ticket;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class Index extends Component
{
    use WithPagination;

    #[Url] public string $status = '';
    #[Url] public string $priority = '';
    #[Url] public string $q = '';
    #[Url] public bool $mine = false;

    public function updated(string $field): void
    {
        // Any filter change resets to page 1.
        if (in_array($field, ['status', 'priority', 'q', 'mine'], true)) {
            $this->resetPage();
        }
    }

    public function clearFilters(): void
    {
        $this->reset(['status', 'priority', 'q', 'mine']);
        $this->resetPage();
    }

    public function render(): View
    {
        $user = auth()->user();

        $tickets = Ticket::query()
            ->visibleTo($user)
            ->with(['requester', 'assignee', 'category'])
            ->when($this->status !== '', fn ($q) => $q->where('status', $this->status))
            ->when($this->priority !== '', fn ($q) => $q->where('priority', $this->priority))
            ->when($this->mine && $user->isAgent(), fn ($q) => $q->where('assignee_id', $user->id))
            ->when($this->q !== '', fn ($q) => $q->where('subject', 'like', '%'.$this->q.'%'))
            ->latest()
            ->paginate(10);

        return view('livewire.tickets.index', [
            'tickets' => $tickets,
            'isAgent' => $user->isAgent(),
        ]);
    }
}
