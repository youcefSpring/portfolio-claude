@extends('layouts.public')

@section('title', $publication->title)
@section('meta_description', Str::limit($publication->abstract ?: $publication->citation, 160))

@php
    $details = array_filter([
        'Type' => $publication->type ? ucfirst(str_replace('_', ' ', $publication->type)) : null,
        'Status' => $publication->status ? ucfirst(str_replace('_', ' ', $publication->status)) : null,
        'Journal' => $publication->journal,
        'Conference' => $publication->conference,
        'Venue' => $publication->venue,
        'Volume' => $publication->volume,
        'Issue' => $publication->issue,
        'Pages' => $publication->pages,
        'Year' => $publication->year,
        'DOI' => $publication->doi,
    ]);
@endphp

@section('content')
<x-public.page-header stacked scene="attention" :words="explode(' ', $publication->title)" :title="$publication->title" width="max-w-4xl">
    <p class="mt-5 accent font-semibold">{{ $publication->authors }}</p>
    <div class="mt-8 flex flex-wrap gap-3">
        @if($publication->link_url)
            <a href="{{ $publication->link_url }}" target="_blank" rel="noopener" class="inline-flex items-center px-6 py-3 text-sm font-semibold rounded-full btn-solid"><i class="fas fa-external-link-alt mr-2 text-xs"></i>Read publication</a>
        @endif
        @if($publication->hasFile())
            <a href="{{ route('publications.download', $publication) }}" class="inline-flex items-center px-6 py-3 text-sm font-semibold rounded-full btn-ghost"><i class="fas fa-download mr-2 text-xs"></i>Download PDF</a>
        @endif
        <button type="button" data-copy="{{ $publication->citation }}" class="inline-flex items-center px-6 py-3 text-sm font-semibold rounded-full btn-ghost"><i class="fas fa-quote-right mr-2 text-xs"></i><span>Copy citation</span></button>
    </div>
</x-public.page-header>

<section class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 pb-20 space-y-10">
    @foreach(['Abstract' => $publication->abstract, 'Description' => $publication->description] as $heading => $text)
        @if($text)
            <div>
                <h2 class="text-xl font-bold t-hi mb-3">{{ $heading }}</h2>
                <p class="prose-plain t-mid">{{ $text }}</p>
            </div>
        @endif
    @endforeach

    <dl class="card rounded-2xl p-6 grid grid-cols-2 md:grid-cols-3 gap-6 text-sm">
        @foreach($details as $label => $value)
            <div><dt class="t-low mb-1">{{ $label }}</dt><dd class="t-hi font-medium break-words">{{ $value }}</dd></div>
        @endforeach
    </dl>

    <a href="{{ route('publications.index') }}" class="inline-flex items-center text-sm font-semibold accent hover:underline"><i class="fas fa-arrow-left mr-2 text-xs"></i>All publications</a>
</section>
@endsection
