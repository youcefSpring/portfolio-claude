{{-- A labelled input. Give options for a select, rows for a textarea; other attributes go to the control. --}}
@props(['name', 'label', 'value' => null, 'type' => 'text', 'options' => null, 'rows' => null, 'hint' => null, 'required' => false, 'wrap' => ''])

@php $class = 'w-full px-3 py-2 bg-white border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 disabled:bg-gray-100'; @endphp

<div data-field class="{{ $wrap }}">
    <label for="field-{{ $name }}" class="block text-sm font-medium text-gray-700 mb-2">{{ $label }}@unless($required) <span class="font-normal text-gray-500">(optional)</span>@endunless</label>
    @if($options)
        <select id="field-{{ $name }}" name="{{ $name }}" {{ $attributes->class($class) }}>
            @foreach($options as $key => $text)
                <option value="{{ $key }}" @selected((string) $key === (string) $value)>{{ $text }}</option>
            @endforeach
        </select>
    @elseif($rows)
        <textarea id="field-{{ $name }}" name="{{ $name }}" rows="{{ $rows }}" @required($required) {{ $attributes->class($class) }}>{{ $value }}</textarea>
    @else
        <input type="{{ $type }}" id="field-{{ $name }}" name="{{ $name }}" value="{{ $value }}" @required($required) {{ $attributes->class($class) }}>
    @endif
    @if($hint)<p class="mt-1 text-xs text-gray-500">{{ $hint }}</p>@endif
</div>
