@extends('layouts.admin-modern')

@section('title', 'Education')
@section('page-title', 'Education')

@section('content')
<x-admin.crud :url="route('admin.education.index')" title="Education" subtitle="Degrees and studies shown on your public site">
    <x-slot:actions><x-admin.add :url="route('admin.education.create')">Add education</x-admin.add></x-slot:actions>

    @include('admin.education._list')
</x-admin.crud>
@endsection
