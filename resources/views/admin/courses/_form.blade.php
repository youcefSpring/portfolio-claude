<x-admin.crud-form :action="$course->exists ? route('admin.courses.update', $course) : route('admin.courses.store')"
                   :method="$course->exists ? 'PUT' : 'POST'"
                   :submit="$course->exists ? 'Save changes' : 'Create course'">
    <section data-tab="Course" class="space-y-5">
        <x-admin.field name="title" label="Title" :value="$course->title" required autofocus maxlength="255" />
        <x-admin.field name="description" label="Description" :value="$course->description" rows="7" maxlength="5000" />
        <x-admin.field type="url" name="link" label="Course link" :value="$course->link" placeholder="https://" hint="Where students follow the course, such as a playlist or a classroom." />
    </section>
    <section data-tab="Picture and visibility" class="space-y-5">
        <x-admin.toggle name="is_published" label="Show on the public site" :checked="$course->exists ? $course->is_published : true" />
        <x-admin.field name="status" label="Status" :value="$course->status ?? 'active'" required :options="['active' => 'Active', 'archived' => 'Archived']" />
        <x-admin.images name="image" label="Picture" remove="remove_image" :current="$course->image ? [$course->image_url] : []" hint="Up to 5 MB." />
        <x-admin.field name="slug" label="Slug" :value="$course->slug" hint="Used in the course’s address. Leave empty to create it from the title." />
    </section>
</x-admin.crud-form>
