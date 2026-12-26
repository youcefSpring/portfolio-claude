@extends('layouts.admin-modern')

@section('title', 'Job offers')
@section('page-title', 'Job offers')

@section('content')
<x-admin.crud :url="route('admin.job-offers.index')" title="Job offers" subtitle="Opportunities people can apply to" wide>
    <x-slot:actions><x-admin.add :url="route('admin.job-offers.create')">Add job offer</x-admin.add></x-slot:actions>

    <x-slot:filters>
        <x-admin.search placeholder="Search job offers" />
        <input type="hidden" name="status" value="{{ request('status') }}">
        <x-admin.filter name="type" label="Filter by type" all="All types" :options="['consulting' => 'Consulting', 'freelance' => 'Freelance', 'contract' => 'Contract', 'internship' => 'Internship']" />
    </x-slot:filters>

    @include('admin.job-offers._list')
</x-admin.crud>
@endsection
