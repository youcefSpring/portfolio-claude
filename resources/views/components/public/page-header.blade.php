{{-- stacked puts the animation under the text, for long titles --}}
@props(['title', 'width' => 'max-w-7xl', 'scene', 'words' => [], 'stacked' => false])

<header class="page-head pt-28 pb-12 lg:pt-36 lg:pb-16">
    <div class="{{ $width }} mx-auto px-4 sm:px-6 lg:px-8 grid gap-8 items-center {{ $stacked ? '' : 'lg:grid-cols-2 lg:gap-12' }}">
        <div class="min-w-0">
            <h1 class="text-4xl {{ $stacked ? 'md:text-5xl' : 'md:text-6xl' }} font-extrabold t-hi leading-[1.05] break-words">{{ $title }}</h1>
            {{ $slot }}
        </div>
        <x-public.scene :name="$scene" :words="$words" />
    </div>
</header>
