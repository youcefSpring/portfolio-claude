@extends('layouts.admin-modern')

@section('title', 'Skills')
@section('page-title', 'Skills')

@section('content')
<x-admin.crud :url="route('admin.skills.index')" title="Skills" subtitle="Featured skills appear on your homepage">
    <x-slot:actions><x-admin.add :url="route('admin.skills.create')">Add skill</x-admin.add></x-slot:actions>

    <x-slot:filters>
        <x-admin.search placeholder="Search skills" />
        <x-admin.filter name="show" label="Filter skills" all="All skills" :options="['featured' => 'Featured only']" />
    </x-slot:filters>

    @include('admin.skills._list')
</x-admin.crud>
@endsection
