@extends('layouts.admin-modern')

@section('title', 'Dashboard')
@section('page-title', 'Dashboard')

@section('content')
<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
    <div>
        <h2 class="text-2xl lg:text-3xl font-bold text-gray-900">Hello, {{ auth()->user()->name }}</h2>
        <p class="text-gray-600 mt-1">
            @if($unreadCount || $pendingCount)
                {{ collect([$unreadCount ? $unreadCount . ' unread ' . Str::plural('message', $unreadCount) : null, $pendingCount ? $pendingCount . ' new ' . Str::plural('application', $pendingCount) : null])->filter()->join(' and ') }} waiting for you
            @else
                Nothing is waiting for you
            @endif
        </p>
    </div>
    <a href="{{ route('home') }}" target="_blank" class="self-start px-4 py-2 border border-gray-300 bg-white text-gray-700 rounded-lg hover:bg-gray-50 font-medium"><i class="fas fa-arrow-up-right-from-square mr-2 text-sm"></i>View site</a>
</div>

@if($missing)
    <a href="{{ route('admin.profile.edit') }}" class="flex items-center justify-between gap-4 mb-6 px-5 py-4 rounded-xl bg-yellow-50 border border-yellow-200 text-sm text-yellow-900 hover:bg-yellow-100">
        <span><strong class="font-semibold">Your public profile is missing:</strong> {{ Str::lower(implode(', ', array_diff($missing, ['CV']))) }}{{ in_array('CV', $missing) ? (count($missing) > 1 ? ', ' : '') . 'CV' : '' }}</span>
        <span class="font-medium whitespace-nowrap">Complete it<i class="fas fa-arrow-right ml-2 text-xs"></i></span>
    </a>
@endif

<div class="grid lg:grid-cols-2 gap-6 mb-6">
    @foreach([
        ['Unread messages', route('admin.contact.index'), $unreadMessages->map(fn ($m) => [route('admin.contact.show', $m), $m->name, $m->subject ?: $m->abbreviated_message, $m->created_at]), 'No unread messages.'],
        ['New applications', route('admin.job-applications.index'), $pendingApplications->map(fn ($a) => [route('admin.job-applications.show', $a), $a->full_name, $a->jobOffer?->title, $a->applied_at]), 'No applications to review.'],
    ] as [$title, $all, $rows, $none])
        <section class="bg-white rounded-xl shadow-sm border border-gray-100">
            <div class="flex items-center justify-between px-5 py-4 border-b border-gray-100">
                <h3 class="font-semibold text-gray-900">{{ $title }}</h3>
                <a href="{{ $all }}" class="text-sm font-medium text-blue-600 hover:text-blue-700">See all</a>
            </div>
            @forelse($rows as [$url, $name, $detail, $date])
                <a href="{{ $url }}" class="flex items-center justify-between gap-4 px-5 py-3 hover:bg-gray-50 border-b border-gray-50 last:border-0">
                    <span class="min-w-0"><span class="block font-medium text-gray-900 truncate">{{ $name }}</span><span class="block text-sm text-gray-500 truncate">{{ $detail }}</span></span>
                    <span class="text-xs text-gray-500 whitespace-nowrap">{{ $date?->diffForHumans() }}</span>
                </a>
            @empty
                <p class="px-5 py-8 text-sm text-gray-500 text-center">{{ $none }}</p>
            @endforelse
        </section>
    @endforeach
</div>

<section class="bg-white rounded-xl shadow-sm border border-gray-100">
    <h3 class="px-5 py-4 font-semibold text-gray-900 border-b border-gray-100">Your content</h3>
    <ul class="divide-y divide-gray-100">
        @foreach($content as [$label, $route, $visible, $total])
            <li class="flex items-center gap-4 px-5 py-3">
                <a href="{{ route($route . '.index') }}" class="flex-1 min-w-0 flex flex-col sm:flex-row sm:items-center sm:gap-4 hover:text-blue-600">
                    <span class="font-medium sm:w-40">{{ $label }}</span>
                    <span class="text-sm text-gray-500">{{ $total ? ($visible === $total ? "{$total} on the site" : "{$visible} of {$total} on the site") : 'None yet' }}</span>
                </a>
                <a href="{{ route($route . '.create') }}" class="px-3 py-1.5 text-sm font-medium text-blue-700 rounded-lg hover:bg-blue-50 whitespace-nowrap"><i class="fas fa-plus mr-1.5 text-xs"></i>Add</a>
            </li>
        @endforeach
    </ul>
</section>
@endsection
