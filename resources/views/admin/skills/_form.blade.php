@php
    $iconChoices = [
        'php', 'laravel', 'javascript', 'typescript', 'nodedotjs', 'react', 'vuedotjs', 'angular',
        'nextdotjs', 'nuxt', 'svelte', 'tailwindcss', 'bootstrap', 'html5', 'css3', 'sass',
        'python', 'django', 'flask', 'java', 'spring', 'kotlin', 'swift', 'dart', 'flutter',
        'go', 'rust', 'c', 'cplusplus', 'csharp', 'dotnet', 'ruby', 'rubyonrails',
        'mysql', 'postgresql', 'sqlite', 'mongodb', 'redis', 'elasticsearch', 'firebase', 'supabase',
        'docker', 'kubernetes', 'git', 'github', 'gitlab', 'linux', 'ubuntu', 'nginx', 'apache',
        'amazonaws', 'googlecloud', 'microsoftazure', 'vercel', 'netlify',
        'figma', 'adobephotoshop', 'adobeillustrator', 'blender',
        'openai', 'tensorflow', 'pytorch', 'pandas', 'numpy', 'jupyter',
        'graphql', 'postman', 'jira', 'slack', 'notion', 'wordpress', 'shopify',
    ];
@endphp

<x-admin.crud-form :action="$skill->exists ? route('admin.skills.update', $skill) : route('admin.skills.store')"
                   :method="$skill->exists ? 'PUT' : 'POST'"
                   :submit="$skill->exists ? 'Save changes' : 'Create skill'">
    <x-admin.field name="name" label="Name" :value="$skill->name" required autofocus autocomplete="off" />
    <x-admin.toggle name="is_featured" label="Show on the homepage" :checked="$skill->is_featured" />

    <fieldset data-field>
        <legend class="text-sm font-medium text-gray-700 mb-2">Logo <span class="font-normal text-gray-500">(optional)</span></legend>
        <input type="hidden" name="simple_icon" value="{{ $skill->simple_icon }}">
        <input type="search" data-logo-search placeholder="Find a logo: php, react, docker…" aria-label="Find a logo" class="w-full px-3 py-2 mb-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
        <div class="grid grid-cols-6 sm:grid-cols-8 gap-1.5 max-h-44 overflow-y-auto p-2 border border-gray-200 rounded-lg">
            <button type="button" data-logo="" aria-pressed="{{ $skill->simple_icon ? 'false' : 'true' }}" class="p-2 rounded-lg border border-transparent text-xs text-gray-500 hover:bg-gray-100 aria-pressed:border-blue-500 aria-pressed:bg-blue-50">None</button>
            @foreach($iconChoices as $slug)
                <button type="button" data-logo="{{ $slug }}" title="{{ $slug }}" aria-pressed="{{ $skill->simple_icon === $slug ? 'true' : 'false' }}" class="p-2 rounded-lg border border-transparent flex justify-center hover:bg-gray-100 aria-pressed:border-blue-500 aria-pressed:bg-blue-50">
                    <img src="https://cdn.jsdelivr.net/npm/simple-icons@latest/icons/{{ $slug }}.svg" alt="{{ $slug }}" loading="lazy" class="w-6 h-6 object-contain">
                </button>
            @endforeach
        </div>
    </fieldset>
    <x-admin.images name="logo" label="Or upload a logo" remove="remove_logo" :current="$skill->logo ? [$skill->logo_url] : []" hint="Used instead of the picked logo. PNG, SVG, JPG or WEBP, up to 2 MB." />
</x-admin.crud-form>
