<?php

namespace App\Models;

use App\Support\Sla;
use App\Support\TicketPriority;
use App\Support\TicketStateMachine;
use App\Support\TicketStatus;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Ticket extends Model
{
    use HasFactory;

    protected $fillable = [
        'subject', 'body', 'status', 'priority',
        'requester_id', 'assignee_id', 'category_id',
        'first_responded_at', 'resolved_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => TicketStatus::class,
            'priority' => TicketPriority::class,
            'first_responded_at' => 'immutable_datetime',
            'resolved_at' => 'immutable_datetime',
        ];
    }

    // --- relations ---------------------------------------------------------
    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requester_id');
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assignee_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function messages(): HasMany
    {
        return $this->hasMany(Message::class)->oldest();
    }

    // --- scopes ------------------------------------------------------------
    /** Customers only ever see their own tickets; agents see everything. */
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        return $user->isAgent()
            ? $query
            : $query->where('requester_id', $user->id);
    }

    public function scopeOpenStates(Builder $query): Builder
    {
        return $query->whereIn('status', [TicketStatus::Open->value, TicketStatus::Pending->value]);
    }

    // --- state transition (the only way status changes) --------------------
    /**
     * Move the ticket to a new status, enforcing the state machine and keeping
     * the SLA clock honest (stamping resolved_at when it first resolves).
     *
     * @throws \DomainException on an illegal transition
     */
    public function transitionTo(TicketStatus $to): void
    {
        TicketStateMachine::assertTransition($this->status, $to);

        if ($to->isTerminal() && $this->resolved_at === null) {
            $this->resolved_at = CarbonImmutable::now();
        }
        if (! $to->isTerminal()) {
            $this->resolved_at = null; // reopened
        }

        $this->status = $to;
    }

    /** Record the first agent response for SLA tracking (idempotent). */
    public function markFirstResponded(): void
    {
        $this->first_responded_at ??= CarbonImmutable::now();
    }

    // --- SLA (delegates to the pure engine) --------------------------------
    protected function sla(): Sla
    {
        return app(Sla::class);
    }

    public function resolutionDueAt(): CarbonImmutable
    {
        return $this->sla()->resolutionDueAt($this->created_at, $this->priority);
    }

    public function firstResponseDueAt(): CarbonImmutable
    {
        return $this->sla()->firstResponseDueAt($this->created_at, $this->priority);
    }

    public function isResolutionBreached(): bool
    {
        return $this->sla()->isResolutionBreached(
            $this->created_at, $this->priority, $this->resolved_at, CarbonImmutable::now(),
        );
    }

    public function isFirstResponseBreached(): bool
    {
        return $this->sla()->isFirstResponseBreached(
            $this->created_at, $this->priority, $this->first_responded_at, CarbonImmutable::now(),
        );
    }

    /** @return list<TicketStatus> */
    public function allowedNextStatuses(): array
    {
        return TicketStateMachine::allowedNext($this->status);
    }
}
