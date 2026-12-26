{{-- A form shown inside the CRUD modal. Pass method="PUT" when editing. --}}
@props(['action', 'method' => 'POST', 'submit' => 'Save'])

<form method="POST" action="{{ $action }}" enctype="multipart/form-data" data-crud-save novalidate class="flex flex-col min-h-0">
    @csrf
    @method($method)
    <div data-fields class="px-6 py-5 space-y-5 overflow-y-auto">{{ $slot }}</div>
    <div class="flex justify-end gap-3 px-6 py-4 border-t border-gray-100 shrink-0">
        <button type="button" data-close class="px-4 py-2 text-gray-700 rounded-lg hover:bg-gray-100 font-medium">Cancel</button>
        <button type="submit" class="inline-flex items-center px-5 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors font-medium disabled:opacity-60">{{ $submit }}</button>
    </div>
</form>
