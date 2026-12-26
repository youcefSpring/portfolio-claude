@props(['user'])

@if($user->avatar_url)
    <img src="{{ $user->avatar_url }}" alt="" {{ $attributes->class('rounded-full object-cover shrink-0') }}>
@else
    <span aria-hidden="true" {{ $attributes->class('rounded-full shrink-0 inline-flex items-center justify-center bg-blue-600 text-white text-xs font-semibold') }}>{{ $user->initials }}</span>
@endif
