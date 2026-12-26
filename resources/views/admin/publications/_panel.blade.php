@php $colors = ['published' => 'green', 'accepted' => 'blue', 'under_review' => 'yellow']; @endphp

<x-admin.panel :edit="route('admin.publications.edit', $publication)" :delete="route('admin.publications.destroy', $publication)" :public="route('publications.show', $publication)">
    <x-admin.badge :color="$colors[$publication->status] ?? 'gray'">{{ Str::headline($publication->status) }}</x-admin.badge>
    <x-admin.details :items="['Authors' => $publication->authors, 'Year' => $publication->year, 'Type' => Str::headline($publication->type), 'Journal' => $publication->journal, 'Venue' => $publication->venue ?: $publication->conference,
        'Volume' => $publication->volume, 'Issue' => $publication->issue, 'Pages' => $publication->pages, 'Link' => $publication->link_url, 'PDF' => $publication->file_url, 'Keywords' => $publication->keywords]" />
    <x-admin.text title="Abstract" :value="$publication->abstract" />
    <x-admin.text title="Description" :value="$publication->description" />
    <x-admin.names title="Tags" :items="$publication->tags" />
</x-admin.panel>
