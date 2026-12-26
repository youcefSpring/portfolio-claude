@props(['title', 'items'])

@if($items->count())
    <section>
        <h3 class="text-sm font-semibold text-gray-900 mb-2">{{ $title }}</h3>
        <div class="flex flex-wrap gap-2">@foreach($items as $item)<x-admin.badge color="blue">{{ $item->name }}</x-admin.badge>@endforeach</div>
    </section>
@endif
