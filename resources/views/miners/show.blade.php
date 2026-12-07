<x-layouts.app :title="$miner->name">
    @php
        $status = (string) session('status');
        $justChanged = $status === 'Pool URL updated and recorded in the audit log.';
        $justCreated = str_ends_with($status, 'registered.');
        $scheme = Str::before($miner->pool_url, '://').'://';
        $host = parse_url($miner->pool_url, PHP_URL_HOST);
        $port = parse_url($miner->pool_url, PHP_URL_PORT);
    @endphp

    <x-page-header :title="$miner->name" :crumbs="[['Fleet overview', route('dashboard')], [$miner->name, null]]">
        <x-slot:meta>
            <div class="mt-3 flex flex-wrap items-center gap-x-5 gap-y-2 text-[13px] text-ink-2">
                <x-protocol-badge :url="$miner->pool_url" />
                <span class="inline-flex items-center gap-1.5"><x-icon name="globe" class="size-3.5 text-ink-3" /><span class="mono">{{ $miner->ip_address }}</span></span>
                <span class="inline-flex items-center gap-1.5"><x-icon name="tag" class="size-3.5 text-ink-3" /><span class="mono">{{ $miner->worker_name }}</span></span>
                <span class="inline-flex items-center gap-1.5"><x-icon name="history" class="size-3.5 text-ink-3" />Updated {{ $miner->updated_at->diffForHumans() }}</span>
            </div>
        </x-slot:meta>
    </x-page-header>

    <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_300px]">
        <div class="min-w-0 space-y-6">
            <section class="panel animate-enter [--i:1]" aria-labelledby="pool-heading">
                <div class="panel-head">
                    <div>
                        <h2 id="pool-heading" class="panel-title">Pool configuration</h2>
                        <p class="panel-sub">The stratum endpoint stored for this machine</p>
                    </div>
                </div>

                <div class="px-5 pt-5 pb-6">
                    <p class="mb-2.5 text-[12px] font-medium tracking-[0.05em] text-ink-3 uppercase">Current endpoint</p>
                    <div @class(['flex flex-wrap items-stretch rounded-md font-mono text-[14px]', 'animate-highlight' => $justChanged])>
                        <span class="flex flex-col"><span @class(['rounded-l-md border px-3 py-2', 'border-brand-200 bg-brand-50 text-brand-700' => $miner->usesTls(), 'border-line-strong bg-sunken text-ink-2' => ! $miner->usesTls()])>{{ $scheme }}</span><span class="mt-1.5 font-sans text-[11px] text-ink-3">Protocol</span></span>
                        <span class="flex min-w-0 flex-col"><span class="border-y border-line-strong bg-white px-3 py-2 break-all text-ink">{{ $host }}</span><span class="mt-1.5 px-3 font-sans text-[11px] text-ink-3">Host</span></span>
                        <span class="flex flex-col"><span class="rounded-r-md border border-amber-200 bg-amber-50 px-3 py-2 text-amber-800">:{{ $port }}</span><span class="mt-1.5 px-3 font-sans text-[11px] text-ink-3">Port</span></span>
                    </div>
                </div>

                <form method="POST" action="{{ route('miners.pool.update', $miner) }}" class="border-t border-line bg-canvas/50 px-5 py-5">
                    @csrf
                    @method('PATCH')
                    <x-field name="pool_url" label="New pool URL" :value="$miner->pool_url" class="font-mono" required
                             tip="Paste the full stratum URL from your pool, including the port. Only stratum+tcp:// and stratum+ssl:// are accepted."
                             data-protocol-hint="edit-pool-hint">
                        <p id="edit-pool-hint" class="proto-hint" data-state="unknown" aria-live="polite">
                            <span data-when="ssl"><x-protocol-badge url="stratum+ssl://" /> Encrypted stratum connection</span>
                            <span data-when="tcp"><x-protocol-badge url="stratum+tcp://" /> Plaintext stratum connection</span>
                            <span data-when="unknown">Starts with stratum+tcp:// or stratum+ssl://, followed by host and port.</span>
                        </p>
                    </x-field>
                    <div class="mt-5 flex flex-wrap items-center justify-between gap-3">
                        <p class="flex items-center gap-2 text-xs text-ink-3"><x-icon name="shield" class="size-3.5" />Up to 5 changes per minute. Each change is logged with your account, time and IP.</p>
                        <button type="submit" class="btn btn-primary">Save pool change</button>
                    </div>
                </form>
            </section>

            <section class="panel animate-enter overflow-clip [--i:2]" aria-labelledby="history-heading">
                <div class="panel-head">
                    <div>
                        <h2 id="history-heading" class="panel-title">Change history</h2>
                        <p class="panel-sub">Most recent 50 pool changes on this miner</p>
                    </div>
                    <a href="{{ route('audit.index') }}" class="btn btn-ghost btn-sm">Full audit log <x-icon name="arrow-right" class="size-3.5" /></a>
                </div>
                @include('partials.pool-changes', ['changes' => $history, 'showMiner' => false, 'highlightFirst' => $justChanged])
            </section>
        </div>

        <aside class="space-y-6">
            <section @class(['panel animate-enter [--i:2]', 'animate-highlight' => $justCreated]) aria-labelledby="details-heading">
                <div class="panel-head"><h2 id="details-heading" class="panel-title">Machine details</h2></div>
                <dl class="divide-y divide-line text-[13px]">
                    @foreach ([
                        ['Miner name', $miner->name, false],
                        ['IP address', $miner->ip_address, true],
                        ['Worker name', $miner->worker_name, true],
                        ['Registered', $miner->created_at->format('d M Y, H:i').' UTC', false],
                        ['Last updated', $miner->updated_at->format('d M Y, H:i').' UTC', false],
                    ] as [$term, $value, $mono])
                        <div class="px-5 py-3">
                            <dt class="text-ink-3">{{ $term }}</dt>
                            <dd @class(['mt-0.5 break-all text-ink', 'mono' => $mono])>{{ $value }}</dd>
                        </div>
                    @endforeach
                </dl>
            </section>

            <div class="animate-enter flex gap-3 rounded-lg border border-amber-200 bg-amber-50/80 p-4 text-[13px] leading-5 text-amber-900 [--i:3]">
                <x-icon name="alert" class="mt-0.5 text-amber-600" />
                <p><span class="font-medium">Record only.</span> Saving here updates the stored configuration. Apply the same pool on the device itself; MinerHub never connects to it.</p>
            </div>
        </aside>
    </div>
</x-layouts.app>
