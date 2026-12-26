@extends('layouts.admin-modern')

@section('title', 'Projects')
@section('page-title', 'Projects')

@section('content')
<x-admin.crud :url="route('admin.projects.index')" title="Projects" subtitle="Work shown on your public site" wide>
    <x-slot:actions><x-admin.add :url="route('admin.projects.create')">Add project</x-admin.add></x-slot:actions>

    <x-slot:filters>
        <x-admin.search placeholder="Search projects" />
        <input type="hidden" name="status" value="{{ request('status') }}">
        <x-admin.filter name="tag" label="Filter by tag" all="All tags" :options="$tags->pluck('name', 'id')" />
        <x-admin.filter name="skill" label="Filter by skill" all="All skills" :options="$skills->pluck('name', 'id')" />
    </x-slot:filters>

    @include('admin.projects._list')
</x-admin.crud>
@endsection
