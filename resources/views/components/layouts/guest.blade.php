@props(['title', 'subtitle' => null])
<!DOCTYPE html>
<html lang="en" class="h-full bg-canvas">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} · MinerHub</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-full font-sans text-ink antialiased">
<div class="grid min-h-screen lg:grid-cols-[minmax(0,1fr)_minmax(0,1.05fr)]">
    <aside class="hidden flex-col justify-between bg-navy-900 p-10 text-navy-200 lg:flex xl:p-14">
        <div class="flex items-center gap-2.5">
            <x-logo />
            <span class="text-[15px] font-semibold tracking-[-0.01em] text-white">MinerHub</span>
        </div>

        <div class="max-w-[440px]">
            <p class="text-[12px] font-medium tracking-[0.08em] text-brand-200 uppercase">Mining fleet configuration</p>
            <h2 class="mt-3 text-[32px] leading-[1.15] font-semibold tracking-[-0.02em] text-white">Every pool change, owned and on record.</h2>
            <p class="mt-4 text-[15px] leading-7 text-navy-200">One place for the stratum configuration of your machines, with owner-only access and an append-only audit trail.</p>

            {{-- Anatomy of a pool URL: the one concept every user of this app needs. --}}
            <figure class="mt-9 rounded-lg border border-white/[0.08] bg-navy-950/60 p-5">
                <figcaption class="mb-4 text-[12px] text-navy-300">Anatomy of a pool URL</figcaption>
                <div class="flex flex-wrap items-start font-mono text-[14px]">
                    <span class="flex flex-col"><span class="rounded-l border border-brand-400/40 bg-brand-500/15 px-2 py-1.5 text-brand-200">stratum+ssl://</span><span class="mt-2 text-[11px] font-sans text-navy-300">Protocol</span></span>
                    <span class="flex flex-col"><span class="border-y border-white/15 bg-white/[0.04] px-2 py-1.5 text-white">pool.example.com</span><span class="mt-2 px-2 text-[11px] font-sans text-navy-300">Host</span></span>
                    <span class="flex flex-col"><span class="rounded-r border border-amber-300/40 bg-amber-400/10 px-2 py-1.5 text-amber-200">:4444</span><span class="mt-2 px-2 text-[11px] font-sans text-navy-300">Port</span></span>
                </div>
            </figure>

            <ul class="mt-8 space-y-3 text-[14px]">
                @foreach ([['smartphone', 'Two-factor sign-in with any authenticator app'], ['lock', 'Each miner is visible only to its owner'], ['history', 'Pool changes logged with user, time and IP']] as [$icon, $text])
                    <li class="flex items-center gap-3"><span class="grid size-7 place-items-center rounded-md bg-white/[0.06] text-brand-200"><x-icon :name="$icon" class="size-[15px]" /></span>{{ $text }}</li>
                @endforeach
            </ul>
        </div>

        <p class="text-[12px] text-navy-300">Configuration registry only. MinerHub never connects to physical hardware.</p>
    </aside>

    <main class="flex items-center justify-center px-5 py-12 sm:px-8">
        <div class="animate-enter w-full max-w-[400px]">
            <div class="mb-10 flex items-center gap-2.5 lg:hidden">
                <x-logo />
                <span class="text-[15px] font-semibold tracking-[-0.01em]">MinerHub</span>
            </div>
            <h1 class="text-[24px] leading-8 font-semibold tracking-[-0.02em]">{{ $title }}</h1>
            @if ($subtitle)<p class="mt-1.5 text-sm leading-6 text-ink-2">{{ $subtitle }}</p>@endif
            <div class="mt-8">
                @if (session('status'))
                    <div role="status" class="mb-5 flex items-start gap-2.5 rounded-md border border-brand-200 bg-brand-50 px-3 py-2.5 text-sm text-brand-800">
                        <x-icon name="check-circle" class="mt-px size-4 text-brand-600" />{{ session('status') }}
                    </div>
                @endif
                {{ $slot }}
            </div>
        </div>
    </main>
</div>
</body>
</html>
