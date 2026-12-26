<x-admin.crud-form :action="$publication->exists ? route('admin.publications.update', $publication) : route('admin.publications.store')"
                   :method="$publication->exists ? 'PUT' : 'POST'"
                   :submit="$publication->exists ? 'Save changes' : 'Create publication'">
    <section data-tab="Publication" class="space-y-5">
        <x-admin.field name="title" label="Title" :value="$publication->title" required autofocus maxlength="500" />
        <x-admin.field name="authors" label="Authors" :value="$publication->authors" required maxlength="500" hint="As they appear on the paper." />
        <div class="grid sm:grid-cols-3 gap-5">
            <x-admin.field name="type" label="Type" :value="$publication->type ?? 'journal'" required :options="['journal' => 'Journal article', 'conference' => 'Conference paper', 'book' => 'Book', 'book_chapter' => 'Book chapter', 'thesis' => 'Thesis', 'report' => 'Report', 'preprint' => 'Preprint']" />
            <x-admin.field name="status" label="Status" :value="$publication->status ?? 'published'" required :options="['published' => 'Published', 'accepted' => 'Accepted', 'under_review' => 'Under review', 'in_preparation' => 'In preparation']" />
            <x-admin.field type="number" name="year" label="Year" :value="$publication->year ?? date('Y')" required min="1900" :max="date('Y') + 5" />
        </div>
        <x-admin.field name="abstract" label="Abstract" :value="$publication->abstract" rows="6" maxlength="3000" />
    </section>
    <section data-tab="Where it appeared" class="space-y-5">
        <x-admin.field name="journal_name" label="Journal" :value="$publication->journal" maxlength="255" />
        <x-admin.field name="venue" label="Conference or venue" :value="$publication->venue" maxlength="255" />
        <div class="grid grid-cols-3 gap-5">
            <x-admin.field name="volume" label="Volume" :value="$publication->volume" maxlength="50" />
            <x-admin.field name="issue" label="Issue" :value="$publication->issue" maxlength="50" />
            <x-admin.field name="pages" label="Pages" :value="$publication->pages" maxlength="50" />
        </div>
    </section>
    <section data-tab="Link and PDF" class="space-y-5">
        <x-admin.field name="doi" label="DOI" :value="$publication->doi" maxlength="255" placeholder="10.1109/…" hint="When set, visitors are sent to the DOI." />
        <x-admin.field type="url" name="url" label="Web address" :value="$publication->url" maxlength="500" placeholder="https://" />
        <x-admin.field type="file" name="publication_file" label="PDF" accept="application/pdf" hint="Up to 20 MB. A new file replaces the current one." />
        @if($publication->hasFile())
            <p class="flex flex-wrap items-center gap-4 text-sm">
                <a href="{{ $publication->file_url }}" target="_blank" class="text-blue-600 hover:underline"><i class="fas fa-file-pdf mr-1.5"></i>Current PDF</a>
                <label class="text-gray-600"><input type="checkbox" name="remove_file" value="1" class="rounded border-gray-300 mr-1.5">Remove it</label>
            </p>
        @endif
    </section>
    <section data-tab="Topics" class="space-y-5">
        <x-admin.field name="keywords" label="Keywords" :value="$publication->keywords" maxlength="500" hint="Separate with commas." />
        <x-admin.chips name="tags" label="Tags" :items="$tags" :selected="$publication->tags->modelKeys()" empty="Add tags on the Tags page first." />
    </section>
</x-admin.crud-form>
