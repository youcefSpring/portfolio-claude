@extends('layouts.public')

@section('title', 'Writing')

@php $filtered = request()->hasAny(['search', 'tag', 'year', 'month']); @endphp

@section('content')
<x-public.page-header scene="nextword" :words="explode(' ', $posts->first()->title ?? 'The next word is always a choice')" title="Blog">
    @if($posts->total() || $filtered)
        <form method="GET" action="{{ route('blog.index') }}" role="search" class="mt-8 flex gap-3 max-w-xl">
            @if(request('tag'))<input type="hidden" name="tag" value="{{ request('tag') }}">@endif
            <input type="search" name="search" value="{{ request('search') }}" placeholder="Search posts" aria-label="Search posts" class="field flex-1">
            <button type="submit" class="px-6 py-3 text-sm font-semibold rounded-full btn-solid">Search</button>
        </form>
    @endif

    @if($tags->count() || $archives->count() > 1)
        <div class="mt-6 flex flex-wrap gap-2">
            @foreach($tags as $tag)
                <a href="{{ route('blog.index', ['tag' => $tag->slug]) }}" @if(request('tag') === $tag->slug) aria-current="true" @endif
                   class="px-3 py-1.5 text-xs font-semibold rounded-full {{ request('tag') === $tag->slug ? 'btn-solid' : 'pill' }}">{{ $tag->name }}</a>
            @endforeach
            @if($archives->count() > 1)
                @foreach($archives->take(6) as $archive)
                    @php $current = request('year') == $archive->date->year && request('month') == $archive->date->month; @endphp
                    <a href="{{ route('blog.index', ['year' => $archive->date->year, 'month' => $archive->date->month]) }}" @if($current) aria-current="true" @endif
                       class="px-3 py-1.5 text-xs font-semibold rounded-full {{ $current ? 'btn-solid' : 'btn-ghost' }}">{{ $archive->date->format('M Y') }} ({{ $archive->count }})</a>
                @endforeach
            @endif
            @if($filtered)
                <a href="{{ route('blog.index') }}" class="px-3 py-1.5 text-xs font-semibold accent hover:underline">Clear filters</a>
            @endif
        </div>
    @endif
</x-public.page-header>

<section class="pb-20 lg:pb-28">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        @if($posts->count())
            <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-6">
                @foreach($posts as $post)
                    <a href="{{ route('blog.show', $post) }}" class="card group rounded-2xl overflow-hidden transition-all duration-300 hover:-translate-y-1.5 block">
                        @if($post->featured_image_url)
                            <img src="{{ $post->featured_image_url }}" alt="" loading="lazy" class="w-full h-44 object-cover">
                        @endif
                        <div class="p-6">
                            <p class="text-xs t-low font-medium mb-3">{{ $post->published_at->format('M j, Y') }} · {{ $post->reading_time }} min read</p>
                            <h2 class="text-lg font-bold t-hi mb-2">{{ $post->title }}</h2>
                            <p class="text-sm t-mid leading-relaxed">{{ $post->excerpt }}</p>
                        </div>
                    </a>
                @endforeach
            </div>
            @if($posts->hasPages())
                <div class="mt-12">{{ $posts->links() }}</div>
            @endif
        @else
            <x-public.empty icon="fa-pen-nib" :title="$filtered ? 'No matching posts' : 'No posts published yet'" :clear="$filtered ? route('blog.index') : null" />
        @endif
    </div>
</section>
@endsection
