<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Triage — support helpdesk</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet" />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="font-sans antialiased bg-gray-50 text-gray-900">
    <header class="max-w-6xl mx-auto px-6 py-6 flex items-center justify-between">
        <div class="flex items-center gap-2 font-bold text-xl">
            <span class="grid h-8 w-8 place-items-center rounded-lg bg-indigo-600 text-white">T</span>
            Triage
        </div>
        <nav class="flex items-center gap-3 text-sm">
            @auth
                <a href="{{ route('dashboard') }}" class="rounded-lg bg-indigo-600 px-4 py-2 font-semibold text-white hover:bg-indigo-500">Dashboard</a>
            @else
                <a href="{{ route('login') }}" class="px-4 py-2 font-medium text-gray-600 hover:text-gray-900">Log in</a>
                <a href="{{ route('register') }}" class="rounded-lg bg-indigo-600 px-4 py-2 font-semibold text-white hover:bg-indigo-500">Sign up</a>
            @endauth
        </nav>
    </header>

    <main class="max-w-6xl mx-auto px-6">
        <section class="py-16 text-center max-w-3xl mx-auto">
            <span class="inline-block rounded-full bg-indigo-100 text-indigo-700 px-3 py-1 text-xs font-semibold">
                Laravel · Livewire · Tailwind · PHP 8.2
            </span>
            <h1 class="mt-5 text-5xl font-bold tracking-tight">Support tickets, triaged properly.</h1>
            <p class="mt-5 text-lg text-gray-600">
                Triage is a support helpdesk with a real SLA engine and an enforced ticket lifecycle — deadlines by
                priority, breach detection, agent vs. customer roles, internal notes and a live-filtered queue.
            </p>
            <div class="mt-8 flex items-center justify-center gap-3">
                <a href="{{ route('register') }}" class="rounded-lg bg-indigo-600 px-6 py-3 font-semibold text-white hover:bg-indigo-500">Get started</a>
                <a href="{{ route('login') }}" class="rounded-lg border border-gray-300 bg-white px-6 py-3 font-semibold hover:bg-gray-50">Try the demo</a>
            </div>
            <p class="mt-3 text-sm text-gray-500">
                Agent <code class="rounded bg-gray-200 px-1.5 py-0.5">agent@triage.test</code> ·
                Customer <code class="rounded bg-gray-200 px-1.5 py-0.5">customer@triage.test</code> ·
                password <code class="rounded bg-gray-200 px-1.5 py-0.5">password</code>
            </p>
        </section>

        <section class="grid gap-5 sm:grid-cols-3 pb-20">
            @foreach ([
                ['SLA engine', 'First-response and resolution deadlines are computed from priority; breaches are flagged in real time — never stored, always derived.'],
                ['Enforced lifecycle', 'A ticket state machine rejects illegal moves (you can\'t jump Closed → Pending), so status history stays coherent.'],
                ['Role-based access', 'Policies scope every ticket to its owner; agents get internal notes, assignment and status control. Customers only see their own.'],
            ] as [$title, $body])
                <div class="rounded-xl border border-gray-200 bg-white p-6">
                    <h3 class="font-semibold">{{ $title }}</h3>
                    <p class="mt-2 text-sm text-gray-600">{{ $body }}</p>
                </div>
            @endforeach
        </section>
    </main>
</body>
</html>
