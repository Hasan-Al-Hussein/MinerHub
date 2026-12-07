<x-layouts.app title="Audit log">
    <x-page-header title="Audit log"
                   description="Every successful pool URL change on your miners: who made it, when, from which IP, and what changed.">
        <x-slot:actions>
            <span class="inline-flex items-center gap-2 rounded-md border border-line bg-surface px-3 py-1.5 text-[13px] text-ink-2 shadow-panel">
                <x-icon name="lock" class="size-3.5 text-brand-600" /> Append-only records
            </span>
        </x-slot:actions>
    </x-page-header>

    <section class="panel animate-enter overflow-clip [--i:1]" aria-label="Pool changes">
        @if ($changes->isEmpty())
            @include('partials.pool-changes', ['changes' => $changes, 'showMiner' => true])
        @else
            @foreach ($changes->getCollection()->groupBy(fn ($change) => $change->created_at->format('Y-m-d')) as $day => $items)
                @php($date = \Illuminate\Support\Carbon::parse($day))
                <h2 class="sticky top-0 z-10 flex items-center justify-between border-b border-line bg-sunken px-5 py-2 text-[12px] font-medium text-ink-2 [&:not(:first-child)]:border-t">
                    <span class="flex items-center gap-2"><x-icon name="calendar" class="size-3.5 text-ink-3" />{{ $date->isToday() ? 'Today' : ($date->isYesterday() ? 'Yesterday' : $date->format('l, d M Y')) }}</span>
                    <span class="font-normal text-ink-3">{{ $items->count() }} {{ Str::plural('change', $items->count()) }}</span>
                </h2>
                @include('partials.pool-changes', ['changes' => $items, 'showMiner' => true])
            @endforeach
        @endif

        @if ($changes->hasPages())
            <nav class="flex items-center justify-between border-t border-line bg-canvas/50 px-5 py-3" aria-label="Pagination">
                @if ($changes->previousPageUrl())<a href="{{ $changes->previousPageUrl() }}" class="btn btn-secondary btn-sm">Newer</a>@else<span></span>@endif
                <span class="text-xs text-ink-3">Page {{ $changes->currentPage() }}</span>
                @if ($changes->nextPageUrl())<a href="{{ $changes->nextPageUrl() }}" class="btn btn-secondary btn-sm">Older</a>@else<span></span>@endif
            </nav>
        @endif
    </section>
</x-layouts.app>
