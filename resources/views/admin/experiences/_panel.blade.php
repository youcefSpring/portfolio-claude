<x-admin.panel :edit="route('admin.experiences.edit', $experience)" :delete="route('admin.experiences.destroy', $experience)">
    <x-admin.details :items="['Company' => $experience->company, 'Location' => $experience->location, 'Type' => Str::ucfirst((string) $experience->employment_type),
        'Started' => $experience->start_date?->format('F Y'), 'Ended' => $experience->is_current ? 'Present' : $experience->end_date?->format('F Y')]" />
    <x-admin.text title="Description" :value="$experience->description" />
</x-admin.panel>
