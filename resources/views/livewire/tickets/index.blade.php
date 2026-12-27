<div class="py-8">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-5">
        <div class="flex items-center justify-between">
            <h1 class="text-2xl font-semibold text-gray-900">Tickets</h1>
            <a href="{{ route('tickets.create') }}" wire:navigate
               class="inline-flex items-center gap-2 rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-500">
                + New ticket
            </a>
        </div>

        {{-- filters --}}
        <div class="rounded-xl border border-gray-200 bg-white p-4 flex flex-wrap items-end gap-3">
            <div class="flex-1 min-w-[200px]">
                <label class="block text-xs font-medium text-gray-500 mb-1">Search</label>
                <input type="text" wire:model.live.debounce.300ms="q" placeholder="Search subject…"
                       class="w-full rounded-lg border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
            </div>
            <div>
                <label class="block text-xs font-medium text-gray-500 mb-1">Status</label>
                <select wire:model.live="status" class="rounded-lg border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                    <option value="">All</option>
                    @foreach (\App\Support\TicketStatus::options() as $val => $label)
                        <option value="{{ $val }}">{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-gray-500 mb-1">Priority</label>
                <select wire:model.live="priority" class="rounded-lg border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                    <option value="">All</option>
                    @foreach (\App\Support\TicketPriority::options() as $val => $label)
                        <option value="{{ $val }}">{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            @if ($isAgent)
                <label class="inline-flex items-center gap-2 text-sm text-gray-700 pb-2">
                    <input type="checkbox" wire:model.live="mine" class="rounded border-gray-300 text-indigo-600 focus:ring-indigo-500">
                    Assigned to me
                </label>
            @endif
            <button wire:click="clearFilters" class="pb-2 text-sm text-gray-500 hover:text-gray-700">Clear</button>
        </div>

        {{-- table --}}
        <div class="rounded-xl border border-gray-200 bg-white overflow-hidden">
            <table class="min-w-full divide-y divide-gray-200 text-sm">
                <thead class="bg-gray-50 text-xs uppercase tracking-wide text-gray-500">
                    <tr>
                        <th class="px-4 py-3 text-left font-medium">Subject</th>
                        <th class="px-4 py-3 text-left font-medium">Requester</th>
                        @if ($isAgent)<th class="px-4 py-3 text-left font-medium">Assignee</th>@endif
                        <th class="px-4 py-3 text-left font-medium">Priority</th>
                        <th class="px-4 py-3 text-left font-medium">Status</th>
                        <th class="px-4 py-3 text-left font-medium">SLA</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse ($tickets as $t)
                        <tr class="hover:bg-gray-50 cursor-pointer" onclick="window.location='{{ route('tickets.show', $t) }}'">
                            <td class="px-4 py-3">
                                <div class="font-medium text-gray-900">{{ $t->subject }}</div>
                                <div class="text-xs text-gray-400">#{{ $t->id }} · {{ $t->created_at->diffForHumans() }}</div>
                            </td>
                            <td class="px-4 py-3 text-gray-600">{{ $t->requester->name }}</td>
                            @if ($isAgent)
                                <td class="px-4 py-3 text-gray-600">{{ $t->assignee?->name ?? '—' }}</td>
                            @endif
                            <td class="px-4 py-3"><span class="inline-flex rounded-full px-2 py-0.5 text-xs font-medium {{ $t->priority->badge() }}">{{ $t->priority->label() }}</span></td>
                            <td class="px-4 py-3"><span class="inline-flex rounded-full px-2 py-0.5 text-xs font-medium {{ $t->status->badge() }}">{{ $t->status->label() }}</span></td>
                            <td class="px-4 py-3">
                                @if ($t->isResolutionBreached())
                                    <span class="text-xs font-medium text-red-600">Breached</span>
                                @else
                                    <span class="text-xs text-gray-500">{{ $t->resolutionDueAt()->diffForHumans() }}</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-4 py-10 text-center text-gray-500">No tickets match your filters.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div>{{ $tickets->links() }}</div>
    </div>
</div>
