@props(['title' => 'Dashboard'])
@php
    $user = auth()->user();
    $nav = [
        ['dashboard', 'Fleet overview', 'grid', ['dashboard', 'miners.*']],
        ['audit.index', 'Audit log', 'history', ['audit.*']],
        ['profile.edit', 'Profile & security', 'shield', ['profile.*']],
    ];
@endphp
<!DOCTYPE html>
<html lang="en" class="h-full bg-canvas">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} · MinerHub</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-full font-sans text-ink antialiased">
<a href="#main" class="sr-only z-50 rounded-md bg-white px-3 py-2 text-sm focus:not-sr-only focus:fixed focus:top-3 focus:left-3">Skip to content</a>

<div class="lg:grid lg:min-h-screen lg:grid-cols-[252px_minmax(0,1fr)]">
    <aside class="bg-navy-900 lg:sticky lg:top-0 lg:flex lg:h-screen lg:flex-col">
        <div class="flex h-14 items-center gap-2.5 px-4 lg:h-[68px] lg:px-5">
            <x-logo />
            <div class="leading-tight">
                <p class="text-[15px] font-semibold tracking-[-0.01em] text-white">MinerHub</p>
                <p class="hidden text-[11.5px] text-navy-300 lg:block">Fleet configuration</p>
            </div>
            <div class="ml-auto flex items-center gap-1 lg:hidden">
                <a href="{{ route('profile.edit') }}" aria-label="Profile & security"><x-avatar :user="$user" size="size-7" /></a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="icon-btn text-navy-300 hover:bg-white/5 hover:text-white" aria-label="Sign out"><x-icon name="logout" /></button>
                </form>
            </div>
        </div>

        <p class="hidden px-5 pt-3 pb-2 text-[11px] font-medium tracking-[0.08em] text-navy-300/70 uppercase lg:block">Workspace</p>
        <nav aria-label="Main" class="flex gap-1 overflow-x-auto border-t border-white/[0.06] px-3 py-2 [scrollbar-width:none] lg:flex-col lg:border-0 lg:py-0">
            @foreach ($nav as [$route, $label, $icon, $patterns])
                <a href="{{ route($route) }}" class="nav-item" @if (request()->routeIs(...$patterns)) aria-current="page" @endif>
                    <x-icon :name="$icon" />{{ $label }}
                </a>
            @endforeach
        </nav>

        <div class="mt-auto hidden p-3 lg:block">
            <div class="mb-3 rounded-md border border-white/[0.07] bg-white/[0.03] p-3 text-[12px] leading-5 text-navy-300">
                <p class="mb-1 flex items-center gap-1.5 font-medium text-navy-200"><x-icon name="info" class="size-3.5" /> Configuration only</p>
                MinerHub stores pool settings. It never connects to physical miners.
            </div>
            <div class="flex items-center gap-3 rounded-md px-2 py-2">
                <x-avatar :user="$user" />
                <div class="min-w-0 flex-1 leading-tight">
                    <p class="truncate text-[13px] font-medium text-white">{{ $user->name }}</p>
                    <p class="truncate text-[12px] text-navy-300">{{ $user->email }}</p>
                </div>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="icon-btn text-navy-300 hover:bg-white/5 hover:text-white" aria-label="Sign out" title="Sign out"><x-icon name="logout" /></button>
                </form>
            </div>
        </div>
    </aside>

    <main id="main" class="min-w-0">
        <div class="mx-auto max-w-[1160px] px-4 py-6 sm:px-6 lg:px-10 lg:py-9">
            <x-flash />
            {{ $slot }}
        </div>
    </main>
</div>
</body>
</html>
