@extends('layouts.public')

@section('title', 'Contact')

@section('content')
<x-public.page-header scene="mail" :words="[Str::afterLast($teacher->name ?? 'me', ' ')]" title="Get in touch" width="max-w-5xl">
    <p class="mt-4 t-mid max-w-xl">A project, a course, a research idea: send a message and I will reply by email.</p>
</x-public.page-header>

<section class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 pb-20 grid lg:grid-cols-3 gap-10 items-start">
    <div class="lg:col-span-2"><x-public.contact-form /></div>
    <x-public.contact-links :owner="$teacher" />
</section>
@endsection
