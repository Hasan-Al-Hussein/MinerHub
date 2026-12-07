@props(['user', 'size' => 'size-8', 'text' => 'text-xs'])
@if ($user->avatar_path)
    <img src="{{ route('profile.avatar.show', ['v' => substr(md5($user->avatar_path), 0, 8)]) }}" alt="Profile picture of {{ $user->name }}"
         {{ $attributes->merge(['class' => "$size shrink-0 rounded-full object-cover ring-1 ring-black/10"]) }}>
@else
    <span {{ $attributes->merge(['class' => "$size $text inline-grid shrink-0 place-items-center rounded-full bg-brand-100 font-semibold text-brand-800 ring-1 ring-brand-200/70"]) }}
          aria-hidden="true">{{ $user->initials() }}</span>
@endif
