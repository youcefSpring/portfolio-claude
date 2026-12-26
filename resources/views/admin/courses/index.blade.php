@extends('layouts.admin-modern')

@section('title', 'Courses')
@section('page-title', 'Courses')

@section('content')
<x-admin.crud :url="route('admin.courses.index')" title="Courses" subtitle="Courses shown on your public site" wide>
    <x-slot:actions><x-admin.add :url="route('admin.courses.create')">Add course</x-admin.add></x-slot:actions>

    <x-slot:filters>
        <x-admin.search placeholder="Search courses" />
        <x-admin.filter name="status" label="Filter by status" all="All statuses" :options="['active' => 'Active', 'archived' => 'Archived']" />
    </x-slot:filters>

    @include('admin.courses._list')
</x-admin.crud>
@endsection
