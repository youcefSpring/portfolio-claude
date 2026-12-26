{{-- One project in the carousel. public/js/projects.js draws its technologies, then its picture, in particles. --}}
@props(['project', 'tech', 'known', 'number', 'total'])

@php
    $picture = empty($project->images[0]) ? null : asset($project->images[0]);
    $shapes = $tech->take(6)->values()->map(function ($name) use ($known) {
        $skill = $known->get(Str::lower($name));

        return [
            'name' => $name,
            'logo' => $skill?->logo ? $skill->logo_url : null,
            'icon' => $skill?->simple_icon ? "https://cdn.jsdelivr.net/npm/simple-icons@latest/icons/{$skill->simple_icon}.svg" : null,
        ];
    });
@endphp

<li class="slide" data-slide role="group" aria-roledescription="slide" aria-label="{{ $number }} of {{ $total }}: {{ $project->title }}">
    <article class="slide-card">
        <div class="slide-art">
            <canvas data-particles="{{ $shapes->push(['name' => $project->title, 'picture' => $picture])->toJson() }}" aria-hidden="true"></canvas>
        </div>
        <div class="slide-text">
            <h3 class="text-2xl md:text-4xl font-extrabold t-hi leading-[1.08] break-words">{{ $project->title }}</h3>
            <p class="slide-about mt-3 lg:mt-5 lg:text-lg leading-relaxed">{{ Str::limit($project->description, 230) }}</p>
            @if($tech->isNotEmpty())
                <div class="mt-4 lg:mt-6 flex flex-wrap gap-2">
                    @foreach($tech->take(6) as $name)
                        <button type="button" class="slide-tech" data-shape="{{ $loop->index }}">{{ $name }}</button>
                    @endforeach
                </div>
            @endif
            <div class="slide-actions">
                <button type="button" data-sheet="project-{{ $project->id }}" class="px-6 py-3 font-semibold rounded-full btn-solid">See details</button>
                @if($project->live_demo_url)<a href="{{ $project->live_demo_url }}" target="_blank" rel="noopener" class="px-5 py-3 font-semibold rounded-full btn-ghost">Live demo</a>@endif
                @if($project->source_code_url)<a href="{{ $project->source_code_url }}" target="_blank" rel="noopener" class="px-5 py-3 font-semibold rounded-full btn-ghost" aria-label="Source code"><i class="fab fa-github"></i><span class="hidden sm:inline ml-2">Source code</span></a>@endif
            </div>
        </div>
    </article>
</li>
