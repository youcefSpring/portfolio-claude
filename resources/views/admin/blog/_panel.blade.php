@php
    $state = fn ($post) => match (true) {
        $post->isPublished() => ['green', 'Published'],
        $post->status === 'published' => ['blue', 'Scheduled'],
        default => ['gray', ucfirst($post->status)],
    };
@endphp

@php [$color, $label] = $state($blog); @endphp
<x-admin.panel :edit="route('admin.blog.edit', $blog)" :delete="route('admin.blog.destroy', $blog)" :public="$blog->isPublished() ? route('blog.show', $blog) : null">
    <div class="flex flex-wrap items-center gap-3 text-sm text-gray-500">
        <x-admin.badge :color="$color">{{ $label }}</x-admin.badge>
        @if($blog->published_at)<span>{{ $blog->published_at->format('M j, Y, H:i') }}</span>@endif
        <span>{{ $blog->reading_time }} min read</span>
    </div>
    @if($blog->featured_image_url)<img src="{{ $blog->featured_image_url }}" alt="" class="w-full h-64 object-cover rounded-lg border border-gray-200">@endif
    <div class="article text-gray-700">{!! $blog->rendered_content !!}</div>
    <x-admin.names title="Tags" :items="$blog->tags" />
</x-admin.panel>
