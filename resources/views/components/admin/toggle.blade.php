{{-- A yes/no setting. The hidden 0 makes "off" reach the server. --}}
@props(['name', 'label', 'checked' => false, 'hint' => null])

<div data-field>
    <input type="hidden" name="{{ $name }}" value="0">
    <label class="flex items-start gap-3 p-4 bg-gray-50 border border-gray-200 rounded-lg cursor-pointer">
        <input type="checkbox" name="{{ $name }}" value="1" @checked($checked) {{ $attributes->class('mt-0.5 h-4 w-4 rounded border-gray-300 text-blue-600') }}>
        <span>
            <span class="block text-sm font-medium text-gray-900">{{ $label }}</span>
            @if($hint)<span class="block text-xs text-gray-500 mt-0.5">{{ $hint }}</span>@endif
        </span>
    </label>
</div>
