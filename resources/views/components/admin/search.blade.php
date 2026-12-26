@props(['placeholder' => 'Search'])

<div class="relative flex-1">
    <i class="fas fa-search absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-sm"></i>
    <input type="search" name="search" value="{{ request('search') }}" placeholder="{{ $placeholder }}" aria-label="{{ $placeholder }}"
           class="w-full pl-9 pr-3 py-2 bg-white border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
</div>
