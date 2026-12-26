@php $colors = ['published' => 'green', 'accepted' => 'blue', 'under_review' => 'yellow']; @endphp

<x-admin.list :items="$publications" noun="publication" icon="fa-file-alt" :index="route('admin.publications.index')" :create="route('admin.publications.create')" empty="Add a paper with its link or PDF.">
    @foreach($publications as $publication)
        <x-admin.row :view="route('admin.publications.show', $publication)" :edit="route('admin.publications.edit', $publication)" :delete="route('admin.publications.destroy', $publication)"
                     :title="$publication->title" :subtitle="collect([$publication->year, $publication->authors, $publication->journal ?: $publication->venue])->filter()->join(' · ')">
            @if($publication->hasFile())<i class="fas fa-file-pdf text-gray-400" title="PDF attached"></i>@endif
            <x-admin.badge :color="$colors[$publication->status] ?? 'gray'">{{ Str::headline($publication->status) }}</x-admin.badge>
        </x-admin.row>
    @endforeach
</x-admin.list>
