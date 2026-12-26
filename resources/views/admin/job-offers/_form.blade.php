<x-admin.crud-form :action="$jobOffer->exists ? route('admin.job-offers.update', $jobOffer) : route('admin.job-offers.store')"
                   :method="$jobOffer->exists ? 'PUT' : 'POST'"
                   :submit="$jobOffer->exists ? 'Save changes' : 'Create job offer'">
    <section data-tab="Offer" class="space-y-5">
        <x-admin.field name="title" label="Title" :value="$jobOffer->title" required autofocus maxlength="255" />
        <x-admin.field name="description" label="Description" :value="$jobOffer->description" rows="8" required />
        <x-admin.field name="requirements" label="Requirements" :value="$jobOffer->requirements" rows="5" />
    </section>
    <section data-tab="Terms" class="space-y-5">
        <div class="grid sm:grid-cols-2 gap-5">
            <x-admin.field name="project_type" label="Type" :value="$jobOffer->project_type ?? 'freelance'" required :options="['consulting' => 'Consulting', 'freelance' => 'Freelance', 'contract' => 'Contract', 'internship' => 'Internship']" />
            <x-admin.field name="duration" label="Duration" :value="$jobOffer->duration" maxlength="100" placeholder="3–6 months" />
            <x-admin.field name="location_type" label="Workplace" :value="$jobOffer->location_type ?? 'remote'" required :options="['remote' => 'Remote', 'on-site' => 'On-site', 'hybrid' => 'Hybrid']" />
            <x-admin.field name="location" label="City or country" :value="$jobOffer->location" maxlength="255" />
            <x-admin.field type="number" name="budget_min" label="Minimum budget" :value="$jobOffer->budget_min" min="0" step="any" />
            <x-admin.field type="number" name="budget_max" label="Maximum budget" :value="$jobOffer->budget_max" min="0" step="any" />
        </div>
        <x-admin.chips name="skill_ids" label="Skills" :items="$skills" :selected="$jobOffer->skills->modelKeys()" empty="Add skills on the Skills page first." />
    </section>
    <section data-tab="Publishing" class="space-y-5">
        <div class="grid sm:grid-cols-2 gap-5">
            <x-admin.field name="status" label="Status" :value="$jobOffer->status ?? 'active'" required :options="['active' => 'Active: accepting applications', 'closed' => 'Closed: visible, applications off', 'filled' => 'Filled: hidden', 'cancelled' => 'Cancelled: hidden']" />
            <x-admin.field type="datetime-local" name="published_at" label="Publish date" :value="$jobOffer->published_at?->format('Y-m-d\TH:i')" hint="Empty means now. A future date hides it until then." />
        </div>
        <x-admin.toggle name="featured" label="Featured" hint="Shown before other offers" :checked="$jobOffer->featured" />
    </section>
    <section data-tab="Pictures" class="space-y-5">
        <x-admin.images name="images" label="Pictures" remove="remove_images" multiple :current="collect($jobOffer->images)->mapWithKeys(fn ($image) => [$image => asset('storage/' . $image)])->all()" accept="image/jpeg,image/png,image/gif,image/webp" hint="New pictures are added after the current ones. Up to 10 at a time, 5 MB each." />
    </section>
</x-admin.crud-form>
