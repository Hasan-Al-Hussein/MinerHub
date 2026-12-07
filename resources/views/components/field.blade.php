@props(['name', 'label', 'type' => 'text', 'hint' => null, 'tip' => null, 'bag' => 'default', 'value' => null])
@php($error = $errors->getBag($bag)->first($name))
@php($describedBy = $error ? "{$name}-error" : ($hint ? "{$name}-hint" : null))
<div>
    <div class="mb-1.5 flex items-center gap-1.5">
        <label for="{{ $name }}" class="label">{{ $label }}</label>
        @if ($tip)<x-tooltip :text="$tip" :label="'About '.strtolower($label)" />@endif
    </div>
    <input id="{{ $name }}" name="{{ $name }}" type="{{ $type }}"
           @if ($type !== 'password' && $type !== 'file') value="{{ old($name, $value) }}" @endif
           @if ($error) aria-invalid="true" @endif
           @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif
           {{ $attributes->class(['input', 'input-invalid' => $error]) }}>
    {{ $slot }}
    @if ($error)
        <p id="{{ $name }}-error" class="field-error"><x-icon name="alert" class="mt-px size-3.5" />{{ $error }}</p>
    @elseif ($hint)
        <p id="{{ $name }}-hint" class="hint">{{ $hint }}</p>
    @endif
</div>
