<x-admin.crud-form :action="$tag->exists ? route('admin.tags.update', $tag) : route('admin.tags.store')"
                   :method="$tag->exists ? 'PUT' : 'POST'"
                   :submit="$tag->exists ? 'Save changes' : 'Create tag'">
    <div data-field>
        <label for="tag-name" class="block text-sm font-medium text-gray-700 mb-2">Name</label>
        <input type="text" id="tag-name" name="name" value="{{ $tag->name }}" maxlength="100" required autofocus autocomplete="off" placeholder="Machine Learning"
               class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
    </div>
    <div data-field>
        <label for="tag-slug" class="block text-sm font-medium text-gray-700 mb-2">Slug <span class="font-normal text-gray-500">(used in links)</span></label>
        <input type="text" id="tag-slug" name="slug" value="{{ $tag->slug }}" maxlength="100" autocomplete="off" placeholder="Leave empty to create it from the name"
               class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
    </div>
</x-admin.crud-form>
