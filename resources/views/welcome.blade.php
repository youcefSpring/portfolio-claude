@extends('layouts.public')

@php
    $name = $teacher->name ?? config('app.name', 'Portfolio');

    // Roles come from the profile title, e.g. "PhD Researcher & Senior Developer"
    $roles = collect(preg_split('/\s*[&|,\/]\s*/', $teacher->title ?? '', -1, PREG_SPLIT_NO_EMPTY));
    if ($roles->isNotEmpty() && ! $roles->contains(fn ($role) => Str::contains($role, 'teacher', true))) {
        $roles->push('Teacher');
    }

    // Every number is counted from published records or set in the profile
    $stats = array_filter([
        ['value' => $teacher?->years_experience ? $teacher->years_experience . '+' : null, 'label' => 'Years Experience'],
        ['value' => $projects->count() ?: null, 'label' => Str::plural('Project', $projects->count())],
        ['value' => $courses->count() ?: null, 'label' => Str::plural('Course', $courses->count())],
        ['value' => $publicationCount ?: null, 'label' => Str::plural('Publication', $publicationCount)],
    ], fn ($stat) => $stat['value']);
@endphp

@if($teacher?->bio)
    @section('meta_description', Str::limit($teacher->bio, 160))
@endif

@section('content')
<header class="hero relative overflow-hidden min-h-[100svh] flex items-center {{ ! $teacher?->avatar_url && $featuredSkills->isNotEmpty() ? 'pt-60 lg:pt-24' : 'pt-24' }} pb-16">
    <canvas data-terrain class="terrain" aria-hidden="true"></canvas>

    {{-- A turning globe, moved by public/js/site.js. The Skills section lists them for screen readers. --}}
    <div class="hero-skills" data-hero-skills aria-hidden="true">
        @foreach($featuredSkills as $skill)
            <div class="hero-skill"><x-public.skill-icon :skill="$skill" />{{ $skill->name }}</div>
        @endforeach
    </div>

    <div class="relative w-full max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-col-reverse lg:flex-row lg:items-center justify-between gap-10">
        <div class="max-w-2xl">
            <h1 class="text-5xl sm:text-7xl lg:text-8xl font-extrabold t-hi leading-[.95]">{{ $name }}</h1>

            @if($roles->isNotEmpty())
                <p class="display mt-6 text-2xl sm:text-3xl font-semibold accent min-h-[2.6em] sm:min-h-[1.3em]">
                    <span class="sr-only">{{ $roles->join(', ') }}</span>
                    <span aria-hidden="true"><span data-typed="{{ $roles->values()->toJson() }}">{{ $roles->first() }}</span><span class="caret"></span></span>
                </p>
            @endif

            <div class="mt-8" role="group" aria-label="What would you like to see first?">
                <p class="mb-3 text-sm font-medium t-mid">What would you like to see first?</p>
                <div class="mode-switch">
                    <button type="button" data-mode="engineer" aria-pressed="true"><i class="fas fa-code mr-2 text-xs"></i>Engineer</button>
                    <button type="button" data-mode="teacher" aria-pressed="false"><i class="fas fa-chalkboard-user mr-2 text-xs"></i>Teacher</button>
                </div>
            </div>

            <div class="mt-8 flex flex-wrap gap-3">
                <a href="#contact" class="px-7 py-3.5 font-semibold rounded-full btn-solid">Contact me</a>
                @if($teacher?->hasCv())
                    <a href="{{ route('download-cv') }}" class="px-7 py-3.5 font-semibold rounded-full btn-ghost">Download CV</a>
                @endif
                @if($teacher?->github)
                    <a href="{{ $teacher->github }}" target="_blank" rel="noopener" class="px-7 py-3.5 font-semibold rounded-full btn-ghost"><i class="fab fa-github mr-2"></i>GitHub</a>
                @endif
            </div>
        </div>

        @if($teacher?->avatar_url)
            <img data-portrait src="{{ $teacher->avatar_url }}" alt="Portrait of {{ $name }}" class="w-32 h-32 sm:w-44 sm:h-44 lg:w-80 lg:h-96 object-cover rounded-3xl border border-base shrink-0">
        @endif
    </div>
</header>

