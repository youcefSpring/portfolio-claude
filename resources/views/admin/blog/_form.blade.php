<x-admin.crud-form :action="$blog->exists ? route('admin.blog.update', $blog) : route('admin.blog.store')"
                   :method="$blog->exists ? 'PUT' : 'POST'"
                   :submit="$blog->exists ? 'Save changes' : 'Create post'">
    <section data-tab="Article" class="space-y-5">
        <x-admin.field name="title" label="Title" :value="$blog->title" required autofocus maxlength="255" />
        <x-admin.field name="content" label="Text" :value="$blog->content" rows="16" required class="font-mono text-sm" hint="Markdown works: ## Heading, **bold**, - list, [link](https://…), ```code```. At least 100 characters." />
    </section>
    <section data-tab="Publishing" class="space-y-5">
        <div class="grid sm:grid-cols-2 gap-5">
            <x-admin.field name="status" label="Status" :value="$blog->status ?? 'draft'" required :options="['draft' => 'Draft: only you see it', 'published' => 'Published', 'archived' => 'Archived: hidden']" />
            <x-admin.field type="datetime-local" name="published_at" label="Publish date" :value="$blog->published_at?->format('Y-m-d\TH:i')" hint="Empty means now. A future date schedules it." />
        </div>
        <x-admin.field name="slug" label="Slug" :value="$blog->slug" hint="Used in the post’s address. Leave empty to create it from the title." />
    </section>
    <section data-tab="Picture and tags" class="space-y-5">
        <x-admin.images name="featured_image" label="Picture" remove="remove_featured_image" :current="$blog->featured_image_url ? [$blog->featured_image_url] : []" accept="image/jpeg,image/png,image/webp" hint="JPG, PNG or WEBP, up to 5 MB." />
        <x-admin.chips name="tag_ids" label="Tags" :items="$tags" :selected="$blog->tags->modelKeys()" empty="Add tags on the Tags page first." />
    </section>
</x-admin.crud-form>
