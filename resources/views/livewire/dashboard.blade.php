<div class="py-8">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-2xl font-semibold text-gray-900">Dashboard</h1>
                <p class="text-sm text-gray-500">{{ $isAgent ? 'Queue health across all tickets.' : 'Your support tickets at a glance.' }}</p>
            </div>
            <a href="{{ route('tickets.create') }}" wire:navigate
               class="inline-flex items-center gap-2 rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-500">
                + New ticket
            </a>
        </div>

        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="rounded-xl border border-gray-200 bg-white p-5">
                <div class="text-xs uppercase tracking-wide text-gray-500">Open</div>
                <div class="mt-1 text-3xl font-bold text-gray-900">{{ $counts['open'] }}</div>
            </div>
            <div class="rounded-xl border border-gray-200 bg-white p-5">
                <div class="text-xs uppercase tracking-wide text-gray-500">Pending</div>
                <div class="mt-1 text-3xl font-bold text-gray-900">{{ $counts['pending'] }}</div>
            </div>
            @if ($isAgent)
                <div class="rounded-xl border border-gray-200 bg-white p-5">
                    <div class="text-xs uppercase tracking-wide text-gray-500">Unassigned</div>
                    <div class="mt-1 text-3xl font-bold text-gray-900">{{ $counts['unassigned'] }}</div>
                </div>
            @endif
            <div class="rounded-xl border p-5 {{ $breaching->count() ? 'border-red-200 bg-red-50' : 'border-gray-200 bg-white' }}">
                <div class="text-xs uppercase tracking-wide {{ $breaching->count() ? 'text-red-600' : 'text-gray-500' }}">SLA breached</div>
                <div class="mt-1 text-3xl font-bold {{ $breaching->count() ? 'text-red-700' : 'text-gray-900' }}">{{ $breaching->count() }}</div>
            </div>
        </div>

        @if ($breaching->count())
            <div class="rounded-xl border border-red-200 bg-white overflow-hidden">
                <div class="px-5 py-3 border-b border-gray-100 bg-red-50 text-sm font-semibold text-red-700">
                    Breaching resolution SLA
                </div>
                <ul class="divide-y divide-gray-100">
                    @foreach ($breaching as $t)
                        <li>
                            <a href="{{ route('tickets.show', $t) }}" wire:navigate class="flex items-center justify-between px-5 py-3 hover:bg-gray-50">
                                <span class="min-w-0">
                                    <span class="font-medium text-gray-900">{{ $t->subject }}</span>
                                    <span class="ml-2 inline-flex rounded-full px-2 py-0.5 text-xs font-medium {{ $t->priority->badge() }}">{{ $t->priority->label() }}</span>
                                </span>
                                <span class="text-xs text-red-600 font-medium">overdue</span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="rounded-xl border border-gray-200 bg-white overflow-hidden">
            <div class="px-5 py-3 border-b border-gray-100 flex items-center justify-between">
                <span class="text-sm font-semibold text-gray-700">Recent tickets</span>
                <a href="{{ route('tickets.index') }}" wire:navigate class="text-sm text-indigo-600 hover:underline">View all →</a>
            </div>
            @forelse ($recent as $t)
                <a href="{{ route('tickets.show', $t) }}" wire:navigate class="flex items-center justify-between px-5 py-3 border-b border-gray-50 last:border-0 hover:bg-gray-50">
                    <span class="min-w-0">
                        <span class="font-medium text-gray-900">{{ $t->subject }}</span>
                        <span class="block text-xs text-gray-500">#{{ $t->id }} · {{ $t->requester->name }} · {{ $t->created_at->diffForHumans() }}</span>
                    </span>
                    <span class="flex items-center gap-2 shrink-0">
                        <span class="inline-flex rounded-full px-2 py-0.5 text-xs font-medium {{ $t->priority->badge() }}">{{ $t->priority->label() }}</span>
                        <span class="inline-flex rounded-full px-2 py-0.5 text-xs font-medium {{ $t->status->badge() }}">{{ $t->status->label() }}</span>
                    </span>
                </a>
            @empty
                <div class="px-5 py-8 text-center text-sm text-gray-500">No tickets yet.</div>
            @endforelse
        </div>
    </div>
</div>
