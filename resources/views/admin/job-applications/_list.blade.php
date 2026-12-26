<x-admin.status-tabs :tabs="['' => 'All'] + \App\Models\JobApplication::STATUSES" :counts="$counts" :index="route('admin.job-applications.index')" />

<x-admin.list :items="$applications" noun="application" icon="fa-inbox" :index="route('admin.job-applications.index')" empty="They appear here when candidates apply to your job offers.">
    <x-slot:bulk>
        <form method="POST" action="{{ route('admin.job-applications.bulk-status') }}" data-ids="application_ids" class="flex items-center gap-2">
            <select name="status" aria-label="New status" class="px-2 py-1.5 border border-gray-300 rounded-lg bg-white">
                @foreach(\App\Models\JobApplication::STATUSES as $key => $label)<option value="{{ $key }}">Mark as {{ Str::lower($label) }}</option>@endforeach
            </select>
            <button type="submit" class="px-3 py-1.5 font-medium text-white bg-blue-600 rounded-lg hover:bg-blue-700">Apply</button>
        </form>
        <form method="POST" action="{{ route('admin.job-applications.bulk-delete') }}" data-ids="application_ids" data-confirm="Delete :count selected applications and their CVs? This cannot be undone.">
            @method('DELETE')
            <button type="submit" class="px-3 py-1.5 font-medium text-red-700 rounded-lg hover:bg-red-50">Delete</button>
        </form>
    </x-slot:bulk>

    @foreach($applications as $application)
        <x-admin.row :view="route('admin.job-applications.show', $application)" :check="$application->id" :strong="$application->status === 'pending'"
                     :delete="route('admin.job-applications.destroy', $application)" :confirm="'Delete the application from ' . $application->full_name . ' and its CV? This cannot be undone.'"
                     :title="$application->full_name" :subtitle="$application->jobOffer?->title">
            @if($application->cv_path)<i class="fas fa-file-pdf text-gray-400" title="CV attached"></i>@endif
            @if($application->notes)<i class="fas fa-note-sticky text-gray-400" title="Has notes"></i>@endif
            <span class="text-sm text-gray-500 whitespace-nowrap">{{ $application->applied_at->diffForHumans() }}</span>
            <x-admin.badge :color="$application->status_color">{{ $application->status_label }}</x-admin.badge>
        </x-admin.row>
    @endforeach
</x-admin.list>
