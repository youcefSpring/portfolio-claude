{{-- Uploaded logo, else brand logo, else icon --}}
@props(['skill'])

@if($skill->logo)
    <img src="{{ $skill->logo_url }}" alt="" class="w-6 h-6 object-contain">
@elseif($skill->simple_icon)
    <img src="https://cdn.jsdelivr.net/npm/simple-icons@latest/icons/{{ $skill->simple_icon }}.svg" alt="" class="w-6 h-6 object-contain logo-mono">
@elseif($skill->icon)
    <i class="{{ Str::startsWith($skill->icon, ['fas ', 'fab ', 'far ', 'bi ']) ? $skill->icon : 'fas ' . $skill->icon }} accent w-6 text-center"></i>
@else
    <i class="fas fa-code accent w-6 text-center"></i>
@endif
