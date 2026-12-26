@props(['icon', 'title', 'clear' => null])

<div class="card rounded-2xl p-12 text-center">
    <i class="fas {{ $icon }} text-4xl accent mb-4"></i>
    <h2 class="text-xl font-bold t-hi mb-2">{{ $title }}</h2>
    @if($clear)
        <a href="{{ $clear }}" class="text-sm font-semibold accent hover:underline">Clear filters</a>
    @else
        <p class="t-mid text-sm">Check back soon.</p>
    @endif
</div>
