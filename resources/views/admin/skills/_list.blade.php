<x-admin.list :items="$skills" noun="skill" icon="fa-star" :index="route('admin.skills.index')" :create="route('admin.skills.create')" empty="Add the languages, frameworks and tools you work with.">
    @foreach($skills as $skill)
        <x-admin.row :view="route('admin.skills.show', $skill)" :edit="route('admin.skills.edit', $skill)" :delete="route('admin.skills.destroy', $skill)" :title="$skill->name">
            <x-slot:media>@include('admin.skills._logo')</x-slot:media>
            @if($skill->is_featured)<x-admin.badge color="yellow">Featured</x-admin.badge>@endif
        </x-admin.row>
    @endforeach
</x-admin.list>
