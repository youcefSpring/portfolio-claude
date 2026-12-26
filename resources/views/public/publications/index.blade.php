@extends('layouts.public')

@section('title', 'Publications')

@php $filtered = collect(request()->only(['search', 'year', 'journal']))->filter()->isNotEmpty(); @endphp

@section('content')
<x-public.page-header scene="attention" :words="explode(' ', $publications->first()->title ?? 'Attention is all you need')" title="Publications">
    @if($publications->total() || $filtered)
        <form method="GET" action="{{ route('publications.index') }}" role="search" class="mt-8 flex flex-col sm:flex-row gap-3 max-w-3xl">
            <input type="search" name="search" value="{{ request('search') }}" placeholder="Title, author or abstract" aria-label="Search publications" class="field flex-1">
            <select name="year" aria-label="Year" class="field">
                <option value="">All years</option>
                @foreach($years as $year)
                    <option @selected(request('year') == $year)>{{ $year }}</option>
                @endforeach
            </select>
            @if($journals->count() > 1)
                <select name="journal" aria-label="Journal" class="field sm:max-w-[14rem]">
                    <option value="">All journals</option>
                    @foreach($journals as $journal)
                        <option @selected(request('journal') === $journal)>{{ $journal }}</option>
                    @endforeach
                </select>
            @endif
            <button type="submit" class="px-6 py-3 text-sm font-semibold rounded-full btn-solid">Search</button>
        </form>
    @endif
</x-public.page-header>

<section class="pb-20 lg:pb-28">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        @if($publications->count())
            <div class="space-y-4">
                @foreach($publications as $publication)
                    <article class="card rounded-2xl p-6">
                        <h2 class="text-lg font-bold mb-2"><a href="{{ route('publications.show', $publication) }}" class="t-hi hover:underline">{{ $publication->title }}</a></h2>
                        <p class="accent font-semibold text-sm mb-1">{{ $publication->authors }}</p>
                        <p class="t-low text-sm">{{ collect([$publication->journal ?: $publication->conference ?: $publication->venue, $publication->year])->filter()->join(' · ') }}</p>
                    </article>
                @endforeach
            </div>
            @if($publications->hasPages())
                <div class="mt-12">{{ $publications->withQueryString()->links() }}</div>
            @endif
        @else
            <x-public.empty icon="fa-file-lines" :title="$filtered ? 'No matching publications' : 'No publications yet'" :clear="$filtered ? route('publications.index') : null" />
        @endif
    </div>
</section>
@endsection
