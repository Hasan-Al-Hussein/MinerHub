@props(['title', 'description' => null, 'crumbs' => []])
<header class="animate-enter mb-7 flex flex-wrap items-end justify-between gap-x-6 gap-y-4">
    <div class="min-w-0">
        @if ($crumbs)
            <nav aria-label="Breadcrumb" class="mb-2.5">
                <ol class="flex flex-wrap items-center gap-1.5 text-[13px] text-ink-3">
                    @foreach ($crumbs as [$label, $url])
                        <li class="flex items-center gap-1.5">
                            @if ($url)
                                <a href="{{ $url }}" class="transition-colors hover:text-ink">{{ $label }}</a>
                                <x-icon name="chevron-right" class="size-3.5 text-ink-3/70" />
                            @else
                                <span aria-current="page" class="text-ink-2">{{ $label }}</span>
                            @endif
                        </li>
                    @endforeach
                </ol>
            </nav>
        @endif
        <h1 class="page-title">{{ $title }}</h1>
        @if ($description)<p class="mt-1.5 max-w-2xl text-sm leading-6 text-ink-2">{{ $description }}</p>@endif
        {{ $meta ?? '' }}
    </div>
    @isset($actions)
        <div class="flex flex-wrap items-center gap-2">{{ $actions }}</div>
    @endisset
</header>
