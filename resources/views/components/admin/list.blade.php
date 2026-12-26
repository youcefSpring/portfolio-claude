{{--
    The list card: rows, paging and the empty state.
    items: a collection or paginator. noun: singular name of an item.
    Slot "bulk" adds select-all and a bar shown while rows are ticked.
--}}
@props(['items', 'noun', 'icon', 'index', 'create' => null, 'empty' => '', 'bulk' => null])

@php $paged = $items instanceof \Illuminate\Contracts\Pagination\LengthAwarePaginator; @endphp

@if($items->count())
    <p class="mb-3 text-sm text-gray-600">{{ $paged ? $items->total() : $items->count() }} {{ Str::plural($noun, $paged ? $items->total() : $items->count()) }}</p>
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
        @if($bulk)
            <div class="flex flex-wrap items-center gap-x-6 gap-y-3 px-4 lg:px-6 py-3 border-b border-gray-100 text-sm text-gray-600">
                <label class="inline-flex items-center gap-2 cursor-pointer"><input type="checkbox" data-crud-check-all class="rounded border-gray-300">Select all on this page</label>
                <div data-crud-bulk class="hidden flex flex-wrap items-center gap-3">
                    <span class="font-medium text-gray-900"><span data-count>0</span> selected</span>
                    {{ $bulk }}
                </div>
            </div>
        @endif
        <ul class="divide-y divide-gray-100">{{ $slot }}</ul>
    </div>
    @if($paged && $items->hasPages())
        <div class="mt-6">{{ $items->links() }}</div>
    @endif
@else
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-12 text-center">
        <i class="fas {{ $icon }} text-3xl text-gray-300 mb-4"></i>
        @if(collect(request()->query())->except(['open', 'page'])->filter()->isNotEmpty())
            <h3 class="text-lg font-medium text-gray-900 mb-1">No matching {{ Str::plural($noun) }}</h3>
            <a href="{{ $index }}" data-crud-filter class="text-sm font-medium text-blue-600 hover:text-blue-700">Clear filters</a>
        @else
            <h3 class="text-lg font-medium text-gray-900 mb-1">No {{ Str::plural($noun) }} yet</h3>
            <p class="text-gray-600 text-sm">{{ $empty }}</p>
            @if($create)<div class="mt-5 text-sm"><x-admin.add :url="$create">Add {{ $noun }}</x-admin.add></div>@endif
        @endif
    </div>
@endif
