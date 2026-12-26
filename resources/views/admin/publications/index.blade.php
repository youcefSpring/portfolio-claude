@extends('layouts.admin-modern')

@section('title', 'Publications')
@section('page-title', 'Publications')

@section('content')
<x-admin.crud :url="route('admin.publications.index')" title="Publications" subtitle="Papers, theses and books shown on your public site" wide>
    <x-slot:actions><x-admin.add :url="route('admin.publications.create')">Add publication</x-admin.add></x-slot:actions>

    <x-slot:filters>
        <x-admin.search placeholder="Search title, author or journal" />
        <x-admin.filter name="type" label="Filter by type" all="All types" :options="['journal' => 'Journal article', 'conference' => 'Conference paper', 'book' => 'Book', 'book_chapter' => 'Book chapter', 'thesis' => 'Thesis', 'report' => 'Report', 'preprint' => 'Preprint']" />
        <x-admin.filter name="status" label="Filter by status" all="All statuses" :options="['published' => 'Published', 'accepted' => 'Accepted', 'under_review' => 'Under review', 'in_preparation' => 'In preparation']" />
    </x-slot:filters>

    @include('admin.publications._list')
</x-admin.crud>
@endsection
