@extends('layouts.public')

@section('title', 'About')
@if($teacher?->bio)
    @section('meta_description', Str::limit($teacher->bio, 160))
@endif

@section('content')
<x-public.page-header scene="neural" :title="$teacher->name ?? config('app.name')" width="max-w-5xl">
    @if($teacher?->title)
        <p class="mt-4 text-xl gradient-text font-semibold">{{ $teacher->title }}</p>
    @endif
    @if($teacher?->department)
        <p class="mt-2 text-sm t-low">{{ $teacher->department }}</p>
    @endif
    <div class="mt-8 flex flex-wrap gap-3">
        <a href="{{ route('contact.show') }}" class="inline-flex items-center px-6 py-3 text-sm font-semibold rounded-full btn-solid"><i class="fas fa-envelope mr-2 text-xs"></i>Contact me</a>
        @if($teacher?->hasCv())
            <a href="{{ route('download-cv') }}" class="inline-flex items-center px-6 py-3 text-sm font-semibold rounded-full btn-ghost"><i class="fas fa-download mr-2 text-xs"></i>Download CV</a>
        @endif
    </div>
</x-public.page-header>

@if($teacher)
<section class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 pb-20 space-y-14">
    @if($teacher->bio || $teacher->avatar_url)
        <div class="flex flex-col md:flex-row gap-8 items-start">
            @if($teacher->avatar_url)
                <img src="{{ $teacher->avatar_url }}" alt="{{ $teacher->name }}" class="w-40 h-40 rounded-2xl object-cover shrink-0">
            @endif
            @if($teacher->bio)
                <p class="prose-plain t-mid text-lg max-w-3xl">{{ $teacher->bio }}</p>
            @endif
        </div>
    @endif

    <x-public.shell :owner="$teacher" />

    @if($teacher->specializations)
        <div>
            <div class="grid md:grid-cols-2 items-center gap-6 mb-6">
                <h2 class="text-3xl font-bold t-hi">Specializations</h2>
                <x-public.scene name="code" :words="array_map('trim', preg_split('/[\r\n,]+/', $teacher->specializations))" />
            </div>
            <div class="flex flex-wrap gap-2">
                @foreach(array_filter(array_map('trim', preg_split('/[\r\n,]+/', $teacher->specializations))) as $specialization)
                    <span class="px-4 py-2 text-sm font-semibold rounded-full pill">{{ $specialization }}</span>
                @endforeach
            </div>
        </div>
    @endif

    @foreach([
        ['Experience', $teacher->experiences, 'position', 'company', 'migrate', $teacher->experiences->sortBy('start_date')->map(fn ($job) => $job->start_date?->format('Y_m_') . Str::slug($job->position, '_'))],
        ['Education', $teacher->education, 'degree', 'institution', 'descent', []],
    ] as [$heading, $entries, $main, $place, $scene, $words])
        @if($entries->count())
            <div>
                <div class="grid md:grid-cols-2 items-center gap-6 mb-6">
                    <h2 class="text-3xl font-bold t-hi">{{ $heading }}</h2>
                    <x-public.scene :name="$scene" :words="$words" />
                </div>
                <div class="space-y-4">
                    @foreach($entries as $entry)
                        <div class="card rounded-2xl p-6">
                            <div class="flex flex-col sm:flex-row sm:justify-between gap-1 mb-1">
                                <h3 class="font-bold t-hi">{{ $entry->$main }}</h3>
                                @if($entry->start_date)
                                    <span class="text-xs t-low font-medium whitespace-nowrap">{{ $entry->start_date->format('M Y') }} – {{ $entry->is_current ? 'Present' : $entry->end_date?->format('M Y') }}</span>
                                @endif
                            </div>
                            <p class="accent font-semibold text-sm">{{ collect([$entry->field_of_study, $entry->$place])->filter()->join(' · ') }}</p>
                            @if($entry->description)
                                <p class="prose-plain t-mid text-sm mt-3">{{ $entry->description }}</p>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
        @endif
    @endforeach

    @if($teacher->credentials->count())
        <div>
            <h2 class="text-2xl font-bold t-hi mb-5">Credentials</h2>
            <ul class="card rounded-2xl p-6 space-y-3 text-sm">
                @foreach($teacher->credentials as $credential)
                    <li class="t-hi font-medium">{{ $credential->title }}</li>
                @endforeach
            </ul>
        </div>
    @endif
</section>
@endif
@endsection
