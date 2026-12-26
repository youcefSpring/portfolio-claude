@if($totalCount)
    <div class="flex flex-wrap items-center justify-between gap-3 mb-3 text-sm text-gray-600">
        <p>{{ $tags->total() }} of {{ $totalCount }} {{ Str::plural('tag', $totalCount) }}</p>
        @if($unusedCount)
            <button type="button" data-crud-delete data-url="{{ route('admin.tags.bulk-delete-unused') }}"
                    data-confirm="Delete {{ $unusedCount }} unused {{ Str::plural('tag', $unusedCount) }}? This cannot be undone."
                    class="font-medium text-red-600 hover:text-red-700">
                Delete {{ $unusedCount }} unused
            </button>
        @endif
    </div>
@endif

@if($tags->count())
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
        <ul class="divide-y divide-gray-100">
            @foreach($tags as $tag)
                @php $uses = $tag->projects_count + $tag->blog_posts_count + $tag->publications_count; @endphp
                <li data-crud-row class="flex items-center gap-4 px-4 lg:px-6 py-3 hover:bg-gray-50 cursor-pointer transition-colors">
                    <div class="flex-1 min-w-0">
                        <a href="{{ route('admin.tags.show', $tag) }}" data-crud-panel class="block font-medium text-gray-900 hover:text-blue-600 truncate">{{ $tag->name }}</a>
                        <span class="block text-xs text-gray-500 font-mono truncate">{{ $tag->slug }}</span>
                    </div>

                    <span class="shrink-0 px-2.5 py-1 rounded-full text-xs font-medium {{ $uses ? 'bg-blue-50 text-blue-700' : 'bg-gray-100 text-gray-500' }}">
                        {{ $uses ? $uses . ' ' . Str::plural('item', $uses) : 'Unused' }}
                    </span>

                    <div class="flex items-center justify-end shrink-0 w-20">
                        <a href="{{ route('admin.tags.edit', $tag) }}" data-crud-form aria-label="Edit {{ $tag->name }}" title="Edit"
                           class="w-9 h-9 flex items-center justify-center rounded-lg text-gray-500 hover:text-blue-600 hover:bg-blue-50"><i class="fas fa-pen text-sm"></i></a>
                        @unless($uses)
                            <button type="button" data-crud-delete data-url="{{ route('admin.tags.destroy', $tag) }}"
                                    data-confirm="Delete the tag “{{ $tag->name }}”?" aria-label="Delete {{ $tag->name }}" title="Delete"
                                    class="w-9 h-9 flex items-center justify-center rounded-lg text-gray-500 hover:text-red-600 hover:bg-red-50"><i class="fas fa-trash text-sm"></i></button>
                        @endunless
                    </div>
                </li>
            @endforeach
        </ul>
    </div>

    @if($tags->hasPages())
        <div class="mt-6">{{ $tags->links() }}</div>
    @endif
@else
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-12 text-center">
        <i class="fas fa-tags text-3xl text-gray-300 mb-4"></i>
        @if($totalCount)
            <h3 class="text-lg font-medium text-gray-900 mb-1">No matching tags</h3>
            <a href="{{ route('admin.tags.index') }}" data-crud-filter class="text-sm font-medium text-blue-600 hover:text-blue-700">Clear filters</a>
        @else
            <h3 class="text-lg font-medium text-gray-900 mb-1">No tags yet</h3>
            <p class="text-gray-600 text-sm mb-5">Add a topic, then attach it to projects, posts and publications.</p>
            <a href="{{ route('admin.tags.create') }}" data-crud-form class="inline-flex items-center px-4 py-2 bg-blue-600 text-white text-sm font-medium rounded-lg hover:bg-blue-700">
                <i class="fas fa-plus mr-2"></i>Add your first tag
            </a>
        @endif
    </div>
@endif
