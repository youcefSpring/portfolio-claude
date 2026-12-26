@props(['eyebrow' => null, 'title', 'width' => 'max-w-7xl'])

<header class="page-head relative overflow-hidden pt-32 pb-12 lg:pt-40 lg:pb-16">
    <canvas data-terrain class="terrain" aria-hidden="true"></canvas>
    <div class="relative {{ $width }} mx-auto px-4 sm:px-6 lg:px-8">
        <h1 class="text-4xl md:text-6xl font-extrabold t-hi leading-[1.05] break-words">{{ $title }}</h1>
        {{ $slot }}
    </div>
</header>
