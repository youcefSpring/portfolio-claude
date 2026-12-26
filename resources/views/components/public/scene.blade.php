{{-- A small decorative animation, drawn by public/js/scenes.js. words = real content shown inside it. --}}
@props(['name', 'words' => []])

<canvas data-scene="{{ $name }}" data-words="{{ collect($words)->filter()->values()->toJson() }}" aria-hidden="true" {{ $attributes->class('scene') }}></canvas>
