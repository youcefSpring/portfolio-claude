<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\RespondsToCrud;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreTagRequest;
use App\Models\Tag;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TagController extends Controller
{
    use RespondsToCrud;

    public function index(Request $request): View|JsonResponse
    {
        $query = Tag::withCount(['projects', 'blogPosts', 'publications']);

        if ($search = $request->string('search')->trim()->value()) {
            $query->where(fn ($q) => $q->where('name', 'like', "%{$search}%")
                ->orWhere('slug', 'like', "%{$search}%"));
        }

        if ($request->input('usage') === 'unused') {
            $query->unused();
        } elseif ($request->input('usage') === 'used') {
            $query->used();
        }

        match ($request->input('sort')) {
            'newest' => $query->orderByDesc('created_at'),
            'usage' => $query->orderByRaw('projects_count + blog_posts_count + publications_count desc'),
            default => null,
        };

        $data = [
            'tags' => $query->orderBy('name')->paginate(20)->withQueryString(),
            'totalCount' => Tag::count(),
            'unusedCount' => Tag::unused()->count(),
        ];

        return $request->ajax()
            ? $this->fragment('admin.tags._list', $data)
            : view('admin.tags.index', $data);
    }

    public function create(Request $request): JsonResponse|RedirectResponse
    {
        return $request->ajax()
            ? $this->fragment('admin.tags._form', ['tag' => new Tag], 'Add tag')
            : $this->openOnIndex('admin.tags.index', 'create');
    }

    public function store(StoreTagRequest $request): JsonResponse|RedirectResponse
    {
        Tag::create($request->validated());

        return $this->outcome($request, 'admin.tags.index', 'Tag created successfully.');
    }

    public function show(Request $request, Tag $tag): JsonResponse|RedirectResponse
    {
        return $request->ajax()
            ? $this->fragment('admin.tags._panel', ['tag' => $tag->load(['projects', 'blogPosts', 'publications'])], $tag->name)
            : $this->openOnIndex('admin.tags.index', 'show:' . $tag->slug);
    }

    public function edit(Request $request, Tag $tag): JsonResponse|RedirectResponse
    {
        return $request->ajax()
            ? $this->fragment('admin.tags._form', ['tag' => $tag], 'Edit tag')
            : $this->openOnIndex('admin.tags.index', 'edit:' . $tag->slug);
    }

    public function update(StoreTagRequest $request, Tag $tag): JsonResponse|RedirectResponse
    {
        $tag->update($request->validated());

        return $this->outcome($request, 'admin.tags.index', 'Tag updated successfully.');
    }

    public function destroy(Request $request, Tag $tag): JsonResponse|RedirectResponse
    {
        if (Tag::used()->whereKey($tag->id)->exists()) {
            return $this->outcome($request, 'admin.tags.index', 'Cannot delete tag that is still in use.', ok: false);
        }

        $tag->delete();

        return $this->outcome($request, 'admin.tags.index', 'Tag deleted successfully.');
    }

    public function bulkDeleteUnused(Request $request): JsonResponse|RedirectResponse
    {
        $deleted = Tag::unused()->delete();

        return $this->outcome($request, 'admin.tags.index', $deleted
            ? "Successfully deleted {$deleted} unused tag(s)."
            : 'No unused tags found to delete.');
    }
}
