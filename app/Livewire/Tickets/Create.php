<?php

namespace App\Livewire\Tickets;

use App\Models\Category;
use App\Models\Ticket;
use App\Support\TicketPriority;
use App\Support\TicketStatus;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class Create extends Component
{
    public string $subject = '';
    public string $body = '';
    public string $priority = 'normal';
    public ?int $category_id = null;

    protected function rules(): array
    {
        return [
            'subject' => ['required', 'string', 'min:4', 'max:160'],
            'body' => ['required', 'string', 'min:10'],
            'priority' => ['required', Rule::in(array_column(TicketPriority::cases(), 'value'))],
            'category_id' => ['nullable', 'exists:categories,id'],
        ];
    }

    public function save()
    {
        $this->authorize('create', Ticket::class);
        $data = $this->validate();

        $ticket = Ticket::create([
            ...$data,
            'status' => TicketStatus::Open->value,
            'requester_id' => auth()->id(),
        ]);

        session()->flash('status', 'Ticket created.');

        return $this->redirectRoute('tickets.show', $ticket, navigate: true);
    }

    public function render(): View
    {
        return view('livewire.tickets.create', [
            'priorities' => TicketPriority::options(),
            'categories' => Category::orderBy('name')->get(),
        ]);
    }
}
