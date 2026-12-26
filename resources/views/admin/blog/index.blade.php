@extends('layouts.admin-modern')

@section('title', 'Blog posts')
@section('page-title', 'Blog posts')

@section('content')
<x-admin.crud :url="route('admin.blog.index')" title="Blog posts" subtitle="Articles on your public site" wide wide-panel>
    <x-slot:actions><x-admin.add :url="route('admin.blog.create')">Write a post</x-admin.add></x-slot:actions>

    <x-slot:filters>
        <x-admin.search placeholder="Search posts" />
        <x-admin.filter name="status" label="Filter by status" all="All statuses" :options="['published' => 'Published', 'draft' => 'Draft', 'archived' => 'Archived']" />
    </x-slot:filters>

    @include('admin.blog._list')
</x-admin.crud>
@endsection
