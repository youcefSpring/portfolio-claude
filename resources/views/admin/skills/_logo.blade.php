<span class="shrink-0 w-10 h-10 rounded-lg bg-gray-50 border border-gray-200 flex items-center justify-center">
    @if($skill->logo)<img src="{{ $skill->logo_url }}" alt="" class="w-6 h-6 object-contain">
    @elseif($skill->simple_icon)<img src="https://cdn.jsdelivr.net/npm/simple-icons@latest/icons/{{ $skill->simple_icon }}.svg" alt="" loading="lazy" class="w-6 h-6 object-contain">
    @else<i class="fas fa-code text-gray-400"></i>@endif
</span>
