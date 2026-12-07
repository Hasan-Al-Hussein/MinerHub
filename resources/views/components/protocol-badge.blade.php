@props(['url'])
@if (str_starts_with($url, 'stratum+ssl://'))
    <span {{ $attributes->merge(['class' => 'inline-flex items-center gap-1 rounded border border-brand-200 bg-brand-50 px-1.5 py-px font-mono text-[11px] font-medium text-brand-700']) }}
          title="stratum+ssl: TLS-encrypted pool connection">
        <x-icon name="lock" class="size-3" /> SSL
    </span>
@else
    <span {{ $attributes->merge(['class' => 'inline-flex items-center gap-1 rounded border border-line-strong bg-sunken px-1.5 py-px font-mono text-[11px] font-medium text-ink-2']) }}
          title="stratum+tcp: unencrypted pool connection">
        <x-icon name="unlock" class="size-3" /> TCP
    </span>
@endif
