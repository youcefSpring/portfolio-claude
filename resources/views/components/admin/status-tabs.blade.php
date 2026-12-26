{{-- Filter links with counts, placed above a list. tabs and counts are keyed by status; '' = all. --}}
@props(['tabs', 'counts', 'index'])

<nav aria-label="Filter by status" class="flex gap-1 mb-4 overflow-x-auto">
    @foreach($tabs as $key => $label)
        @php $active = (string) request('status') === (string) $key; @endphp
        <a href="{{ $index }}?{{ Arr::query(array_filter(['status' => $key] + request()->except(['page', 'open', 'status']))) }}" data-crud-filter @if($active) aria-current="true" @endif
           class="inline-flex items-center px-3 py-1.5 rounded-full text-sm font-medium whitespace-nowrap {{ $active ? 'bg-slate-800 text-white' : 'text-gray-600 hover:bg-gray-200' }}">{{ $label }}<span class="ml-2 text-xs {{ $active ? 'text-slate-300' : 'text-gray-500' }}">{{ $counts[$key] ?? 0 }}</span></a>
    @endforeach
</nav>
