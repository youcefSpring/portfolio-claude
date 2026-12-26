{{-- A select in the filter bar; the first option means "no filter" --}}
@props(['name', 'label', 'all', 'options'])

<select name="{{ $name }}" aria-label="{{ $label }}" class="sm:max-w-64 px-3 py-2 bg-white border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
    <option value="">{{ $all }}</option>
    @foreach($options as $key => $text)
        <option value="{{ $key }}" @selected((string) request($name) === (string) $key)>{{ $text }}</option>
    @endforeach
</select>
