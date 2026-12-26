{{-- One project as a full-width stage. Its 3D stack is the first picture on top of the technologies it was built with. --}}
@props(['project', 'tech', 'known'])

@php $layers = $tech->take(5)->values(); @endphp

<article class="stage" data-stage>
    <div class="stage-panel">
        <div class="stage-text">
            @if($project->date_completed)
                <p class="text-sm font-medium t-low mb-4">Completed {{ $project->date_completed->format('F Y') }}</p>
            @endif
            <h3 class="text-3xl md:text-4xl xl:text-5xl font-extrabold t-hi leading-[1.05] break-words">{{ $project->title }}</h3>
            <p class="mt-5 text-lg leading-relaxed">{{ Str::limit($project->description, 230) }}</p>
            <div class="mt-8 flex flex-wrap gap-3">
                <button type="button" data-sheet="project-{{ $project->id }}" class="px-6 py-3 font-semibold rounded-full btn-solid">See details</button>
                @if($project->live_demo_url)<a href="{{ $project->live_demo_url }}" target="_blank" rel="noopener" class="px-6 py-3 font-semibold rounded-full btn-ghost">Live demo</a>@endif
                @if($project->source_code_url)<a href="{{ $project->source_code_url }}" target="_blank" rel="noopener" class="px-6 py-3 font-semibold rounded-full btn-ghost"><i class="fab fa-github mr-2"></i>Source code</a>@endif
            </div>
        </div>

        <div class="stage-view" aria-hidden="true">
            <div class="stack" style="--count: {{ $layers->count() }}">
                <div class="layer layer-screen" style="--level: {{ $layers->count() }}; --turn: 0">
                    <div class="layer-bar"><i></i><i></i><i></i></div>
                    @if(! empty($project->images[0]))
                        <img src="{{ asset($project->images[0]) }}" alt="" loading="lazy">
                    @else
                        <strong class="display">{{ $project->title }}</strong>
                    @endif
                </div>
                @foreach($layers as $name)
                    <div class="layer" style="--level: {{ $layers->count() - $loop->iteration }}; --turn: {{ $loop->iteration }}">
                        <span>@if($skill = $known->get(Str::lower($name)))<x-public.skill-icon :skill="$skill" />@endif{{ $name }}</span>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</article>
