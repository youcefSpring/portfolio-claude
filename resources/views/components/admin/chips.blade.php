{{-- Pick any number of tags or skills. The empty hidden value lets the last one be removed. --}}
@props(['name', 'label', 'items', 'selected' => [], 'empty' => 'None yet.'])

<fieldset data-field>
    <legend class="text-sm font-medium text-gray-700 mb-2">{{ $label }} <span class="font-normal text-gray-500">(optional)</span></legend>
    <input type="hidden" name="{{ $name }}" value="">
    @if($items->count())
        <div class="flex flex-wrap gap-2 max-h-56 overflow-y-auto">
            @foreach($items as $item)
                <label class="cursor-pointer">
                    <input type="checkbox" name="{{ $name }}[]" value="{{ $item->id }}" @checked(collect($selected)->contains($item->id)) class="peer sr-only">
                    <span class="block px-3 py-1.5 text-sm rounded-full border border-gray-300 text-gray-700 hover:border-gray-400 peer-checked:bg-blue-600 peer-checked:border-blue-600 peer-checked:text-white peer-focus-visible:ring-2 peer-focus-visible:ring-blue-500 peer-focus-visible:ring-offset-2">{{ $item->name }}</span>
                </label>
            @endforeach
        </div>
    @else
        <p class="text-sm text-gray-500">{{ $empty }}</p>
    @endif
</fieldset>
