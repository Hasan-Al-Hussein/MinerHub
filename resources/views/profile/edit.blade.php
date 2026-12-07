<x-layouts.app title="Profile & security">
    @php
        $tfaEnabled = $user->hasEnabledTwoFactorAuthentication();
        $tfaPending = $user->two_factor_secret && ! $tfaEnabled;
        $showCodes = $tfaEnabled && in_array(session('status'), ['two-factor-authentication-confirmed', 'recovery-codes-generated'], true);
        $avatarError = $errors->first('avatar');
    @endphp

    <x-page-header title="Profile & security" description="How you appear in MinerHub and how you sign in." />

    <div class="space-y-6">
        {{-- Profile picture --}}
        <section class="panel animate-enter grid md:grid-cols-[280px_minmax(0,1fr)] [--i:1]" aria-labelledby="avatar-heading">
            <div class="border-b border-line p-5 md:border-r md:border-b-0">
                <h2 id="avatar-heading" class="panel-title">Profile picture</h2>
                <p class="mt-1 text-[13px] leading-5 text-ink-3">Shown next to your name in the sidebar. Only you can see it.</p>
                <div class="mt-5 flex items-center gap-4">
                    <div class="relative">
                        <x-avatar :user="$user" size="size-16" text="text-lg" />
                        <img id="avatar-preview" alt="Selected picture preview" hidden class="absolute inset-0 size-16 rounded-full object-cover ring-2 ring-brand-500">
                    </div>
                    <div class="min-w-0 text-[13px]">
                        <p class="truncate font-medium text-ink">{{ $user->name }}</p>
                        <p class="truncate text-ink-3">{{ $user->email }}</p>
                        <p class="mt-1 text-ink-3">Member since {{ $user->created_at->format('M Y') }}</p>
                    </div>
                </div>
            </div>

            <form method="POST" action="{{ route('profile.avatar.update') }}" enctype="multipart/form-data" class="p-5">
                @csrf
                <label for="avatar" class="dropzone">
                    <span class="icon-tile size-9"><x-icon name="upload" /></span>
                    <span class="mt-1 text-sm"><span class="font-medium text-brand-700">Choose an image</span> <span class="text-ink-2">or drag it here</span></span>
                    <span class="text-xs text-ink-3">JPEG, PNG or WebP · up to 2 MB · 64 to 3000 px per side</span>
                    <span id="avatar-file" class="mt-1 font-mono text-[12px] text-ink-2">No file selected</span>
                    <input id="avatar" name="avatar" type="file" accept="image/jpeg,image/png,image/webp" class="sr-only" required
                           data-file-name="avatar-file" data-image-preview="avatar-preview"
                           @if ($avatarError) aria-invalid="true" aria-describedby="avatar-error" @endif>
                </label>
                @if ($avatarError)
                    <p id="avatar-error" class="field-error"><x-icon name="alert" class="mt-px size-3.5" />{{ $avatarError }}</p>
                @endif
                <div class="mt-4 flex flex-wrap items-end justify-between gap-4">
                    <ul class="space-y-1.5 text-[12.5px] text-ink-2">
                        @foreach (['Cropped to a square and re-encoded on the server', 'Stored privately and shown only to you', 'Original filename and metadata are discarded'] as $point)
                            <li class="flex items-center gap-2"><x-icon name="check" class="size-3.5 text-brand-600" />{{ $point }}</li>
                        @endforeach
                    </ul>
                    <button type="submit" class="btn btn-primary"><x-icon name="upload" /> Upload picture</button>
                </div>
            </form>
        </section>

        {{-- Two-factor authentication --}}
        <section class="panel animate-enter grid md:grid-cols-[280px_minmax(0,1fr)] [--i:2]" aria-labelledby="tfa-heading">
            <div class="border-b border-line p-5 md:border-r md:border-b-0">
                <h2 id="tfa-heading" class="panel-title">Two-factor authentication</h2>
                <p class="mt-1 text-[13px] leading-5 text-ink-3">Require a time-based code from an authenticator app (TOTP) at every sign-in.</p>
                <div class="mt-4">
                    @if ($tfaEnabled)
                        <span class="inline-flex items-center gap-1.5 rounded-full border border-brand-200 bg-brand-50 px-2.5 py-1 text-xs font-medium text-brand-700"><span class="size-1.5 rounded-full bg-brand-500"></span>Enabled</span>
                    @elseif ($tfaPending)
                        <span class="inline-flex items-center gap-1.5 rounded-full border border-amber-200 bg-amber-50 px-2.5 py-1 text-xs font-medium text-amber-800"><span class="size-1.5 rounded-full bg-amber-500"></span>Setup in progress</span>
                    @else
                        <span class="inline-flex items-center gap-1.5 rounded-full border border-line-strong bg-sunken px-2.5 py-1 text-xs font-medium text-ink-2"><span class="size-1.5 rounded-full bg-ink-3"></span>Off</span>
                    @endif
                </div>
            </div>

            <div class="p-5 text-sm">
                @if (! $user->two_factor_secret)
                    <div class="flex items-start gap-4">
                        <span class="icon-tile size-10"><x-icon name="smartphone" class="size-5" /></span>
                        <div class="flex-1">
                            <p class="font-medium text-ink">Add a second step to your sign-in</p>
                            <p class="mt-1 leading-6 text-ink-2">You will scan a QR code with an app such as Google Authenticator, 1Password or Authy, then confirm with a code. You will be asked for your password first.</p>
                            <form method="POST" action="{{ route('two-factor.enable') }}" class="mt-4">
                                @csrf
                                <button type="submit" class="btn btn-primary"><x-icon name="shield" /> Enable two-factor</button>
                            </form>
                        </div>
                    </div>
                @elseif ($tfaPending)
                    <ol class="space-y-6">
                        <li class="grid gap-4 sm:grid-cols-[1.75rem_minmax(0,1fr)]">
                            <span class="grid size-7 place-items-center rounded-full bg-navy-900 text-xs font-semibold text-white">1</span>
                            <div>
                                <p class="font-medium text-ink">Scan this QR code</p>
                                <p class="mt-1 text-ink-2">Use your authenticator app. If you cannot scan it, enter the setup key instead.</p>
                                <div class="mt-4 flex flex-wrap items-center gap-5">
                                    <div class="rounded-md border border-line bg-white p-3 shadow-panel [&_svg]:size-40">{!! $user->twoFactorQrCodeSvg() !!}</div>
                                    <div class="min-w-0">
                                        <p class="text-xs text-ink-3">Setup key</p>
                                        <p id="setup-key" class="mt-1 font-mono text-[13px] break-all text-ink select-all">{{ decrypt($user->two_factor_secret) }}</p>
                                        <button type="button" class="btn btn-ghost btn-sm mt-2 -ml-2.5" data-copy="setup-key"><x-icon name="copy" class="size-3.5" /><span data-label>Copy key</span></button>
                                    </div>
                                </div>
                            </div>
                        </li>
                        <li class="grid gap-4 sm:grid-cols-[1.75rem_minmax(0,1fr)]">
                            <span class="grid size-7 place-items-center rounded-full bg-navy-900 text-xs font-semibold text-white">2</span>
                            <div>
                                <form method="POST" action="{{ route('two-factor.confirm') }}" class="max-w-xs">
                                    @csrf
                                    <x-field name="code" label="Enter the 6-digit code" bag="confirmTwoFactorAuthentication" inputmode="numeric"
                                             autocomplete="one-time-code" maxlength="6" placeholder="000000" class="font-mono tracking-[0.3em]" required />
                                    <button type="submit" class="btn btn-primary mt-3">Confirm and enable</button>
                                </form>
                            </div>
                        </li>
                    </ol>
                    <form method="POST" action="{{ route('two-factor.disable') }}" class="mt-6 border-t border-line pt-4">
                        @csrf @method('DELETE')
                        <button type="submit" class="btn btn-ghost btn-sm -ml-2.5">Cancel setup</button>
                    </form>
                @else
                    <div class="flex items-start gap-4">
                        <span class="icon-tile size-10"><x-icon name="shield" class="size-5" /></span>
                        <div>
                            <p class="font-medium text-ink">Your account is protected</p>
                            <p class="mt-1 text-ink-2">Enabled {{ $user->two_factor_confirmed_at?->format('d M Y') }}. A code from your authenticator app is required at every sign-in.</p>
                        </div>
                    </div>

                    @if ($showCodes)
                        <div class="animate-enter mt-6 rounded-md border border-amber-200 bg-amber-50/70 p-4">
                            <div class="flex flex-wrap items-start justify-between gap-3">
                                <div>
                                    <p class="flex items-center gap-2 font-medium text-amber-900"><x-icon name="key" class="text-amber-600" /> Save your recovery codes</p>
                                    <p class="mt-1 text-[13px] text-amber-900/80">Each code works once if you lose your device. They are shown only now.</p>
                                </div>
                                <button type="button" class="btn btn-secondary btn-sm" data-copy="recovery-codes"><x-icon name="copy" class="size-3.5" /><span data-label>Copy codes</span></button>
                            </div>
                            <ul id="recovery-codes" class="mt-4 grid grid-cols-1 gap-x-6 gap-y-1.5 rounded border border-amber-200/70 bg-white px-4 py-3 font-mono text-[13px] text-ink sm:grid-cols-2">
                                @foreach ($user->recoveryCodes() as $code)
                                    <li>{{ $code }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <div class="mt-6 flex flex-wrap gap-2 border-t border-line pt-4">
                        <form method="POST" action="{{ route('two-factor.regenerate-recovery-codes') }}">
                            @csrf
                            <button type="submit" class="btn btn-secondary btn-sm"><x-icon name="key" class="size-3.5" /> Generate new recovery codes</button>
                        </form>
                        <form method="POST" action="{{ route('two-factor.disable') }}">
                            @csrf @method('DELETE')
                            <button type="submit" class="btn btn-danger btn-sm">Turn off two-factor</button>
                        </form>
                    </div>
                @endif
            </div>
        </section>
    </div>
</x-layouts.app>
