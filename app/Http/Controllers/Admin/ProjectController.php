<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\RespondsToCrud;
use App\Http\Controllers\Admin\Concerns\StoresPublicFiles;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreProjectRequest;
use App\Http\Requests\Admin\UpdateProjectRequest;
use App\Models\Project;
use App\Models\Skill;
use App\Models\Tag;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\View\View;

class ProjectController extends Controller
{
    use RespondsToCrud, StoresPublicFiles;

    public function index(Request $request): View|JsonResponse
    {
        $query = Project::with(['tags', 'skills'])
            ->when($request->input('search'), fn ($query, $search) => $query->where(fn ($q) => $q
                ->where('title', 'like', "%{$search}%")
                ->orWhere('description', 'like', "%{$search}%")))
            ->when($request->input('tag'), fn ($query, $tag) => $query->whereHas('tags', fn ($q) => $q->where('tags.id', $tag)))
            ->when($request->input('skill'), fn ($query, $skill) => $query->whereHas('skills', fn ($q) => $q->where('skills.id', $skill)));

        // Counts follow the other filters, so each tab shows what it would list
        $counts = (clone $query)->toBase()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        $data = [
            'counts' => $counts->all() + ['' => $counts->sum()],
            'projects' => $query->when($request->input('status'), fn ($query, $status) => $query->where('status', $status))
                ->latest()->paginate(15)->withQueryString(),
        ] + $this->formOptions();

        return $request->ajax()
            ? $this->fragment('admin.projects._list', $data)
            : view('admin.projects.index', $data);
    }

    public function create(Request $request): JsonResponse|RedirectResponse
    {
        return $request->ajax()
            ? $this->fragment('admin.projects._form', ['project' => new Project] + $this->formOptions(), 'Add project')
            : $this->openOnIndex('admin.projects.index', 'create');
    }

    public function show(Request $request, Project $project): JsonResponse|RedirectResponse
    {
        return $request->ajax()
            ? $this->fragment('admin.projects._panel', ['project' => $project->load(['tags', 'skills'])], $project->title)
            : $this->openOnIndex('admin.projects.index', 'show:' . $project->getRouteKey());
    }

    public function edit(Request $request, Project $project): JsonResponse|RedirectResponse
    {
        return $request->ajax()
            ? $this->fragment('admin.projects._form', ['project' => $project] + $this->formOptions(), 'Edit project')
            : $this->openOnIndex('admin.projects.index', 'edit:' . $project->getRouteKey());
    }

    public function store(StoreProjectRequest $request): JsonResponse|RedirectResponse
    {
        $project = Project::create($this->attributes($request) + ['user_id' => $request->user()->id]);
        $this->syncRelations($request, $project);

        return $this->outcome($request, 'admin.projects.index', 'Project created successfully.');
    }

    public function update(UpdateProjectRequest $request, Project $project): JsonResponse|RedirectResponse
    {
        $project->update($this->attributes($request, $project));
        $this->syncRelations($request, $project);

        return $this->outcome($request, 'admin.projects.index', 'Project updated successfully.');
    }

    public function destroy(Request $request, Project $project): JsonResponse|RedirectResponse
    {
        array_map($this->deletePublicFile(...), $project->images ?? []);
        $project->tags()->detach();
        $project->skills()->detach();
        $project->delete();

        return $this->outcome($request, 'admin.projects.index', 'Project deleted successfully.');
    }

    private function formOptions(): array
    {
        return ['tags' => Tag::orderBy('name')->get(), 'skills' => Skill::ordered()->get()];
    }

    /**
     * Column values. New pictures are added to the existing ones; only those
     * ticked for removal are deleted.
     */
    private function attributes(StoreProjectRequest|UpdateProjectRequest $request, ?Project $project = null): array
    {
        $data = Arr::except($request->validated(), ['tag_ids', 'skill_ids', 'images']);
        $images = $project->images ?? [];

        $removed = array_intersect($images, (array) $request->input('remove_images'));
        array_map($this->deletePublicFile(...), $removed);

        $added = array_map(fn ($image) => $this->storePublicFile($image, 'images/projects'), $request->file('images', []));
        $data['images'] = [...array_diff($images, $removed), ...$added];

        return $data;
    }

    private function syncRelations(Request $request, Project $project): void
    {
        foreach (['tag_ids' => $project->tags(), 'skill_ids' => $project->skills()] as $field => $relation) {
            if ($request->has($field)) {
                $relation->sync($request->input($field) ?: []);
            }
        }
    }
}
