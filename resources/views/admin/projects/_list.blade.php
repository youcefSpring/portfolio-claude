@php $colors = ['active' => 'green', 'featured' => 'yellow', 'archived' => 'gray']; @endphp

<x-admin.status-tabs :tabs="['' => 'All', 'active' => 'Active', 'featured' => 'Featured', 'archived' => 'Archived']" :counts="$counts" :index="route('admin.projects.index')" />

<x-admin.list :items="$projects" noun="project" icon="fa-project-diagram" :index="route('admin.projects.index')" :create="route('admin.projects.create')" empty="Projects are the first thing visitors see in Engineer mode.">
    @foreach($projects as $project)
        <x-admin.row :view="route('admin.projects.show', $project)" :edit="route('admin.projects.edit', $project)" :delete="route('admin.projects.destroy', $project)"
                     :title="$project->title" :subtitle="$project->skills->pluck('name')->join(', ') ?: $project->technologies_used">
            <x-slot:media>
                @if(! empty($project->images[0]))<img src="{{ asset($project->images[0]) }}" alt="" loading="lazy" class="shrink-0 w-14 h-10 rounded-lg object-cover border border-gray-200">
                @else<span class="shrink-0 w-14 h-10 rounded-lg bg-gray-100 text-gray-400 flex items-center justify-center"><i class="fas fa-image"></i></span>@endif
            </x-slot:media>
            <x-admin.badge :color="$colors[$project->status] ?? 'gray'">{{ ucfirst($project->status) }}</x-admin.badge>
        </x-admin.row>
    @endforeach
</x-admin.list>
