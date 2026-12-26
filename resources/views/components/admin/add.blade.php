@props(['url'])

<a href="{{ $url }}" data-crud-form class="inline-flex items-center px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors font-medium"><i class="fas fa-plus mr-2"></i>{{ $slot }}</a>
