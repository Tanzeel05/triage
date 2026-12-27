<div class="py-8">
    <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8">
        <a href="{{ route('tickets.index') }}" wire:navigate class="text-sm text-gray-500 hover:text-gray-700">← Tickets</a>

        <div class="mt-2 flex flex-wrap items-start justify-between gap-3">
            <div class="min-w-0">
                <h1 class="text-2xl font-semibold text-gray-900">{{ $ticket->subject }}</h1>
                <p class="text-sm text-gray-500">#{{ $ticket->id }} · opened by {{ $ticket->requester->name }} · {{ $ticket->created_at->diffForHumans() }}</p>
            </div>
            <div class="flex items-center gap-2">
                <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-medium {{ $ticket->priority->badge() }}">{{ $ticket->priority->label() }}</span>
                <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-medium {{ $ticket->status->badge() }}">{{ $ticket->status->label() }}</span>
            </div>
        </div>

        <div class="mt-6 grid grid-cols-1 lg:grid-cols-3 gap-6">
            {{-- conversation --}}
            <div class="lg:col-span-2 space-y-4">
                <div class="rounded-xl border border-gray-200 bg-white p-5">
                    <div class="text-sm text-gray-500 mb-1">{{ $ticket->requester->name }} wrote</div>
                    <p class="text-gray-800 whitespace-pre-line">{{ $ticket->body }}</p>
                </div>

                @foreach ($messages as $m)
                    <div class="rounded-xl border p-5 {{ $m->is_internal ? 'border-amber-200 bg-amber-50' : 'border-gray-200 bg-white' }}">
                        <div class="flex items-center justify-between mb-1">
                            <span class="text-sm font-medium text-gray-700">
                                {{ $m->author->name }}
                                @if ($m->author->isAgent())
                                    <span class="ml-1 text-xs font-normal text-indigo-600">agent</span>
                                @endif
                            </span>
                            <span class="text-xs text-gray-400">{{ $m->created_at->diffForHumans() }}</span>
                        </div>
                        @if ($m->is_internal)
                            <div class="mb-1 text-xs font-semibold uppercase tracking-wide text-amber-700">Internal note</div>
                        @endif
                        <p class="text-gray-800 whitespace-pre-line">{{ $m->body }}</p>
                    </div>
                @endforeach

                {{-- reply box --}}
                @can('reply', $ticket)
                    <div class="rounded-xl border border-gray-200 bg-white p-5">
                        <form wire:submit="addReply" class="space-y-3">
                            <textarea wire:model="reply" rows="4" placeholder="Write a reply…"
                                      class="w-full rounded-lg border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500"></textarea>
                            @error('reply') <p class="text-xs text-red-600">{{ $message }}</p> @enderror
                            <div class="flex items-center justify-between">
                                @if ($isAgent)
                                    <label class="inline-flex items-center gap-2 text-sm text-gray-600">
                                        <input type="checkbox" wire:model="internal" class="rounded border-gray-300 text-amber-600 focus:ring-amber-500">
                                        Internal note (hidden from customer)
                                    </label>
                                @else
                                    <span></span>
                                @endif
                                <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-500">
                                    Send reply
                                </button>
                            </div>
                        </form>
                    </div>
                @endcan
            </div>

            {{-- sidebar --}}
            <div class="space-y-4">
                <div class="rounded-xl border border-gray-200 bg-white p-5 space-y-3 text-sm">
                    <div class="flex justify-between"><span class="text-gray-500">Requester</span><span class="text-gray-800">{{ $ticket->requester->name }}</span></div>
                    <div class="flex justify-between"><span class="text-gray-500">Assignee</span><span class="text-gray-800">{{ $ticket->assignee?->name ?? 'Unassigned' }}</span></div>
                    <div class="flex justify-between"><span class="text-gray-500">Category</span><span class="text-gray-800">{{ $ticket->category?->name ?? '—' }}</span></div>
                    <div class="flex justify-between">
                        <span class="text-gray-500">Resolution SLA</span>
                        @if ($ticket->isResolutionBreached())
                            <span class="font-medium text-red-600">Breached</span>
                        @else
                            <span class="text-gray-800">{{ $ticket->resolutionDueAt()->diffForHumans() }}</span>
                        @endif
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-500">First response</span>
                        <span class="{{ $ticket->isFirstResponseBreached() ? 'text-red-600 font-medium' : 'text-gray-800' }}">
                            {{ $ticket->first_responded_at ? 'Responded' : ($ticket->isFirstResponseBreached() ? 'Breached' : 'Pending') }}
                        </span>
                    </div>
                </div>

                @can('manage', $ticket)
                    <div class="rounded-xl border border-gray-200 bg-white p-5 space-y-4">
                        <div>
                            <div class="text-xs font-semibold uppercase tracking-wide text-gray-500 mb-2">Change status</div>
                            <div class="flex flex-wrap gap-2">
                                @forelse ($nextStatuses as $s)
                                    <button wire:click="changeStatus('{{ $s->value }}')"
                                            class="rounded-lg border border-gray-300 px-3 py-1.5 text-sm font-medium text-gray-700 hover:bg-gray-50">
                                        → {{ $s->label() }}
                                    </button>
                                @empty
                                    <span class="text-sm text-gray-400">No transitions available.</span>
                                @endforelse
                            </div>
                            @error('status') <p class="mt-2 text-xs text-red-600">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <div class="text-xs font-semibold uppercase tracking-wide text-gray-500 mb-2">Priority</div>
                            <select wire:model.live="priority" class="w-full rounded-lg border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                                @foreach ($priorities as $val => $label)
                                    <option value="{{ $val }}">{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <div class="text-xs font-semibold uppercase tracking-wide text-gray-500 mb-2">Assignment</div>
                            @if ($ticket->assignee_id === auth()->id())
                                <button wire:click="unassign" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">Unassign me</button>
                            @else
                                <button wire:click="assignToMe" class="w-full rounded-lg bg-gray-900 px-3 py-2 text-sm font-medium text-white hover:bg-gray-700">Assign to me</button>
                            @endif
                        </div>
                    </div>
                @endcan
            </div>
        </div>
    </div>
</div>
