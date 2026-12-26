<x-admin.list :items="$courses" noun="course" icon="fa-book" :index="route('admin.courses.index')" :create="route('admin.courses.create')" empty="Courses are the first thing visitors see in Teacher mode.">
    @foreach($courses as $course)
        <x-admin.row :view="route('admin.courses.show', $course)" :edit="route('admin.courses.edit', $course)" :delete="route('admin.courses.destroy', $course)"
                     :title="$course->title" :subtitle="Str::limit((string) $course->description, 90)">
            <x-slot:media>
                @if($course->image)<img src="{{ $course->image_url }}" alt="" loading="lazy" class="shrink-0 w-14 h-10 rounded-lg object-cover border border-gray-200">
                @else<span class="shrink-0 w-14 h-10 rounded-lg bg-gray-100 text-gray-400 flex items-center justify-center"><i class="fas fa-book"></i></span>@endif
            </x-slot:media>
            <x-admin.badge>{{ ucfirst($course->status) }}</x-admin.badge>
            <x-admin.badge :color="$course->is_published ? 'green' : 'gray'">{{ $course->is_published ? 'On the site' : 'Hidden' }}</x-admin.badge>
        </x-admin.row>
    @endforeach
</x-admin.list>
