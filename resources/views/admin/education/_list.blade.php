<x-admin.list :items="$entries" noun="degree" icon="fa-graduation-cap" :index="route('admin.education.index')" :create="route('admin.education.create')" empty="What you add here appears on your public site.">
    @foreach($entries as $education)
        <x-admin.row :view="route('admin.education.show', $education)" :edit="route('admin.education.edit', $education)" :delete="route('admin.education.destroy', $education)"
                     :title="$education->degree" :subtitle="collect([$education->field_of_study, $education->institution, $education->location])->filter()->join(', ')">
            @if($education->is_current)<x-admin.badge color="green">Current</x-admin.badge>@endif
            <span class="text-sm text-gray-500 tabular-nums">{{ $education->start_date?->format('M Y') }} – {{ $education->is_current ? 'Present' : $education->end_date?->format('M Y') }}</span>
        </x-admin.row>
    @endforeach
</x-admin.list>
