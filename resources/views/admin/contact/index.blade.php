@extends('layouts.admin-modern')

@section('title', 'Messages')
@section('page-title', 'Messages')

@section('content')
<x-admin.crud :url="route('admin.contact.index')" title="Messages" subtitle="Sent from the contact form on your site">
    <x-slot:filters>
        <x-admin.search placeholder="Search messages" />
        <input type="hidden" name="status" value="{{ request('status') }}">
    </x-slot:filters>

    @include('admin.contact._list')
</x-admin.crud>
@endsection
