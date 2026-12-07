@php($highlightFirst = $highlightFirst ?? false)
@if ($changes->isEmpty())
    <div class="px-6 py-12 text-center">
        <span class="icon-tile mx-auto size-10"><x-icon name="history" class="size-5" /></span>
        <p class="mt-3 text-sm font-medium">No pool changes recorded yet</p>
        <p class="mx-auto mt-1 max-w-sm text-[13px] leading-5 text-ink-3">When a pool URL changes, the previous and new endpoint, who changed it, when, and from which IP address appear here.</p>
    </div>
@else
    <ol class="divide-y divide-line">
        @foreach ($changes as $change)
            <li @class(['grid gap-x-6 gap-y-3 px-5 py-4 sm:grid-cols-[168px_minmax(0,1fr)]', 'animate-highlight' => $highlightFirst && $loop->first])>
                <div class="flex flex-wrap items-baseline gap-x-2 gap-y-0.5 text-[13px] sm:flex-col">
                    <time datetime="{{ $change->created_at->toIso8601String() }}" class="font-medium text-ink tabular-nums">
                        {{ $change->created_at->format('d M Y, H:i') }} <span class="font-normal text-ink-3">UTC</span>
                    </time>
                    <span class="text-ink-3">{{ $change->created_at->diffForHumans() }}</span>
                </div>
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-x-2 gap-y-1.5 text-[13px] text-ink-2">
                        <span class="flex items-start gap-2">
                            <x-avatar :user="$change->user" size="size-5" text="text-[9px]" />
                            <span><span class="font-medium text-ink">{{ $change->user->name }}</span> changed the pool
                                @if ($showMiner) on <a href="{{ route('miners.show', $change->miner_id) }}" class="font-medium text-ink underline decoration-line-strong underline-offset-2 hover:decoration-brand-500">{{ $change->miner->name }}</a>@endif
                            </span>
                        </span>
                        <span class="inline-flex items-center gap-1 rounded border border-line bg-canvas px-1.5 py-px font-mono text-[11.5px] text-ink-2 sm:ml-auto" title="Request IP address">
                            <x-icon name="globe" class="size-3 text-ink-3" /><span class="sr-only">From IP </span>{{ $change->ip_address }}
                        </span>
                    </div>
                    <div class="diff mt-2.5">
                        <div class="diff-row diff-old"><span class="diff-tag">Previous</span><span class="diff-val">{{ $change->old_pool_url }}</span></div>
                        <div class="diff-row diff-new"><span class="diff-tag">New</span><span class="diff-val">{{ $change->new_pool_url }}</span></div>
                    </div>
                </div>
            </li>
        @endforeach
    </ol>
@endif
