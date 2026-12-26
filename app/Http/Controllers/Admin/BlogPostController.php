<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\RespondsToCrud;
use App\Http\Controllers\Admin\Concerns\StoresPublicFiles;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreBlogPostRequest;
use App\Models\BlogPost;
use App\Models\Tag;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\View\View;

class BlogPostController extends Controller
{
    use RespondsToCrud, StoresPublicFiles;

    public function index(Request $request): View|JsonResponse
    {
        $data = ['posts' => BlogPost::query()
            ->when($request->input('search'), fn ($query, $search) => $query->where(fn ($q) => $q
                ->where('title', 'like', "%{$search}%")
                ->orWhere('content', 'like', "%{$search}%")))
            ->when($request->input('status'), fn ($query, $status) => $query->where('status', $status))
            ->orderByDesc('created_at')->paginate(15)->withQueryString()];

        return $request->ajax()
            ? $this->fragment('admin.blog._list', $data)
            : view('admin.blog.index', $data);
    }

    public function create(Request $request): JsonResponse|RedirectResponse
    {
        return $request->ajax()
            ? $this->fragment('admin.blog._form', ['blog' => new BlogPost] + $this->formOptions(), 'Add post')
            : $this->openOnIndex('admin.blog.index', 'create');
    }

    public function show(Request $request, BlogPost $blog): JsonResponse|RedirectResponse
    {
        return $request->ajax()
            ? $this->fragment('admin.blog._panel', ['blog' => $blog->load('tags')], $blog->title)
            : $this->openOnIndex('admin.blog.index', 'show:' . $blog->getRouteKey());
    }

    public function edit(Request $request, BlogPost $blog): JsonResponse|RedirectResponse
    {
        return $request->ajax()
            ? $this->fragment('admin.blog._form', ['blog' => $blog] + $this->formOptions(), 'Edit post')
            : $this->openOnIndex('admin.blog.index', 'edit:' . $blog->getRouteKey());
    }

    public function store(StoreBlogPostRequest $request): JsonResponse|RedirectResponse
    {
        $post = BlogPost::create($this->attributes($request) + ['user_id' => $request->user()->id]);
        $post->tags()->sync($request->input('tag_ids') ?: []);

        return $this->outcome($request, 'admin.blog.index', 'Blog post created successfully.');
    }

    public function update(StoreBlogPostRequest $request, BlogPost $blog): JsonResponse|RedirectResponse
    {
        $blog->update($this->attributes($request, $blog));

        if ($request->has('tag_ids')) {
            $blog->tags()->sync($request->input('tag_ids') ?: []);
        }

        return $this->outcome($request, 'admin.blog.index', 'Blog post updated successfully.');
    }

    public function destroy(Request $request, BlogPost $blog): JsonResponse|RedirectResponse
    {
        $this->deletePublicFile($blog->featured_image);
        $blog->tags()->detach();
        $blog->delete();

        return $this->outcome($request, 'admin.blog.index', 'Blog post deleted successfully.');
    }

    private function formOptions(): array
    {
        return ['tags' => Tag::orderBy('name')->get()];
    }

    private function attributes(StoreBlogPostRequest $request, ?BlogPost $blog = null): array
    {
        $data = Arr::except($request->validated(), ['tag_ids', 'featured_image']);

        if ($request->hasFile('featured_image')) {
            $this->deletePublicFile($blog?->featured_image);
            $data['featured_image'] = $request->file('featured_image')->store('images/blog', 'public');
        } elseif ($request->boolean('remove_featured_image')) {
            $this->deletePublicFile($blog?->featured_image);
            $data['featured_image'] = null;
        }

        return $data;
    }
}
