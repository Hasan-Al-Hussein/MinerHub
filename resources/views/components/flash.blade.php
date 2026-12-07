@php
    $messages = [
        'two-factor-authentication-enabled' => 'Scan the QR code with your authenticator app, then enter a code to finish enabling two-factor authentication.',
        'two-factor-authentication-confirmed' => 'Two-factor authentication is on. Save your recovery codes somewhere safe.',
        'two-factor-authentication-disabled' => 'Two-factor authentication has been turned off.',
        'recovery-codes-generated' => 'New recovery codes generated. The previous codes no longer work.',
    ];
    $status = session('status');
@endphp
@if ($status)
    <div role="status" data-dismissible
         class="animate-enter mb-6 flex items-start gap-3 rounded-lg border border-brand-200 bg-brand-50 px-4 py-3 text-sm text-brand-800 shadow-panel">
        <x-icon name="check-circle" class="mt-px size-[18px] text-brand-600" />
        <p class="flex-1">{{ $messages[$status] ?? $status }}</p>
        <button type="button" class="icon-btn -my-1.5 -mr-2 size-7 text-brand-700 hover:bg-brand-100 hover:text-brand-800" data-dismiss aria-label="Dismiss">
            <x-icon name="x" class="size-3.5" />
        </button>
    </div>
@endif
@if ($errors->any())
    <div role="alert" class="animate-enter mb-6 flex items-start gap-3 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800 shadow-panel">
        <x-icon name="alert" class="mt-px size-[18px] text-red-600" />
        <p>Please correct the highlighted {{ Str::plural('field', $errors->count()) }} and try again.</p>
    </div>
@endif
