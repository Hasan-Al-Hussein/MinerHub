@props(['text', 'label' => 'More information'])
@php($tipId = 'tip-'.\Illuminate\Support\Str::random(8))
<span class="tip-wrap">
    <button type="button" class="tip-trigger" aria-label="{{ $label }}" aria-describedby="{{ $tipId }}">
        <x-icon name="info" class="size-3.5" />
    </button>
    <span role="tooltip" id="{{ $tipId }}" class="tip">{{ $text }}</span>
</span>
