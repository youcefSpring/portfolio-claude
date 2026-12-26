{{--
    One page per CRUD: filters + list, with a modal for forms and a side panel
    for details. Behaviour lives in public/js/admin-crud.js.

    <x-admin.crud :url="route('admin.tags.index')" title="Tags" subtitle="...">
        <x-slot:actions>buttons</x-slot:actions>
        <x-slot:filters>inputs</x-slot:filters>
        @include('admin.tags._list')
    </x-admin.crud>

    Set wide for long forms, widePanel for details that need room (a CV).
--}}
@props(['url', 'title', 'subtitle' => null, 'wide' => false, 'widePanel' => false, 'actions' => null, 'filters' => null])

<div data-crud="{{ $url }}">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
        <div>
            <h2 class="text-2xl lg:text-3xl font-bold text-gray-900">{{ $title }}</h2>
            @if($subtitle)
                <p class="text-gray-600 mt-1">{{ $subtitle }}</p>
            @endif
        </div>
        <div class="flex flex-wrap gap-3">{{ $actions }}</div>
    </div>

    @if($filters)
        <form method="GET" action="{{ $url }}" data-crud-filters role="search" class="flex flex-col sm:flex-row gap-3 mb-6">
            {{ $filters }}
            <noscript><button class="px-4 py-2 bg-gray-100 rounded-lg">Search</button></noscript>
        </form>
    @endif

    <div data-crud-list class="transition-opacity" aria-live="polite">{{ $slot }}</div>
</div>

<dialog id="crud-modal" class="crud-dialog w-[calc(100%-2rem)] {{ $wide ? 'max-w-4xl' : 'max-w-lg' }} m-auto rounded-2xl shadow-2xl bg-white" aria-labelledby="crud-modal-title">
    <div class="flex flex-col max-h-[calc(100dvh-2rem)]">
        <div class="flex items-center justify-between px-6 py-4 border-b border-gray-100 shrink-0">
            <h2 id="crud-modal-title" data-title class="text-lg font-semibold text-gray-900"></h2>
            <button type="button" data-close class="p-2 -mr-2 text-gray-400 hover:text-gray-700 rounded-lg hover:bg-gray-100" aria-label="Close"><i class="fas fa-times"></i></button>
        </div>
        <div data-body class="flex flex-col min-h-0"></div>
    </div>
</dialog>

<dialog id="crud-panel" class="crud-dialog crud-panel w-full {{ $widePanel ? 'max-w-3xl' : 'max-w-lg' }} h-dvh max-h-none ml-auto mr-0 my-0 shadow-2xl bg-white" aria-labelledby="crud-panel-title">
    <div class="flex flex-col h-full">
        <div class="flex items-center justify-between gap-4 px-6 py-4 border-b border-gray-100 shrink-0">
            <h2 id="crud-panel-title" data-title class="text-lg font-semibold text-gray-900 truncate flex-1"></h2>
            <div data-steps class="hidden flex items-center gap-1 text-xs text-gray-500">
                <span data-position class="mr-1 whitespace-nowrap"></span>
                <button type="button" data-step="-1" class="w-8 h-8 rounded-lg hover:bg-gray-100" aria-label="Previous" title="Previous (←)"><i class="fas fa-chevron-left"></i></button>
                <button type="button" data-step="1" class="w-8 h-8 rounded-lg hover:bg-gray-100" aria-label="Next" title="Next (→)"><i class="fas fa-chevron-right"></i></button>
            </div>
            <button type="button" data-close class="p-2 -mr-2 text-gray-400 hover:text-gray-700 rounded-lg hover:bg-gray-100" aria-label="Close"><i class="fas fa-times"></i></button>
        </div>
        <div data-body class="flex flex-col flex-1 min-h-0"></div>
    </div>
</dialog>
