<x-admin.panel :edit="route('admin.skills.edit', $skill)" :delete="route('admin.skills.destroy', $skill)">
    <div class="flex items-center gap-4">
        @include('admin.skills._logo')
        <x-admin.badge :color="$skill->is_featured ? 'yellow' : 'gray'">{{ $skill->is_featured ? 'Featured on the homepage' : 'Not on the homepage' }}</x-admin.badge>
    </div>
    <x-admin.text title="Description" :value="$skill->description" />
    @if($skill->projects->count())
        <section>
            <h3 class="text-sm font-semibold text-gray-900 mb-2">Used in projects</h3>
            <ul class="border border-gray-100 rounded-lg divide-y divide-gray-100">
                @foreach($skill->projects as $project)<li><a href="{{ route('admin.projects.show', $project) }}" class="block px-4 py-2.5 text-sm text-gray-700 hover:bg-gray-50 hover:text-blue-600">{{ $project->title }}</a></li>@endforeach
            </ul>
        </section>
    @endif
</x-admin.panel>
