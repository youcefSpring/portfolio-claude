{{-- A Linux terminal introducing the site owner. "$ " starts a command, anything else is its output. --}}
@props(['owner'])

@php
    $skills = \App\Models\Skill::featured()->ordered()->pluck('name');
    $latest = $owner->experiences->sortByDesc('start_date')->first();
    $lines = ['$ whoami', $owner->name];
    if ($owner->title) {
        array_push($lines, '$ cat role.txt', $owner->title);
    }
    if ($skills->isNotEmpty()) {
        array_push($lines, '$ ls skills/', $skills->map(fn ($skill) => str_replace(' ', '-', $skill))->join('  '));
    }
    if ($latest) {
        array_push($lines, '$ tail -n 1 career.log', collect([$latest->start_date?->format('Y-m'), $latest->position, $latest->company ? '@ ' . $latest->company : null])->filter()->join(' '));
    }
@endphp

<x-public.scene name="shell" :words="$lines" {{ $attributes }} />
