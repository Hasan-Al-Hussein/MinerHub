<x-layouts.guest title="Create your account" subtitle="Register machines and keep every pool change on record.">
    <form method="POST" action="{{ route('register') }}" class="space-y-5">
        @csrf
        <x-field name="name" label="Full name" autocomplete="name" required autofocus />
        <x-field name="email" label="Email address" type="email" autocomplete="username" placeholder="you@example.com" required />
        <div class="grid gap-5 sm:grid-cols-2">
            <x-field name="password" label="Password" type="password" autocomplete="new-password" hint="At least 8 characters." required />
            <x-field name="password_confirmation" label="Confirm password" type="password" autocomplete="new-password" required />
        </div>
        <button type="submit" class="btn btn-primary h-10 w-full">Create account <x-icon name="arrow-right" /></button>
    </form>
    <div class="mt-8 border-t border-line pt-6 text-sm text-ink-2">
        Already registered? <a href="{{ route('login') }}" class="font-medium text-brand-700 underline-offset-4 hover:underline">Sign in</a>
    </div>
</x-layouts.guest>
