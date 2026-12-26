<x-admin.crud-form :action="$education->exists ? route('admin.education.update', $education) : route('admin.education.store')"
                   :method="$education->exists ? 'PUT' : 'POST'"
                   :submit="$education->exists ? 'Save changes' : 'Create entry'">
    <x-admin.field name="degree" label="Degree" :value="$education->degree" required autofocus placeholder="Master’s Degree" />
    <x-admin.field name="field_of_study" label="Field of study" :value="$education->field_of_study" required />
    <x-admin.field name="institution" label="Institution" :value="$education->institution" required />
    <div class="grid sm:grid-cols-2 gap-5">
        <x-admin.field name="location" label="Location" :value="$education->location" />
        <x-admin.field name="grade" label="Grade" :value="$education->grade" />
    </div>
    <div class="grid sm:grid-cols-2 gap-5">
        <x-admin.field type="date" name="start_date" label="Start date" :value="$education->start_date?->format('Y-m-d')" required />
        <x-admin.field type="date" name="end_date" label="End date" :value="$education->end_date?->format('Y-m-d')" />
    </div>
    <x-admin.toggle name="is_current" label="This is current" hint="Shown as “Present” instead of an end date" :checked="$education->is_current" data-disables="end_date" />
    <x-admin.field name="description" label="Description" :value="$education->description" rows="5" maxlength="5000" />
</x-admin.crud-form>
