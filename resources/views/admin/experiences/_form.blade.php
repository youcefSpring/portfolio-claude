<x-admin.crud-form :action="$experience->exists ? route('admin.experiences.update', $experience) : route('admin.experiences.store')"
                   :method="$experience->exists ? 'PUT' : 'POST'"
                   :submit="$experience->exists ? 'Save changes' : 'Create entry'">
    <x-admin.field name="position" label="Position" :value="$experience->position" required autofocus />
    <x-admin.field name="company" label="Company" :value="$experience->company" required />
    <div class="grid sm:grid-cols-2 gap-5">
        <x-admin.field name="location" label="Location" :value="$experience->location" />
        <x-admin.field name="employment_type" label="Type" :value="$experience->employment_type"
                       :options="['' => 'Not specified', 'full-time' => 'Full-time', 'part-time' => 'Part-time', 'contract' => 'Contract', 'freelance' => 'Freelance', 'internship' => 'Internship']" />
    </div>
    <div class="grid sm:grid-cols-2 gap-5">
        <x-admin.field type="date" name="start_date" label="Start date" :value="$experience->start_date?->format('Y-m-d')" required />
        <x-admin.field type="date" name="end_date" label="End date" :value="$experience->end_date?->format('Y-m-d')" />
    </div>
    <x-admin.toggle name="is_current" label="This is current" hint="Shown as “Present” instead of an end date" :checked="$experience->is_current" data-disables="end_date" />
    <x-admin.field name="description" label="Description" :value="$experience->description" rows="5" required maxlength="5000" />
</x-admin.crud-form>
