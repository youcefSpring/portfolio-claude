@php
    $state = fn ($post) => match (true) {
        $post->isPublished() => ['green', 'Published'],
        $post->status === 'published' => ['blue', 'Scheduled'],
        default => ['gray', ucfirst($post->status)],
    };
@endphp

<x-admin.list :items="$posts" noun="post" icon="fa-blog" :index="route('admin.blog.index')" :create="route('admin.blog.create')" empty="Write your first article. You can keep it as a draft.">
    @foreach($posts as $post)
        @php [$color, $label] = $state($post); @endphp
        <x-admin.row :view="route('admin.blog.show', $post)" :edit="route('admin.blog.edit', $post)" :delete="route('admin.blog.destroy', $post)" :title="$post->title" :subtitle="$post->excerpt">
            <x-admin.badge :color="$color">{{ $label }}</x-admin.badge>
            <span class="text-sm text-gray-500 tabular-nums">{{ ($post->published_at ?? $post->created_at)?->format('M j, Y') }}</span>
        </x-admin.row>
    @endforeach
</x-admin.list>
