<x-admin.crud-form :action="$project->exists ? route('admin.projects.update', $project) : route('admin.projects.store')"
                   :method="$project->exists ? 'PUT' : 'POST'"
                   :submit="$project->exists ? 'Save changes' : 'Create project'">
    <section data-tab="Project" class="space-y-5">
        <x-admin.field name="title" label="Title" :value="$project->title" required autofocus maxlength="255" />
        <x-admin.field name="description" label="Description" :value="$project->description" rows="8" required maxlength="10000" hint="The problem, what you built, and the result." />
        <x-admin.field name="status" label="Status" :value="$project->status ?? 'active'" required :options="['active' => 'Active: shown on the site', 'featured' => 'Featured: shown first', 'archived' => 'Archived: hidden']" />
    </section>
    <section data-tab="Pictures" class="space-y-5">
        <x-admin.images name="images" label="Pictures" remove="remove_images" multiple :current="collect($project->images)->mapWithKeys(fn ($image) => [$image => asset($image)])->all()" hint="The first picture is the cover. New ones are added after the current ones. Up to 10 at a time, 5 MB each." />
    </section>
    <section data-tab="Links and date" class="space-y-5">
        <x-admin.field type="url" name="live_demo_url" label="Live demo" :value="$project->live_demo_url" placeholder="https://" />
        <x-admin.field type="url" name="source_code_url" label="Source code" :value="$project->source_code_url" placeholder="https://" />
        <x-admin.field type="date" name="date_completed" label="Completed on" :value="$project->date_completed?->format('Y-m-d')" />
        <x-admin.field name="slug" label="Slug" :value="$project->slug" hint="Leave empty to create it from the title." />
    </section>
    <section data-tab="Skills and tags" class="space-y-5">
        <x-admin.chips name="skill_ids" label="Skills" :items="$skills" :selected="$project->skills->modelKeys()" empty="Add skills on the Skills page first." />
        <x-admin.field name="technologies_used" label="Other technologies" :value="$project->technologies_used" maxlength="500" hint="Separate with commas. Shown on the site when no skill is picked." />
        <x-admin.chips name="tag_ids" label="Tags" :items="$tags" :selected="$project->tags->modelKeys()" empty="Add tags on the Tags page first." />
    </section>
</x-admin.crud-form>
