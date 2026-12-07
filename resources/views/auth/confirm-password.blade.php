<x-layouts.guest title="Confirm your password" subtitle="This is a security-sensitive action. Confirm your password to continue.">
    <form method="POST" action="{{ route('password.confirm.store') }}" class="space-y-5">
        @csrf
        <x-field name="password" label="Password" type="password" autocomplete="current-password" required autofocus />
        <button type="submit" class="btn btn-primary h-10 w-full"><x-icon name="lock" /> Confirm password</button>
    </form>
</x-layouts.guest>
