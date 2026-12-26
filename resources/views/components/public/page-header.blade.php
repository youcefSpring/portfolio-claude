@props(['eyebrow' => null, 'title', 'width' => 'max-w-7xl'])

<header class="relative overflow-hidden aurora pt-32 pb-14 lg:pt-40 lg:pb-16">
    <div class="absolute inset-0 grid-bg"></div>
    <div class="relative {{ $width }} mx-auto px-4 sm:px-6 lg:px-8">
        @if($eyebrow)
            <span class="text-xs font-semibold tracking-[0.2em] uppercase accent">{{ $eyebrow }}</span>
        @endif
        <h1 class="mt-2 text-4xl md:text-6xl font-extrabold t-hi leading-tight break-words">{{ $title }}</h1>
        {{ $slot }}
    </div>
</header>
