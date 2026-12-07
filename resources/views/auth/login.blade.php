<x-layouts.guest title="Sign in to MinerHub" subtitle="Manage the pool configuration of your mining fleet.">
    <form method="POST" action="{{ route('login') }}" class="space-y-5">
        @csrf
        <x-field name="email" label="Email address" type="email" autocomplete="username" placeholder="you@example.com" required autofocus />
        <x-field name="password" label="Password" type="password" autocomplete="current-password" required />
        <label class="flex w-fit cursor-pointer items-center gap-2.5 text-sm text-ink-2">
            <input type="checkbox" name="remember" class="size-4 rounded border-line-strong accent-brand-600"> Keep me signed in
        </label>
        <button type="submit" class="btn btn-primary h-10 w-full">Sign in <x-icon name="arrow-right" /></button>
    </form>
    <div class="mt-8 border-t border-line pt-6 text-sm text-ink-2">
        New to MinerHub? <a href="{{ route('register') }}" class="font-medium text-brand-700 underline-offset-4 hover:underline">Create an account</a>
    </div>
</x-layouts.guest>
