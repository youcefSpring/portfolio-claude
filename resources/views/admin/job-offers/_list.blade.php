@php $colors = ['active' => 'green', 'closed' => 'orange', 'filled' => 'gray', 'cancelled' => 'red']; @endphp

<x-admin.status-tabs :tabs="['' => 'All', 'active' => 'Active', 'closed' => 'Closed', 'filled' => 'Filled', 'cancelled' => 'Cancelled']" :counts="$counts" :index="route('admin.job-offers.index')" />

<x-admin.list :items="$jobOffers" noun="job offer" icon="fa-briefcase" :index="route('admin.job-offers.index')" :create="route('admin.job-offers.create')" empty="Publish an offer to receive applications with CVs.">
    @foreach($jobOffers as $jobOffer)
        <x-admin.row :view="route('admin.job-offers.show', $jobOffer)" :edit="route('admin.job-offers.edit', $jobOffer)" :delete="route('admin.job-offers.destroy', $jobOffer)"
                     :confirm="$jobOffer->applications_count ? 'Delete “' . $jobOffer->title . '” with its ' . $jobOffer->applications_count . ' ' . Str::plural('application', $jobOffer->applications_count) . ' and CVs? This cannot be undone.' : null"
                     :title="$jobOffer->title" :subtitle="collect([ucfirst($jobOffer->project_type), ucfirst($jobOffer->location_type), $jobOffer->duration])->filter()->join(' · ')">
            @if($jobOffer->featured)<x-admin.badge color="yellow">Featured</x-admin.badge>@endif
            <a href="{{ route('admin.job-applications.index', ['job_offer_id' => $jobOffer->id]) }}" class="text-sm text-gray-600 hover:text-blue-600 hover:underline whitespace-nowrap">{{ $jobOffer->applications_count }} {{ Str::plural('applicant', $jobOffer->applications_count) }}@if($jobOffer->pending_count), {{ $jobOffer->pending_count }} new @endif</a>
            <x-admin.badge :color="$colors[$jobOffer->status] ?? 'gray'">{{ ucfirst($jobOffer->status) }}</x-admin.badge>
        </x-admin.row>
    @endforeach
</x-admin.list>
