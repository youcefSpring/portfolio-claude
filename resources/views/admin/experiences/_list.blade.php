<x-admin.list :items="$entries" noun="position" icon="fa-timeline" :index="route('admin.experiences.index')" :create="route('admin.experiences.create')" empty="What you add here appears on your public site.">
    @foreach($entries as $experience)
        <x-admin.row :view="route('admin.experiences.show', $experience)" :edit="route('admin.experiences.edit', $experience)" :delete="route('admin.experiences.destroy', $experience)"
                     :title="$experience->position" :subtitle="collect([$experience->company, $experience->location])->filter()->join(', ')">
            @if($experience->is_current)<x-admin.badge color="green">Current</x-admin.badge>@endif
            <span class="text-sm text-gray-500 tabular-nums">{{ $experience->start_date?->format('M Y') }} – {{ $experience->is_current ? 'Present' : $experience->end_date?->format('M Y') }}</span>
        </x-admin.row>
    @endforeach
</x-admin.list>
