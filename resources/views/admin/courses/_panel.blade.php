<x-admin.panel :edit="route('admin.courses.edit', $course)" :delete="route('admin.courses.destroy', $course)" :public="$course->is_published ? route('courses.show', $course) : null">
    @if($course->image)<img src="{{ $course->image_url }}" alt="" class="w-full h-52 object-cover rounded-lg border border-gray-200">@endif
    <div class="flex gap-2">
        <x-admin.badge>{{ ucfirst($course->status) }}</x-admin.badge>
        <x-admin.badge :color="$course->is_published ? 'green' : 'gray'">{{ $course->is_published ? 'On the site' : 'Hidden from the site' }}</x-admin.badge>
    </div>
    <x-admin.text title="Description" :value="$course->description" />
    <x-admin.details :items="['Link' => $course->link, 'Slug' => $course->slug, 'Code' => $course->course_code, 'Level' => $course->level, 'Starts' => $course->start_date?->format('M j, Y'), 'Ends' => $course->end_date?->format('M j, Y')]" />
</x-admin.panel>
