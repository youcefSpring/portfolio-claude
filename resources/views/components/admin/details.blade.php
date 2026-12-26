{{-- Label/value pairs; empty values are left out --}}
@props(['items'])

<dl class="grid grid-cols-2 gap-4 text-sm">
    @foreach(array_filter($items, 'filled') as $label => $value)
        <div class="{{ mb_strlen((string) $value) > 34 ? 'col-span-2' : '' }}">
            <dt class="text-gray-500 mb-1">{{ $label }}</dt>
            <dd class="text-gray-900 break-words">
                @if(Str::startsWith($value, ['http://', 'https://']))<a href="{{ $value }}" target="_blank" rel="noopener" class="text-blue-600 hover:underline break-all">{{ $value }}</a>@else{{ $value }}@endif
            </dd>
        </div>
    @endforeach
</dl>
