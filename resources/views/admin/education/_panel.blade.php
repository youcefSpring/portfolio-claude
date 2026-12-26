<x-admin.panel :edit="route('admin.education.edit', $education)" :delete="route('admin.education.destroy', $education)">
    <x-admin.details :items="['Field of study' => $education->field_of_study, 'Institution' => $education->institution, 'Location' => $education->location, 'Grade' => $education->grade,
        'Started' => $education->start_date?->format('F Y'), 'Ended' => $education->is_current ? 'Present' : $education->end_date?->format('F Y')]" />
    <x-admin.text title="Description" :value="$education->description" />
</x-admin.panel>
