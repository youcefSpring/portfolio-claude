@extends('layouts.admin-modern')

@section('title', 'Tags')
@section('page-title', 'Tags')

@section('content')
<x-admin.crud :url="route('admin.tags.index')" title="Tags" subtitle="Group projects, blog posts and publications by topic">
    <x-slot:actions>
        <a href="{{ route('admin.tags.create') }}" data-crud-form
           class="inline-flex items-center px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors font-medium">
            <i class="fas fa-plus mr-2"></i>Add tag
        </a>
    </x-slot:actions>

    <x-slot:filters>
        <div class="relative flex-1">
            <i class="fas fa-search absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-sm"></i>
            <input type="search" name="search" value="{{ request('search') }}" placeholder="Search tags" aria-label="Search tags"
                   class="w-full pl-9 pr-3 py-2 bg-white border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
        </div>
        <select name="usage" aria-label="Filter by usage" class="px-3 py-2 bg-white border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
            <option value="">All tags</option>
            <option value="used" @selected(request('usage') === 'used')>In use</option>
            <option value="unused" @selected(request('usage') === 'unused')>Unused</option>
        </select>
        <select name="sort" aria-label="Sort by" class="px-3 py-2 bg-white border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
            <option value="">Name A–Z</option>
            <option value="usage" @selected(request('sort') === 'usage')>Most used</option>
            <option value="newest" @selected(request('sort') === 'newest')>Newest</option>
        </select>
    </x-slot:filters>

    @include('admin.tags._list')
</x-admin.crud>
@endsection
