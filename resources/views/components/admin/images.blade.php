{{-- Upload field with previews. current = [value => url]; ticked ones are sent in $remove. --}}
@props(['name', 'label', 'current' => [], 'remove', 'multiple' => false, 'accept' => 'image/*', 'hint' => null])

<div data-field>
    <label for="field-{{ $name }}" class="block text-sm font-medium text-gray-700 mb-2">{{ $label }} <span class="font-normal text-gray-500">(optional)</span></label>
    @if($current)
        <div class="flex flex-wrap gap-3 mb-3">
            @foreach($current as $value => $url)
                <label class="block w-28 text-xs text-gray-600 cursor-pointer">
                    <img src="{{ $url }}" alt="Current picture {{ $loop->iteration }}" class="w-28 h-20 object-contain bg-gray-50 rounded-lg border border-gray-200 mb-1.5">
                    <input type="checkbox" name="{{ $remove }}{{ $multiple ? '[]' : '' }}" value="{{ $multiple ? $value : 1 }}" class="rounded border-gray-300 mr-1">Remove
                </label>
            @endforeach
        </div>
    @endif
    <input type="file" id="field-{{ $name }}" name="{{ $name }}{{ $multiple ? '[]' : '' }}" accept="{{ $accept }}" @if($multiple) multiple @endif data-preview
           class="w-full text-sm text-gray-600 border border-gray-300 rounded-lg file:mr-3 file:px-4 file:py-2 file:border-0 file:bg-gray-100 file:text-gray-700 file:font-medium">
    @if($hint)<p class="mt-1 text-xs text-gray-500">{{ $hint }}</p>@endif
    <div data-previews class="flex flex-wrap gap-2 mt-2"></div>
</div>
