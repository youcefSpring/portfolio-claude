<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\RespondsToCrud;
use App\Http\Controllers\Admin\Concerns\StoresPublicFiles;
use App\Http\Controllers\Controller;
use App\Models\Skill;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SkillController extends Controller
{
    use RespondsToCrud, StoresPublicFiles;

    public function index(Request $request): View|JsonResponse
    {
        $data = ['skills' => Skill::query()
            ->when($request->input('search'), fn ($query, $search) => $query->where(fn ($q) => $q
                ->where('name', 'like', "%{$search}%")
                ->orWhere('description', 'like', "%{$search}%")))
            ->when($request->input('show') === 'featured', fn ($query) => $query->featured())
            ->ordered()
            ->paginate(24)
            ->withQueryString()];

        return $request->ajax()
            ? $this->fragment('admin.skills._list', $data)
            : view('admin.skills.index', $data);
    }

    public function create(Request $request): JsonResponse|RedirectResponse
    {
        return $request->ajax()
            ? $this->fragment('admin.skills._form', ['skill' => new Skill], 'Add skill')
            : $this->openOnIndex('admin.skills.index', 'create');
    }

    public function show(Request $request, Skill $skill): JsonResponse|RedirectResponse
    {
        return $request->ajax()
            ? $this->fragment('admin.skills._panel', ['skill' => $skill->load('projects')], $skill->name)
            : $this->openOnIndex('admin.skills.index', 'show:' . $skill->getRouteKey());
    }

    public function edit(Request $request, Skill $skill): JsonResponse|RedirectResponse
    {
        return $request->ajax()
            ? $this->fragment('admin.skills._form', ['skill' => $skill], 'Edit skill')
            : $this->openOnIndex('admin.skills.index', 'edit:' . $skill->getRouteKey());
    }

    public function store(Request $request): JsonResponse|RedirectResponse
    {
        Skill::create($this->validated($request) + ['proficiency_level' => 3, 'category' => 'other', 'sort_order' => 0]);

        return $this->outcome($request, 'admin.skills.index', 'Skill created successfully.');
    }

    public function update(Request $request, Skill $skill): JsonResponse|RedirectResponse
    {
        $skill->update($this->validated($request, $skill));

        return $this->outcome($request, 'admin.skills.index', 'Skill updated successfully.');
    }

    public function destroy(Request $request, Skill $skill): JsonResponse|RedirectResponse
    {
        $this->deletePublicFile($skill->logo);
        $skill->delete();

        return $this->outcome($request, 'admin.skills.index', 'Skill deleted successfully.');
    }

    private function validated(Request $request, ?Skill $skill = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('skills')->ignore($skill)],
            'slug' => ['nullable', 'string', 'max:255', Rule::unique('skills')->ignore($skill)],
            'description' => ['nullable', 'string'],
            'category' => ['nullable', 'in:programming,framework,database,tool,design,soft_skill,other'],
            'proficiency_level' => ['nullable', 'integer', 'min:1', 'max:5'],
            'icon' => ['nullable', 'string', 'max:255'],
            'logo' => ['nullable', 'image', 'mimes:jpeg,jpg,png,gif,svg,webp', 'max:2048'],
            'simple_icon' => ['nullable', 'string', 'max:255'],
            'color' => ['nullable', 'string', 'max:7', 'regex:/^#[a-fA-F0-9]{6}$/'],
            'years_experience' => ['nullable', 'integer', 'min:0', 'max:50'],
            'sort_order' => ['nullable', 'integer'],
        ]);

        // These columns cannot be empty: keep the current value, or the default
        foreach (['category', 'proficiency_level', 'sort_order'] as $column) {
            if (! isset($data[$column])) {
                unset($data[$column]);
            }
        }

        $data['slug'] = ($data['slug'] ?? null) ?: ($skill?->slug ?: Str::slug($data['name']));
        $data['is_featured'] = $request->boolean('is_featured');

        if ($request->hasFile('logo')) {
            $this->deletePublicFile($skill?->logo);
            $data['logo'] = $this->storePublicFile($request->file('logo'), 'images/skills');
        } elseif ($request->boolean('remove_logo')) {
            $this->deletePublicFile($skill?->logo);
            $data['logo'] = null;
        }

        return $data;
    }
}
