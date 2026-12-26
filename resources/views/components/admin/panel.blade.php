{{-- Contents of the side panel: details above, actions below --}}
@props(['edit' => null, 'delete' => null, 'confirm' => 'Delete this item? This cannot be undone.', 'public' => null, 'actions' => null])

<div class="flex-1 overflow-y-auto px-6 py-5 space-y-6">{{ $slot }}</div>

<div class="flex flex-wrap gap-2 px-6 py-4 border-t border-gray-100 shrink-0 text-sm font-medium">
    @if($edit)
        <a href="{{ $edit }}" data-crud-form class="inline-flex items-center px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700"><i class="fas fa-pen mr-2"></i>Edit</a>
    @endif
    {{ $actions }}
    @if($public)
        <a href="{{ $public }}" target="_blank" rel="noopener" class="inline-flex items-center px-4 py-2 text-gray-700 border border-gray-300 rounded-lg hover:bg-gray-50"><i class="fas fa-arrow-up-right-from-square mr-2"></i>View on site</a>
    @endif
    @if($delete)
        <button type="button" data-crud-delete data-url="{{ $delete }}" data-confirm="{{ $confirm }}" class="inline-flex items-center px-4 py-2 text-red-700 rounded-lg hover:bg-red-50 ml-auto"><i class="fas fa-trash mr-2"></i>Delete</button>
    @endif
</div>
