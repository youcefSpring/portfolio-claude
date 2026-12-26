@extends('layouts.public')

@section('title', 'Contact')

@php
    $contacts = $teacher ? array_filter([
        ['fas fa-envelope', $teacher->email, 'mailto:' . $teacher->email],
        ['fas fa-phone', $teacher->phone, 'tel:' . preg_replace('/[^+\d]/', '', (string) $teacher->phone)],
        ['fab fa-linkedin', $teacher->linkedin ? 'LinkedIn' : null, $teacher->linkedin],
        ['fab fa-github', $teacher->github ? 'GitHub' : null, $teacher->github],
        ['fas fa-graduation-cap', $teacher->google_scholar ? 'Google Scholar' : null, $teacher->google_scholar],
    ], fn ($contact) => $contact[1]) : [];
@endphp

@section('content')
<x-public.page-header eyebrow="Contact" title="Get in touch" width="max-w-5xl">
    <p class="mt-4 t-mid max-w-xl">A project, a course, a research idea: send a message and I will reply by email.</p>
</x-public.page-header>

<section class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 pb-20 grid lg:grid-cols-3 gap-10 items-start">
    <div class="lg:col-span-2">
        @if(session('success'))
            <p role="status" class="pill rounded-2xl px-5 py-4 mb-6 text-sm font-medium"><i class="fas fa-check-circle mr-2"></i>{{ session('success') }}</p>
        @endif
        @if(session('error'))
            <p role="alert" class="rounded-2xl px-5 py-4 mb-6 text-sm font-medium border border-red-500/40 text-red-500">{{ session('error') }}</p>
        @endif

        <form method="POST" action="{{ route('contact.store') }}" class="card rounded-2xl p-6 lg:p-8 grid sm:grid-cols-2 gap-5">
            @csrf
            @foreach([['name', 'Your name', 'text', 'name', ''], ['email', 'Email', 'email', 'email', ''], ['subject', 'Subject', 'text', 'off', 'sm:col-span-2']] as [$name, $label, $type, $autocomplete, $span])
                <div class="{{ $span }}">
                    <label for="{{ $name }}" class="block text-sm font-semibold t-hi mb-2">{{ $label }}</label>
                    <input type="{{ $type }}" id="{{ $name }}" name="{{ $name }}" value="{{ old($name) }}" required maxlength="255" autocomplete="{{ $autocomplete }}" class="field w-full">
                    @error($name)<p class="mt-1 text-sm text-red-500">{{ $message }}</p>@enderror
                </div>
            @endforeach
            <div class="sm:col-span-2">
                <label for="message" class="block text-sm font-semibold t-hi mb-2">Message</label>
                <textarea id="message" name="message" rows="6" required minlength="10" maxlength="5000" class="field w-full">{{ old('message') }}</textarea>
                @error('message')<p class="mt-1 text-sm text-red-500">{{ $message }}</p>@enderror
            </div>
            {{-- Spam trap: people never see this field --}}
            <div class="hidden" aria-hidden="true"><input type="text" name="website" tabindex="-1" autocomplete="off"></div>
            <div class="sm:col-span-2">
                <button type="submit" class="px-8 py-3 text-sm font-semibold rounded-full btn-solid">Send message</button>
            </div>
        </form>
    </div>

    @if($contacts)
        <aside class="card rounded-2xl p-6 space-y-4 text-sm">
            @foreach($contacts as [$icon, $text, $url])
                <a href="{{ $url }}" @if(Str::startsWith($url, 'http')) target="_blank" rel="noopener" @endif class="flex items-center gap-3 t-mid hover-hi break-all"><i class="{{ $icon }} accent w-5 text-center shrink-0"></i>{{ $text }}</a>
            @endforeach
        </aside>
    @endif
</section>
@endsection
