<x-layouts.app title="Fleet overview">
    @php
        $total = $miners->count();
        $tls = $miners->filter->usesTls()->count();
        $tlsShare = $total ? (int) round($tls / $total * 100) : 0;
        $pools = $miners->map(fn ($m) => parse_url($m->pool_url, PHP_URL_HOST))->unique()->count();
        $lastUpdate = $miners->max('updated_at');
        $workerTip = 'The worker name identifies this machine to the pool, so its hashrate is credited to your account. Usually account.workerN.';
        $poolTip = 'The stratum endpoint the miner connects to. stratum+ssl encrypts the connection; stratum+tcp does not.';
    @endphp

    <x-page-header title="Fleet overview"
                   description="Stored stratum configuration for your mining machines. Only you can see or change these miners, and every pool change is audited.">
        <x-slot:actions>
            <a href="{{ route('audit.index') }}" class="btn btn-secondary"><x-icon name="history" /> Audit log</a>
            <button type="button" class="btn btn-primary" data-dialog-open="add-miner"><x-icon name="plus" /> Add miner</button>
        </x-slot:actions>
    </x-page-header>

    {{-- Summary: real, stored data only. --}}
    <section aria-label="Fleet summary" class="animate-enter mb-6 grid grid-cols-2 gap-px overflow-hidden rounded-lg border border-line bg-line shadow-panel [--i:1] lg:grid-cols-4">
        <div class="bg-surface p-4 sm:p-5">
            <div class="flex items-center gap-2.5 text-[13px] font-medium text-ink-2"><span class="icon-tile"><x-icon name="server" /></span>Registered miners</div>
            <p class="mt-4 text-[30px] leading-none font-semibold tracking-[-0.02em] tabular-nums">{{ $total }}</p>
            <p class="mt-2 text-xs text-ink-3">{{ $lastUpdate ? 'Last updated '.$lastUpdate->diffForHumans() : 'No configurations yet' }}</p>
        </div>
        <div class="bg-surface p-4 sm:p-5">
            <div class="flex items-center gap-2.5 text-[13px] font-medium text-ink-2"><span class="icon-tile"><x-icon name="pool" /></span>Mining pools</div>
            <p class="mt-4 text-[30px] leading-none font-semibold tracking-[-0.02em] tabular-nums">{{ $pools }}</p>
            <p class="mt-2 text-xs text-ink-3">Distinct pool {{ Str::plural('host', $pools) }} in use</p>
        </div>
        <div class="bg-surface p-4 sm:p-5">
            <div class="flex items-center gap-2.5 text-[13px] font-medium text-ink-2"><span class="icon-tile"><x-icon name="lock" /></span>Encrypted (SSL)</div>
            <p class="mt-4 text-[30px] leading-none font-semibold tracking-[-0.02em] tabular-nums">{{ $tls }}<span class="ml-1 text-base font-medium text-ink-3">/ {{ $total }}</span></p>
            <div class="mt-3 h-1.5 overflow-hidden rounded-full bg-sunken" role="img" aria-label="{{ $tlsShare }}% of miners use stratum+ssl">
                <div class="h-full rounded-full bg-brand-500" style="width: {{ $tlsShare }}%"></div>
            </div>
        </div>
        <div class="bg-surface p-4 sm:p-5">
            <div class="flex items-center gap-2.5 text-[13px] font-medium text-ink-2"><span class="icon-tile icon-tile-amber"><x-icon name="activity" /></span>Pool changes</div>
            <p class="mt-4 text-[30px] leading-none font-semibold tracking-[-0.02em] tabular-nums">{{ $changesLast30Days }}</p>
            <p class="mt-2 text-xs text-ink-3">In the last 30 days · <a href="{{ route('audit.index') }}" class="text-brand-700 hover:underline">view log</a></p>
        </div>
    </section>

    <section class="panel animate-enter [--i:2]" aria-labelledby="miners-heading">
        <div class="panel-head">
            <div>
                <h2 id="miners-heading" class="panel-title">Miners</h2>
                <p class="panel-sub">{{ $total }} {{ Str::plural('machine', $total) }}, sorted by name</p>
            </div>
            @if ($total)
                <div class="hidden items-center gap-3 text-xs text-ink-3 sm:flex">
                    <span class="flex items-center gap-1.5"><x-protocol-badge url="stratum+ssl://" /> encrypted</span>
                    <span class="flex items-center gap-1.5"><x-protocol-badge url="stratum+tcp://" /> plaintext</span>
                </div>
            @endif
        </div>

        @if ($miners->isEmpty())
            <div class="px-6 py-16 text-center">
                <span class="icon-tile mx-auto size-12"><x-icon name="server" class="size-6" /></span>
                <h3 class="mt-4 text-[15px] font-semibold">No miners registered yet</h3>
                <p class="mx-auto mt-1.5 max-w-sm text-sm leading-6 text-ink-2">Add a machine with its IP address, worker name and stratum pool URL. You can change the pool later, and every change is audited.</p>
                <button type="button" class="btn btn-primary mt-6" data-dialog-open="add-miner"><x-icon name="plus" /> Add your first miner</button>
            </div>
        @else
            {{-- Desktop: table --}}
            <div class="hidden overflow-x-auto md:block">
                <table class="data-table">
                    <thead>
                    <tr>
                        <th scope="col">Miner</th>
                        <th scope="col"><span class="inline-flex items-center gap-1.5">Worker <x-tooltip :text="$workerTip" label="About worker names" /></span></th>
                        <th scope="col">IP address</th>
                        <th scope="col"><span class="inline-flex items-center gap-1.5">Pool <x-tooltip :text="$poolTip" label="About mining pools" /></span></th>
                        <th scope="col">Updated</th>
                        <th scope="col"><span class="sr-only">Actions</span></th>
                    </tr>
                    </thead>
                    <tbody>
                    @foreach ($miners as $miner)
                        <tr>
                            <td>
                                <a href="{{ route('miners.show', $miner) }}" class="font-medium whitespace-nowrap text-ink hover:text-brand-700">{{ $miner->name }}</a>
                                <p class="mt-0.5 text-xs whitespace-nowrap text-ink-3">Added {{ $miner->created_at->format('d M Y') }}</p>
                            </td>
                            <td><span class="kbd-chip">{{ $miner->worker_name }}</span></td>
                            <td class="mono whitespace-nowrap text-ink-2">{{ $miner->ip_address }}</td>
                            <td>
                                <div class="flex items-center gap-2.5">
                                    <x-protocol-badge :url="$miner->pool_url" />
                                    <x-endpoint :url="$miner->pool_url" class="max-w-[17rem] truncate" />
                                </div>
                            </td>
                            <td class="text-[13px] whitespace-nowrap text-ink-2" title="{{ $miner->updated_at->format('d M Y, H:i') }} UTC">{{ $miner->updated_at->diffForHumans() }}</td>
                            <td class="text-right">
                                <a href="{{ route('miners.show', $miner) }}" class="btn btn-secondary btn-sm">
                                    <x-icon name="pencil" class="size-3.5" /> Edit pool<span class="sr-only"> for {{ $miner->name }}</span>
                                </a>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>

            {{-- Mobile: stacked list --}}
            <ul class="divide-y divide-line md:hidden">
                @foreach ($miners as $miner)
                    <li class="p-4">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <a href="{{ route('miners.show', $miner) }}" class="font-medium text-ink">{{ $miner->name }}</a>
                                <p class="mt-1"><span class="kbd-chip">{{ $miner->worker_name }}</span></p>
                            </div>
                            <x-protocol-badge :url="$miner->pool_url" />
                        </div>
                        <dl class="mt-3 grid grid-cols-[4.5rem_minmax(0,1fr)] gap-x-3 gap-y-1.5 text-[13px]">
                            <dt class="text-ink-3">IP</dt><dd class="mono text-ink-2">{{ $miner->ip_address }}</dd>
                            <dt class="text-ink-3">Pool</dt><dd><x-endpoint :url="$miner->pool_url" /></dd>
                            <dt class="text-ink-3">Updated</dt><dd class="text-ink-2">{{ $miner->updated_at->diffForHumans() }}</dd>
                        </dl>
                        <a href="{{ route('miners.show', $miner) }}" class="btn btn-secondary btn-sm mt-3 w-full"><x-icon name="pencil" class="size-3.5" /> Edit pool</a>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>

    {{-- Add miner drawer. Re-opens automatically when the server returns validation errors. --}}
    <dialog id="add-miner" class="drawer" aria-labelledby="add-miner-title" @if ($errors->any()) data-open-on-load @endif>
        <form method="POST" action="{{ route('miners.store') }}" class="flex h-full flex-col">
            @csrf
            <div class="flex items-start gap-3 border-b border-line px-6 py-5">
                <span class="icon-tile"><x-icon name="server" /></span>
                <div class="flex-1">
                    <h2 id="add-miner-title" class="text-[16px] font-semibold">Add miner</h2>
                    <p class="mt-0.5 text-[13px] text-ink-3">Saved as configuration only. MinerHub does not contact the machine.</p>
                </div>
                <button type="button" class="icon-btn -mt-1 -mr-2" data-dialog-close aria-label="Close"><x-icon name="x" /></button>
            </div>

            <div class="flex-1 space-y-5 overflow-y-auto px-6 py-6">
                <x-field name="name" label="Miner name" placeholder="Rack B · Unit 02" maxlength="100" required
                         hint="A label you will recognise, such as rack and unit." />
                <x-field name="ip_address" label="IP address" placeholder="10.20.1.22" class="font-mono" required
                         hint="IPv4 or IPv6. Each IP can be registered once per account." />
                <x-field name="worker_name" label="Worker name" placeholder="rackB.unit02" class="font-mono" maxlength="100" required
                         :tip="$workerTip" hint="Letters, numbers, dots, dashes and underscores." />
                <x-field name="pool_url" label="Pool URL" placeholder="stratum+ssl://pool.example.com:4444" class="font-mono" required
                         :tip="$poolTip" data-protocol-hint="add-pool-hint">
                    <p id="add-pool-hint" class="proto-hint" data-state="unknown" aria-live="polite">
                        <span data-when="ssl"><x-protocol-badge url="stratum+ssl://" /> Encrypted stratum connection</span>
                        <span data-when="tcp"><x-protocol-badge url="stratum+tcp://" /> Plaintext stratum connection</span>
                        <span data-when="unknown">Starts with stratum+tcp:// or stratum+ssl://, followed by host and port.</span>
                    </p>
                </x-field>
            </div>

            <div class="flex items-center justify-end gap-2 border-t border-line bg-canvas/60 px-6 py-4">
                <button type="button" class="btn btn-secondary" data-dialog-close>Cancel</button>
                <button type="submit" class="btn btn-primary"><x-icon name="plus" /> Register miner</button>
            </div>
        </form>
    </dialog>
</x-layouts.app>
