<?php

namespace Database\Factories;

use App\Models\User;
use App\Support\TicketPriority;
use App\Support\TicketStatus;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Ticket>
 */
class TicketFactory extends Factory
{
    public function definition(): array
    {
        return [
            'subject' => rtrim(fake()->sentence(6), '.'),
            'body' => fake()->paragraphs(2, true),
            'status' => fake()->randomElement(TicketStatus::cases())->value,
            'priority' => fake()->randomElement(TicketPriority::cases())->value,
            'requester_id' => User::factory(),
            'assignee_id' => null,
            'category_id' => null,
            'first_responded_at' => null,
            'resolved_at' => null,
        ];
    }

    public function open(): static
    {
        return $this->state(fn () => ['status' => TicketStatus::Open->value]);
    }

    public function priority(TicketPriority $p): static
    {
        return $this->state(fn () => ['priority' => $p->value]);
    }
}
