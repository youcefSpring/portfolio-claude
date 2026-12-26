{{-- A home page section. engineer / teacher set its position in each mode. --}}
@props(['id', 'title', 'engineer', 'teacher', 'link' => null, 'linkText' => null])

<section id="{{ $id }}" data-engineer="{{ $engineer }}" data-teacher="{{ $teacher }}" aria-labelledby="{{ $id }}-title" class="section-line py-20 lg:py-28">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div data-reveal class="flex flex-wrap items-baseline justify-between gap-4 mb-10 lg:mb-14">
            <h2 id="{{ $id }}-title" class="text-3xl md:text-5xl font-bold t-hi">{{ $title }}</h2>
            @if($link)
                <a href="{{ $link }}" class="text-sm font-semibold accent hover:underline">{{ $linkText }}</a>
            @endif
        </div>
        {{ $slot }}
    </div>
</section>
