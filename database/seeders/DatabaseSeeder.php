<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Message;
use App\Models\Ticket;
use App\Models\User;
use App\Support\TicketPriority;
use App\Support\TicketStatus;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (User::where('email', 'agent@triage.test')->exists()) {
            return; // idempotent
        }

        $agent = User::create([
            'name' => 'Alex Agent', 'email' => 'agent@triage.test',
            'role' => 'agent', 'password' => Hash::make('password'), 'email_verified_at' => now(),
        ]);
        $customer = User::create([
            'name' => 'Casey Customer', 'email' => 'customer@triage.test',
            'role' => 'customer', 'password' => Hash::make('password'), 'email_verified_at' => now(),
        ]);
        $customer2 = User::create([
            'name' => 'Jordan Lee', 'email' => 'jordan@triage.test',
            'role' => 'customer', 'password' => Hash::make('password'), 'email_verified_at' => now(),
        ]);

        $cats = collect(['Billing', 'Technical', 'Account', 'Feature Request'])
            ->mapWithKeys(fn ($n) => [$n => Category::create(['name' => $n])]);

        $make = function (array $attrs, array $messages = []) {
            $created = $attrs['created_at'] ?? now();
            $ticket = new Ticket($attrs);
            $ticket->forceFill(['created_at' => $created, 'updated_at' => $created]);
            $ticket->save();
            foreach ($messages as $m) {
                $msg = new Message([
                    'ticket_id' => $ticket->id,
                    'user_id' => $m['user']->id,
                    'body' => $m['body'],
                    'is_internal' => $m['internal'] ?? false,
                ]);
                $msg->forceFill(['created_at' => $m['at'] ?? $created, 'updated_at' => $m['at'] ?? $created]);
                $msg->save();
            }
            return $ticket;
        };

        // A clean, resolved ticket with a back-and-forth.
        $make([
            'subject' => 'Cannot download my invoice PDF',
            'body' => "The download button on the billing page does nothing in Safari.",
            'status' => TicketStatus::Resolved->value, 'priority' => TicketPriority::Normal->value,
            'requester_id' => $customer->id, 'assignee_id' => $agent->id, 'category_id' => $cats['Billing']->id,
            'first_responded_at' => Carbon::now()->subDays(2)->addMinutes(40),
            'resolved_at' => Carbon::now()->subDays(1),
            'created_at' => Carbon::now()->subDays(2),
        ], [
            ['user' => $agent, 'body' => 'Thanks for reporting — we pushed a fix for the Safari download handler.', 'at' => Carbon::now()->subDays(2)->addMinutes(40)],
            ['user' => $customer, 'body' => 'Confirmed, works now. Thank you!', 'at' => Carbon::now()->subDays(1)->addHours(2)],
        ]);

        // An URGENT, still-open ticket created long ago → breaches the 4h resolution SLA.
        $make([
            'subject' => 'Production API returning 500s intermittently',
            'body' => "Roughly 1 in 10 requests to /v1/checkout fail with a 500 since this morning.",
            'status' => TicketStatus::Open->value, 'priority' => TicketPriority::Urgent->value,
            'requester_id' => $customer2->id, 'assignee_id' => $agent->id, 'category_id' => $cats['Technical']->id,
            'created_at' => Carbon::now()->subHours(10),
        ], [
            ['user' => $agent, 'body' => 'Investigating now — correlating with a deploy at 08:50 UTC.', 'internal' => true, 'at' => Carbon::now()->subHours(9)],
        ]);

        // Pending on the customer.
        $make([
            'subject' => 'Need to change the email on my account',
            'body' => 'Please update my account email to the new address.',
            'status' => TicketStatus::Pending->value, 'priority' => TicketPriority::Low->value,
            'requester_id' => $customer->id, 'assignee_id' => $agent->id, 'category_id' => $cats['Account']->id,
            'first_responded_at' => Carbon::now()->subHours(3),
            'created_at' => Carbon::now()->subHours(4),
        ], [
            ['user' => $agent, 'body' => 'Happy to help — can you confirm the last 4 digits of the card on file for verification?', 'at' => Carbon::now()->subHours(3)],
        ]);

        // Fresh, unassigned, high priority.
        $make([
            'subject' => 'Dark mode would be a great addition',
            'body' => 'Any plans for a dark theme? The dashboard is blinding at night.',
            'status' => TicketStatus::Open->value, 'priority' => TicketPriority::High->value,
            'requester_id' => $customer2->id, 'assignee_id' => null, 'category_id' => $cats['Feature Request']->id,
            'created_at' => Carbon::now()->subMinutes(30),
        ]);

        // A couple more for list volume.
        Ticket::factory()->count(5)->create([
            'requester_id' => $customer->id,
        ]);
    }
}
