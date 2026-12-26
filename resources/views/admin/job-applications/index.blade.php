@extends('layouts.admin-modern')

@section('title', 'Applications')
@section('page-title', 'Applications')

@section('content')
<x-admin.crud :url="route('admin.job-applications.index')" title="Applications" subtitle="Candidates across all job offers" wide-panel>
    <x-slot:filters>
        <x-admin.search placeholder="Search name, email or phone" />
        <input type="hidden" name="status" value="{{ request('status') }}">
        <x-admin.filter name="job_offer_id" label="Filter by job offer" all="All job offers" :options="$jobOffers" />
    </x-slot:filters>

    @include('admin.job-applications._list')
</x-admin.crud>
@endsection
