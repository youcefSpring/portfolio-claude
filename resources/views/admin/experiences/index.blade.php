@extends('layouts.admin-modern')

@section('title', 'Experience')
@section('page-title', 'Experience')

@section('content')
<x-admin.crud :url="route('admin.experiences.index')" title="Experience" subtitle="Positions shown in your public career timeline">
    <x-slot:actions><x-admin.add :url="route('admin.experiences.create')">Add experience</x-admin.add></x-slot:actions>

    @include('admin.experiences._list')
</x-admin.crud>
@endsection
