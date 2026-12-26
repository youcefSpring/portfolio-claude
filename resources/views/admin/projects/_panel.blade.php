@php $colors = ['active' => 'green', 'featured' => 'yellow', 'archived' => 'gray']; @endphp

<x-admin.panel :edit="route('admin.projects.edit', $project)" :delete="route('admin.projects.destroy', $project)" :public="$project->status === 'archived' ? null : url('/#projects')">
    @if($project->images)
        <div class="grid grid-cols-2 gap-3">
            @foreach($project->images as $image)
                <a href="{{ asset($image) }}" target="_blank" class="{{ $loop->first ? 'col-span-2' : '' }}"><img src="{{ asset($image) }}" alt="Picture {{ $loop->iteration }}" class="w-full {{ $loop->first ? 'h-52' : 'h-28' }} object-cover rounded-lg border border-gray-200"></a>
            @endforeach
        </div>
    @endif
    <x-admin.badge :color="$colors[$project->status] ?? 'gray'">{{ ucfirst($project->status) }}</x-admin.badge>
    <x-admin.text title="Description" :value="$project->description" />
    <x-admin.details :items="['Completed' => $project->date_completed?->format('F Y'), 'Technologies' => $project->technologies_used, 'Live demo' => $project->live_demo_url, 'Source code' => $project->source_code_url]" />
    <x-admin.names title="Skills" :items="$project->skills" />
    <x-admin.names title="Tags" :items="$project->tags" />
</x-admin.panel>
