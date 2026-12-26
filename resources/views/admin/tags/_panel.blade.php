@php
    $groups = [
        ['Projects', 'fa-project-diagram', $tag->projects, 'admin.projects.show'],
        ['Blog posts', 'fa-blog', $tag->blogPosts, 'admin.blog.show'],
        ['Publications', 'fa-file-alt', $tag->publications, 'admin.publications.show'],
    ];
    $uses = collect($groups)->sum(fn ($group) => $group[2]->count());
@endphp

<div class="flex-1 overflow-y-auto px-6 py-5 space-y-6">
    <dl class="grid grid-cols-2 gap-4 text-sm">
        <div>
            <dt class="text-gray-500 mb-1">Slug</dt>
            <dd class="font-mono text-gray-900 break-all">{{ $tag->slug }}</dd>
        </div>
        <div>
            <dt class="text-gray-500 mb-1">Created</dt>
            <dd class="text-gray-900">{{ $tag->created_at?->format('M j, Y') ?? 'Unknown' }}</dd>
        </div>
    </dl>

    @if($uses)
        @foreach($groups as [$label, $icon, $items, $route])
            @if($items->count())
                <section>
                    <h3 class="text-sm font-semibold text-gray-900 mb-2"><i class="fas {{ $icon }} text-gray-400 mr-2"></i>{{ $label }} ({{ $items->count() }})</h3>
                    <ul class="border border-gray-100 rounded-lg divide-y divide-gray-100">
                        @foreach($items as $item)
                            <li><a href="{{ route($route, $item) }}" class="block px-4 py-2.5 text-sm text-gray-700 hover:bg-gray-50 hover:text-blue-600">{{ $item->title }}</a></li>
                        @endforeach
                    </ul>
                </section>
            @endif
        @endforeach
        <p class="text-sm text-gray-500">To delete this tag, first remove it from the {{ Str::plural('item', $uses) }} above.</p>
    @else
        <p class="text-sm text-gray-600">Nothing uses this tag yet. You can attach it when editing a project, blog post or publication.</p>
    @endif
</div>

<div class="flex gap-3 px-6 py-4 border-t border-gray-100 shrink-0">
    <a href="{{ route('admin.tags.edit', $tag) }}" data-crud-form class="inline-flex items-center px-4 py-2 bg-blue-600 text-white text-sm font-medium rounded-lg hover:bg-blue-700">
        <i class="fas fa-pen mr-2"></i>Edit
    </a>
    @unless($uses)
        <button type="button" data-crud-delete data-url="{{ route('admin.tags.destroy', $tag) }}" data-confirm="Delete the tag “{{ $tag->name }}”?"
                class="inline-flex items-center px-4 py-2 text-sm font-medium text-red-700 rounded-lg hover:bg-red-50">
            <i class="fas fa-trash mr-2"></i>Delete
        </button>
    @endunless
</div>
