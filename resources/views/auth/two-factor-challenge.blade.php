<x-layouts.guest title="Two-factor verification" subtitle="Open your authenticator app and enter the 6-digit code for MinerHub.">
    <form method="POST" action="{{ route('two-factor.login.store') }}" class="space-y-5">
        @csrf
        <x-field name="code" label="Authentication code" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]*" maxlength="6"
                 placeholder="000000" class="h-12 text-center font-mono text-lg tracking-[0.45em]" autofocus />
        <details class="group rounded-md border border-line bg-surface text-sm" @if ($errors->has('recovery_code')) open @endif>
            <summary class="flex cursor-pointer list-none items-center gap-2 px-4 py-3 text-ink-2 hover:text-ink">
                <x-icon name="key" class="text-ink-3" /> Lost your device? Use a recovery code
                <x-icon name="chevron-right" class="ml-auto size-3.5 transition-transform duration-150 group-open:rotate-90" />
            </summary>
            <div class="border-t border-line px-4 py-4">
                <x-field name="recovery_code" label="Recovery code" autocomplete="off" class="font-mono" />
            </div>
        </details>
        <button type="submit" class="btn btn-primary h-10 w-full">Verify and continue</button>
    </form>
</x-layouts.guest>