@if($teacher?->bio || count($stats))
<section aria-label="About" class="section-line bg-alt py-20 lg:py-24">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        @if($teacher?->bio)
            <div class="grid lg:grid-cols-2 items-center gap-10 lg:gap-12">
                <div data-reveal>
                    <p class="t-hi text-xl leading-relaxed">{{ $teacher->bio }}</p>
                    <a href="{{ route('about') }}" class="inline-block mt-6 font-semibold accent hover:underline">More about me</a>
                </div>
                <x-public.shell :owner="$teacher" />
            </div>
        @endif

        <div class="mt-14 grid lg:grid-cols-2 items-center gap-10">
        @if(count($stats))
            <dl class="flex flex-wrap gap-x-16 gap-y-8">
                @foreach($stats as $stat)
                    <div class="flex flex-col-reverse">
                        <dt class="t-low font-medium">{{ $stat['label'] }}</dt>
                        <dd class="display text-6xl font-extrabold t-hi tabular-nums" data-count>{{ $stat['value'] }}</dd>
                    </div>
                @endforeach
            </dl>
        @endif
            <x-public.scene name="neural" />
        </div>
    </div>
</section>
@endif

<div id="sections">
    @if($projects->count())
    <x-public.section id="projects" scene="lifecycle" title="Projects" engineer="1" teacher="5">
        <div class="grid md:grid-cols-2 lg:grid-cols-6 gap-6">
            @foreach($projects as $project)
                @php $tech = $project->skills->pluck('name')->whenEmpty(fn () => collect(explode(',', (string) $project->technologies_used))->map(fn ($t) => trim($t))->filter()); @endphp
                <button type="button" data-sheet="project-{{ $project->id }}" data-reveal
                        class="card group rounded-2xl overflow-hidden text-left flex flex-col {{ $loop->index < 2 ? 'lg:col-span-3' : 'lg:col-span-2' }} {{ $loop->first && $projects->count() === 1 ? 'md:col-span-2 lg:col-span-6' : '' }}">
                    @if(! empty($project->images[0]))
                        <img src="{{ asset($project->images[0]) }}" alt="" loading="lazy" class="w-full {{ $loop->index < 2 ? 'h-64' : 'h-44' }} object-cover">
                    @endif
                    <span class="p-6 lg:p-7 flex flex-col flex-1">
                        <span class="display text-xl font-bold t-hi">{{ $project->title }}</span>
                        <span class="mt-3 leading-relaxed">{{ Str::limit($project->description, $loop->index < 2 ? 190 : 110) }}</span>
                        @if($tech->isNotEmpty())
                            <span class="mt-5 text-sm t-low">{{ $tech->take(5)->join(' · ') }}</span>
                        @endif
                        <span class="mt-auto pt-6 text-sm font-semibold accent">See details <i class="fas fa-arrow-right ml-1 text-xs transition-transform group-hover:translate-x-1"></i></span>
                    </span>
                </button>

                <template id="project-{{ $project->id }}">
                    @foreach($project->images ?? [] as $image)
                        <img src="{{ asset($image) }}" alt="{{ $project->title }}, picture {{ $loop->iteration }}" class="w-full rounded-2xl border border-base mb-4">
                    @endforeach
                    <h2 class="text-3xl font-bold t-hi mt-2">{{ $project->title }}</h2>
                    @if($project->date_completed)
                        <p class="mt-2 text-sm t-low">Completed {{ $project->date_completed->format('F Y') }}</p>
                    @endif
                    <p class="prose-plain mt-6">{{ $project->description }}</p>
                    @if($tech->isNotEmpty())
                        <h3 class="text-lg font-bold t-hi mt-8 mb-3">Built with</h3>
                        <ul class="flex flex-wrap gap-2">
                            @foreach($tech as $item)<li class="px-3 py-1.5 text-sm font-medium rounded-full pill">{{ $item }}</li>@endforeach
                        </ul>
                    @endif
                    @if($project->live_demo_url || $project->source_code_url)
                        <div class="mt-10 flex flex-wrap gap-3">
                            @if($project->live_demo_url)<a href="{{ $project->live_demo_url }}" target="_blank" rel="noopener" class="px-6 py-3 font-semibold rounded-full btn-solid">Live demo</a>@endif
                            @if($project->source_code_url)<a href="{{ $project->source_code_url }}" target="_blank" rel="noopener" class="px-6 py-3 font-semibold rounded-full btn-ghost">Source code</a>@endif
                        </div>
                    @endif
                </template>
            @endforeach
        </div>
    </x-public.section>
    @endif

    @if($teacher?->experiences->count())
    <x-public.section id="experience" scene="migrate" :words="$teacher->experiences->sortBy('start_date')->map(fn ($job) => $job->start_date?->format('Y_m_') . Str::slug($job->position, '_'))" title="Experience" engineer="2" teacher="6">
        <ol class="career space-y-12 max-w-4xl">
            @foreach($teacher->experiences as $experience)
                <li class="{{ $experience->is_current ? 'now' : '' }}">
                    <div data-reveal>
                        <p class="text-sm font-medium {{ $experience->is_current ? 'accent' : 't-low' }}">
                            {{ $experience->start_date?->format('M Y') }}@if($experience->is_current) – Present @elseif($experience->end_date) – {{ $experience->end_date->format('M Y') }}@endif
                        </p>
                        <h3 class="mt-1 text-2xl font-bold t-hi">{{ $experience->position }}</h3>
                        <p class="mt-1 font-medium t-hi">{{ collect([$experience->company, $experience->location])->filter()->join(', ') }}</p>
                        @if($experience->description)
                            <p class="mt-3 leading-relaxed max-w-3xl">{{ $experience->description }}</p>
                        @endif
                    </div>
                </li>
            @endforeach
        </ol>
    </x-public.section>
    @endif

    @if($featuredSkills->count())
    <x-public.section id="skills" scene="code" :words="$featuredSkills->pluck('name')" title="Skills" engineer="3" teacher="7">
        <ul data-reveal class="flex flex-wrap gap-3">
            @foreach($featuredSkills as $skill)
                <li class="card rounded-full pl-4 pr-6 py-3 flex items-center gap-3">
                    <x-public.skill-icon :skill="$skill" />
                    <span class="font-semibold t-hi">{{ $skill->name }}</span>
                </li>
            @endforeach
        </ul>
    </x-public.section>
    @endif

    @if($recentJobs->count())
    <x-public.section id="jobs" scene="queue" :words="$recentJobs->pluck('title')" title="Work With Me" engineer="4" teacher="8" :link="route('jobs.index')" linkText="All opportunities">
        <ul class="card rounded-2xl divide-y divide-[color:var(--border)]">
            @foreach($recentJobs as $job)
                <li>
                    <a href="{{ route('jobs.show', $job) }}" class="group flex flex-col sm:flex-row sm:items-center justify-between gap-3 p-6">
                        <span>
                            <span class="display block text-xl font-bold t-hi group-hover:underline">{{ $job->title }}</span>
                            <span class="block mt-1 text-sm t-low">{{ collect([ucfirst($job->project_type), ucfirst($job->location_type), $job->duration])->filter()->join(' · ') }}</span>
                        </span>
                        <span class="text-sm font-semibold accent shrink-0">View and apply <i class="fas fa-arrow-right ml-1 text-xs"></i></span>
                    </a>
                </li>
            @endforeach
        </ul>
    </x-public.section>
    @endif

    @if($courses->count())
    <x-public.section id="courses" scene="chalkboard" title="Courses" engineer="6" teacher="1" :link="route('courses.index')" linkText="All courses">
        <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-6">
            @foreach($courses->take(6) as $course)
                <a href="{{ $course->link ?: route('courses.show', $course) }}" @if($course->link) target="_blank" rel="noopener" @endif data-reveal class="card group rounded-2xl overflow-hidden flex flex-col">
                    @if($course->image)
                        <img src="{{ $course->image_url }}" alt="" loading="lazy" class="w-full h-44 object-cover">
                    @endif
                    <span class="p-6 flex flex-col flex-1">
                        <span class="display text-xl font-bold t-hi">{{ $course->title }}</span>
                        @if($course->description)<span class="mt-3 leading-relaxed">{{ Str::limit($course->description, 120) }}</span>@endif
                        <span class="mt-auto pt-6 text-sm font-semibold accent">{{ $course->link ? 'Open course' : 'View course' }} <i class="fas fa-arrow-right ml-1 text-xs"></i></span>
                    </span>
                </a>
            @endforeach
        </div>
    </x-public.section>
    @endif

    @if($latestPublications->count())
    <x-public.section id="publications" scene="attention" :words="explode(' ', $latestPublications->first()->title)" title="Publications" engineer="5" teacher="2" :link="route('publications.index')" linkText="All publications">
        <ul class="divide-y divide-[color:var(--border)]">
            @foreach($latestPublications as $publication)
                <li data-reveal class="py-7 first:pt-0 grid md:grid-cols-[6rem_1fr] gap-2">
                    <span class="display text-xl font-bold accent">{{ $publication->year }}</span>
                    <div>
                        <h3 class="text-xl font-bold t-hi"><a href="{{ route('publications.show', $publication) }}" class="hover:underline">{{ $publication->title }}</a></h3>
                        <p class="mt-2">{{ $publication->authors }}</p>
                        @if($publication->journal || $publication->conference)
                            <p class="mt-1 text-sm t-low">{{ $publication->journal ?: $publication->conference }}</p>
                        @endif
                        @if($publication->link_url)
                            <a href="{{ $publication->link_url }}" target="_blank" rel="noopener" class="inline-block mt-3 text-sm font-semibold accent hover:underline">Read the paper <i class="fas fa-arrow-up-right-from-square ml-1 text-xs"></i></a>
                        @endif
                    </div>
                </li>
            @endforeach
        </ul>
    </x-public.section>
    @endif

    @if($teacher?->education->count())
    <x-public.section id="education" scene="descent" title="Education" engineer="7" teacher="3">
        <div class="grid md:grid-cols-2 gap-6">
            @foreach($teacher->education as $education)
                <article data-reveal class="card rounded-2xl p-7">
                    <p class="text-sm font-medium {{ $education->is_current ? 'accent' : 't-low' }}">{{ $education->start_date?->format('Y') }}@if($education->is_current) – Present @elseif($education->end_date) – {{ $education->end_date->format('Y') }}@endif</p>
                    <h3 class="mt-1 text-2xl font-bold t-hi">{{ $education->degree }}</h3>
                    <p class="mt-1 font-medium t-hi">{{ collect([$education->field_of_study, $education->institution])->filter()->join(', ') }}</p>
                    @if($education->description)<p class="mt-4 leading-relaxed">{{ $education->description }}</p>@endif
                </article>
            @endforeach
        </div>
    </x-public.section>
    @endif

    @if($latestPosts->count())
    <x-public.section id="blog" scene="nextword" :words="explode(' ', $latestPosts->first()->title)" title="Writing" engineer="8" teacher="4" :link="route('blog.index')" linkText="All posts">
        <div class="grid md:grid-cols-3 gap-6">
            @foreach($latestPosts as $post)
                <a href="{{ route('blog.show', $post) }}" data-reveal class="card rounded-2xl p-7 flex flex-col">
                    <span class="text-sm t-low">{{ $post->published_at?->format('M j, Y') }} · {{ $post->reading_time }} min read</span>
                    <span class="display mt-3 text-xl font-bold t-hi">{{ $post->title }}</span>
                    <span class="mt-3 leading-relaxed">{{ $post->excerpt }}</span>
                </a>
            @endforeach
        </div>
    </x-public.section>
    @endif
</div>

<section id="contact" aria-labelledby="contact-title" class="section-line bg-alt py-20 lg:py-28">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 grid lg:grid-cols-2 gap-12">
        <div>
            <h2 id="contact-title" class="text-4xl md:text-6xl font-extrabold t-hi">Let’s talk</h2>
            <p class="mt-5 text-lg max-w-md">A project, a course, a research idea: send a message and I will reply by email.</p>
            <x-public.scene name="mail" :words="[Str::afterLast($name, ' ')]" class="mt-8 max-w-lg" />
            <x-public.contact-links :owner="$teacher" class="mt-8" />
        </div>
        <x-public.contact-form />
    </div>
</section>

<dialog id="sheet" class="sheet" aria-label="Project details">
    <div class="p-6 sm:p-10">
        <div class="flex justify-end mb-4"><button type="button" data-close class="w-10 h-10 rounded-full btn-ghost" aria-label="Close"><i class="fas fa-xmark"></i></button></div>
        <div data-sheet-body></div>
    </div>
</dialog>
@endsection
