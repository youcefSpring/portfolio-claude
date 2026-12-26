<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\RespondsToCrud;
use App\Http\Controllers\Controller;
use App\Models\Experience;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ExperienceController extends Controller
{
    use RespondsToCrud;

    public function index(Request $request): View|JsonResponse
    {
        $data = ['entries' => Experience::orderByDesc('is_current')->orderByDesc('start_date')->get()];

        return $request->ajax()
            ? $this->fragment('admin.experiences._list', $data)
            : view('admin.experiences.index', $data);
    }

    public function create(Request $request): JsonResponse|RedirectResponse
    {
        return $request->ajax()
            ? $this->fragment('admin.experiences._form', ['experience' => new Experience], 'Add experience')
            : $this->openOnIndex('admin.experiences.index', 'create');
    }

    public function show(Request $request, Experience $experience): JsonResponse|RedirectResponse
    {
        return $request->ajax()
            ? $this->fragment('admin.experiences._panel', ['experience' => $experience], $experience->position)
            : $this->openOnIndex('admin.experiences.index', 'show:' . $experience->getRouteKey());
    }

    public function edit(Request $request, Experience $experience): JsonResponse|RedirectResponse
    {
        return $request->ajax()
            ? $this->fragment('admin.experiences._form', ['experience' => $experience], 'Edit experience')
            : $this->openOnIndex('admin.experiences.index', 'edit:' . $experience->getRouteKey());
    }

    public function store(Request $request): JsonResponse|RedirectResponse
    {
        Experience::create($this->validated($request) + ['user_id' => $request->user()->id]);

        return $this->outcome($request, 'admin.experiences.index', 'Experience entry created successfully.');
    }

    public function update(Request $request, Experience $experience): JsonResponse|RedirectResponse
    {
        $experience->update($this->validated($request));

        return $this->outcome($request, 'admin.experiences.index', 'Experience entry updated successfully.');
    }

    public function destroy(Request $request, Experience $experience): JsonResponse|RedirectResponse
    {
        $experience->delete();

        return $this->outcome($request, 'admin.experiences.index', 'Experience entry deleted successfully.');
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'position' => ['required', 'string', 'max:255'],
            'company' => ['required', 'string', 'max:255'],
            'location' => ['nullable', 'string', 'max:255'],
            'employment_type' => ['nullable', 'in:full-time,part-time,contract,freelance,internship'],
            'description' => ['required', 'string', 'max:5000'],
            'start_date' => ['required', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
        ]);

        $data['is_current'] = $request->boolean('is_current');

        if ($data['is_current']) {
            $data['end_date'] = null;
        }

        return $data;
    }
}
