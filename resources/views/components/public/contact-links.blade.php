@props(['owner'])

@php
    $links = $owner ? array_filter([
        ['fas fa-envelope', $owner->email, 'mailto:' . $owner->email],
        ['fas fa-phone', $owner->phone, 'tel:' . preg_replace('/[^+\d]/', '', (string) $owner->phone)],
        ['fab fa-github', $owner->github ? 'GitHub' : null, $owner->github],
        ['fab fa-linkedin', $owner->linkedin ? 'LinkedIn' : null, $owner->linkedin],
        ['fas fa-graduation-cap', $owner->google_scholar ? 'Google Scholar' : null, $owner->google_scholar],
        ['fab fa-researchgate', $owner->researchgate ? 'ResearchGate' : null, $owner->researchgate],
        ['fab fa-twitter', $owner->twitter ? 'Twitter' : null, $owner->twitter],
    ], fn ($link) => $link[1]) : [];
@endphp

<ul {{ $attributes->class('space-y-4') }}>
    @foreach($links as [$icon, $text, $url])
        <li><a href="{{ $url }}" @if(Str::startsWith($url, 'http')) target="_blank" rel="noopener" @endif class="inline-flex items-center gap-3 t-mid hover-hi break-all"><i class="{{ $icon }} accent w-5 text-center shrink-0"></i>{{ $text }}</a></li>
    @endforeach
</ul>
