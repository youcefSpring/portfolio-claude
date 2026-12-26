@php $colors = ['active' => 'green', 'closed' => 'orange', 'filled' => 'gray', 'cancelled' => 'red']; @endphp

@php $applicants = $jobOffer->applications; @endphp
<x-admin.panel :edit="route('admin.job-offers.edit', $jobOffer)" :delete="route('admin.job-offers.destroy', $jobOffer)"
               :confirm="'Delete “' . $jobOffer->title . '”' . ($applicants->count() ? ' with its ' . $applicants->count() . ' ' . Str::plural('application', $applicants->count()) . ' and CVs' : '') . '? This cannot be undone.'"
               :public="$jobOffer->isActive() || $jobOffer->isClosed() ? route('jobs.show', $jobOffer) : null">
    <section>
        <h3 class="text-sm font-semibold text-gray-900 mb-2">Status</h3>
        <div class="grid grid-cols-2 gap-2">
            @foreach(['active' => 'Accepting applications', 'closed' => 'Visible, applications off', 'filled' => 'Hidden from the site', 'cancelled' => 'Hidden from the site'] as $key => $note)
                <button type="button" data-crud-action="PUT" data-url="{{ route('admin.job-offers.update-status', $jobOffer) }}" data-values='@json(['status' => $key])' @disabled($jobOffer->status === $key)
                        class="text-left px-3 py-2 rounded-lg border text-sm {{ $jobOffer->status === $key ? 'border-blue-500 bg-blue-50' : 'border-gray-200 hover:bg-gray-50' }}">
                    <span class="block font-medium text-gray-900">{{ ucfirst($key) }}</span><span class="block text-xs text-gray-500">{{ $note }}</span>
                </button>
            @endforeach
        </div>
    </section>

    <section>
        <div class="flex items-center justify-between gap-3 mb-2">
            <h3 class="text-sm font-semibold text-gray-900">Applicants ({{ $applicants->count() }})</h3>
            @if($applicants->whereNotNull('cv_file_path')->count())
                <a href="{{ route('admin.job-offers.download-cvs', $jobOffer) }}" class="text-sm font-medium text-blue-600 hover:text-blue-700"><i class="fas fa-file-zipper mr-1.5"></i>All CVs</a>
            @endif
        </div>
        @if($applicants->count())
            <ul class="border border-gray-100 rounded-lg divide-y divide-gray-100">
                @foreach($applicants as $application)
                    <li><a href="{{ route('admin.job-applications.index', ['job_offer_id' => $jobOffer->id, 'open' => 'show:' . $application->id]) }}" class="flex items-center justify-between gap-3 px-4 py-2.5 text-sm hover:bg-gray-50">
                        <span class="truncate text-gray-900">{{ $application->full_name }}</span><x-admin.badge :color="$application->status_color">{{ $application->status_label }}</x-admin.badge>
                    </a></li>
                @endforeach
            </ul>
        @else
            <p class="text-sm text-gray-500">Nobody has applied yet.</p>
        @endif
    </section>

    <x-admin.details :items="['Type' => ucfirst($jobOffer->project_type), 'Location' => collect([ucfirst($jobOffer->location_type), $jobOffer->location])->filter()->join(', '), 'Duration' => $jobOffer->duration,
        'Budget' => $jobOffer->budget_min || $jobOffer->budget_max ? $jobOffer->budget_range : null, 'Published' => $jobOffer->published_at?->format('M j, Y')]" />
    <x-admin.text title="Description" :value="$jobOffer->description" />
    <x-admin.text title="Requirements" :value="$jobOffer->requirements" />
    <x-admin.names title="Skills" :items="$jobOffer->skills" />
    @if($jobOffer->images)
        <div class="grid grid-cols-2 gap-3">@foreach($jobOffer->images as $image)<a href="{{ asset('storage/' . $image) }}" target="_blank"><img src="{{ asset('storage/' . $image) }}" alt="Picture {{ $loop->iteration }}" class="w-full h-28 object-cover rounded-lg border border-gray-200"></a>@endforeach</div>
    @endif

    <x-slot:actions>
        <button type="button" data-crud-action="POST" data-url="{{ route('admin.job-offers.toggle-featured', $jobOffer) }}" class="inline-flex items-center px-4 py-2 text-gray-700 border border-gray-300 rounded-lg hover:bg-gray-50"><i class="{{ $jobOffer->featured ? 'fas text-yellow-500' : 'far' }} fa-star mr-2"></i>{{ $jobOffer->featured ? 'Unfeature' : 'Feature' }}</button>
    </x-slot:actions>
</x-admin.panel>
