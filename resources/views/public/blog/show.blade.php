@extends('layouts.public')

@section('title', $blogPost->title)
@section('meta_description', $blogPost->excerpt)

@section('content')
<x-public.page-header stacked scene="nextword" :words="explode(' ', $blogPost->title)" :title="$blogPost->title" width="max-w-3xl">
    <p class="mt-5 text-sm t-low">
        {{ $blogPost->user?->name }} · {{ $blogPost->published_at->format('F j, Y') }} · {{ $blogPost->reading_time }} min read
    </p>
    @if($blogPost->tags->count())
        <div class="mt-5 flex flex-wrap gap-2">
            @foreach($blogPost->tags as $tag)
                <a href="{{ route('blog.index', ['tag' => $tag->slug]) }}" class="px-3 py-1 text-xs font-semibold rounded-full pill">{{ $tag->name }}</a>
            @endforeach
        </div>
    @endif
</x-public.page-header>

<article class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 pb-16">
    @if($blogPost->featured_image_url)
        <img src="{{ $blogPost->featured_image_url }}" alt="" class="w-full max-h-[28rem] object-cover rounded-2xl mb-10">
    @endif

    @php $content = $blogPost->rendered_content; @endphp
    @if($content === strip_tags($content))
        <div class="prose-plain t-mid">{{ $content }}</div>
    @else
        <div class="article t-mid">{!! $content !!}</div>
    @endif

    <div class="mt-12 pt-8 section-line flex flex-wrap gap-3">
        <a href="{{ route('blog.index') }}" class="inline-flex items-center px-6 py-3 text-sm font-semibold rounded-full btn-ghost"><i class="fas fa-arrow-left mr-2 text-xs"></i>All posts</a>
        <button type="button" data-copy="{{ route('blog.show', $blogPost) }}" class="inline-flex items-center px-6 py-3 text-sm font-semibold rounded-full btn-ghost"><i class="fas fa-link mr-2 text-xs"></i><span>Copy link</span></button>
    </div>
</article>

@if($relatedPosts->count())
<section class="py-16 lg:py-20 section-line bg-alt">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <h2 class="text-2xl md:text-3xl font-bold t-hi mb-8">Related posts</h2>
        <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-6">
            @foreach($relatedPosts as $post)
                <a href="{{ route('blog.show', $post) }}" class="card rounded-2xl p-6 block">
                    <h3 class="font-bold t-hi mb-2">{{ $post->title }}</h3>
                    <p class="text-sm t-mid leading-relaxed">{{ $post->excerpt }}</p>
                </a>
            @endforeach
        </div>
    </div>
</section>
@endif
@endsection
