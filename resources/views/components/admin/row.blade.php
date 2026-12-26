{{-- One list row. The slot holds badges; "media" goes before the title. --}}
@props(['view', 'title', 'subtitle' => null, 'edit' => null, 'delete' => null, 'confirm' => null, 'check' => null, 'strong' => false, 'media' => null])

<li data-crud-row class="flex items-center gap-3 sm:gap-4 px-4 lg:px-6 py-3 hover:bg-gray-50 cursor-pointer transition-colors">
    @if($check)
        <label class="p-2 -m-2 cursor-pointer"><input type="checkbox" data-crud-check value="{{ $check }}" aria-label="Select {{ $title }}" class="rounded border-gray-300"></label>
    @endif
    {{ $media }}
    <div class="flex-1 min-w-0 flex flex-col sm:flex-row sm:items-center gap-1.5 sm:gap-4">
        <div class="flex-1 min-w-0">
            <a href="{{ $view }}" data-crud-panel class="block text-gray-900 hover:text-blue-600 truncate {{ $strong ? 'font-bold' : 'font-medium' }}">{{ $title }}</a>
            @if($subtitle)<span class="block text-sm text-gray-500 truncate">{{ $subtitle }}</span>@endif
        </div>
        @if($slot->isNotEmpty())<div class="flex flex-wrap items-center gap-2 shrink-0">{{ $slot }}</div>@endif
    </div>
    <div class="flex items-center justify-end shrink-0">
        @if($edit)
            <a href="{{ $edit }}" data-crud-form aria-label="Edit {{ $title }}" title="Edit" class="w-9 h-9 flex items-center justify-center rounded-lg text-gray-500 hover:text-blue-600 hover:bg-blue-50"><i class="fas fa-pen text-sm"></i></a>
        @endif
        @if($delete)
            <button type="button" data-crud-delete data-url="{{ $delete }}" data-confirm="{{ $confirm ?? "Delete “{$title}”? This cannot be undone." }}" aria-label="Delete {{ $title }}" title="Delete" class="w-9 h-9 flex items-center justify-center rounded-lg text-gray-500 hover:text-red-600 hover:bg-red-50"><i class="fas fa-trash text-sm"></i></button>
        @endif
    </div>
</li>
