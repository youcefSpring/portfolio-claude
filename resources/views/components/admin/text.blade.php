@props(['title', 'value'])

@if(filled($value))
    <section>
        <h3 class="text-sm font-semibold text-gray-900 mb-2">{{ $title }}</h3>
        <p class="text-sm text-gray-700 leading-relaxed whitespace-pre-line break-words">{{ $value }}</p>
    </section>
@endif
