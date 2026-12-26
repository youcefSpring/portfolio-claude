{{-- Public navbar. Expects $brand. Only sections that have content are linked. --}}
@php
    $owner = \App\Models\User::siteOwner()?->loadCount(['education', 'experiences']);

    $navLinks = array_filter([
        'projects' => \App\Models\Project::whereIn('status', ['active', 'featured'])->exists() ? 'Projects' : null,
        'experience' => $owner?->experiences_count ? 'Experience' : null,
        'courses' => \App\Models\Course::where('is_published', true)->exists() ? 'Courses' : null,
        'publications' => \App\Models\Publication::exists() ? 'Publications' : null,
        'education' => $owner?->education_count ? 'Education' : null,
        'blog' => \App\Models\BlogPost::published()->exists() ? 'Writing' : null,
    ]);

    // Anchors only resolve on the home page; elsewhere point back to it.
    $anchorBase = request()->routeIs('home') ? '' : url('/');
@endphp

<nav id="nav" aria-label="Main" class="fixed top-0 inset-x-0 z-50 border-b border-transparent transition-colors duration-300">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between items-center h-16 gap-4">
            <a href="{{ url('/') }}" class="display text-lg font-bold t-hi truncate">{{ $brand }}</a>

            <div class="flex items-center gap-1 shrink-0">
                <div class="hidden lg:flex items-center gap-1">
                    @foreach($navLinks as $anchor => $label)
                        <a href="{{ $anchorBase }}#{{ $anchor }}" class="px-3 py-2 text-sm font-medium t-mid hover-hi">{{ $label }}</a>
                    @endforeach
                    <a href="{{ route('jobs.index') }}" class="px-3 py-2 text-sm font-medium {{ request()->routeIs('jobs.*') ? 't-hi' : 't-mid hover-hi' }}">Work With Me</a>
                    <a href="{{ $anchorBase }}#contact" class="mx-2 px-5 py-2 text-sm font-semibold rounded-full btn-solid">Contact</a>
                </div>
                <button type="button" data-theme-toggle aria-label="Change colours" class="w-10 h-10 flex items-center justify-center rounded-full t-mid hover-hi"><i class="fas fa-moon text-sm"></i></button>
                <button type="button" id="mobile-menu-btn" aria-label="Menu" aria-controls="mobile-menu" aria-expanded="false" class="lg:hidden w-10 h-10 t-hi"><i class="fas fa-bars"></i></button>
            </div>
        </div>
    </div>

    <div id="mobile-menu" class="hidden lg:hidden mobile-panel px-4 sm:px-6 pb-5 pt-2">
        @foreach($navLinks as $anchor => $label)
            <a href="{{ $anchorBase }}#{{ $anchor }}" class="block py-3 font-medium t-hi">{{ $label }}</a>
        @endforeach
        <a href="{{ route('jobs.index') }}" class="block py-3 font-medium t-hi">Work With Me</a>
        <a href="{{ $anchorBase }}#contact" class="block mt-2 px-5 py-3 text-center font-semibold rounded-full btn-solid">Contact</a>
    </div>
</nav>
