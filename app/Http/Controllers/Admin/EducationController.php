<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\RespondsToCrud;
use App\Http\Controllers\Controller;
use App\Models\Education;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EducationController extends Controller
{
    use RespondsToCrud;

    public function index(Request $request): View|JsonResponse
    {
        $data = ['entries' => Education::orderByDesc('is_current')->orderByDesc('start_date')->get()];

        return $request->ajax()
            ? $this->fragment('admin.education._list', $data)
            : view('admin.education.index', $data);
    }

    public function create(Request $request): JsonResponse|RedirectResponse
    {
        return $request->ajax()
            ? $this->fragment('admin.education._form', ['education' => new Education], 'Add education')
            : $this->openOnIndex('admin.education.index', 'create');
    }

    public function show(Request $request, Education $education): JsonResponse|RedirectResponse
    {
        return $request->ajax()
            ? $this->fragment('admin.education._panel', ['education' => $education], $education->degree)
            : $this->openOnIndex('admin.education.index', 'show:' . $education->getRouteKey());
    }

    public function edit(Request $request, Education $education): JsonResponse|RedirectResponse
    {
        return $request->ajax()
            ? $this->fragment('admin.education._form', ['education' => $education], 'Edit education')
            : $this->openOnIndex('admin.education.index', 'edit:' . $education->getRouteKey());
    }

    public function store(Request $request): JsonResponse|RedirectResponse
    {
        Education::create($this->validated($request) + ['user_id' => $request->user()->id]);

        return $this->outcome($request, 'admin.education.index', 'Education entry created successfully.');
    }

    public function update(Request $request, Education $education): JsonResponse|RedirectResponse
    {
        $education->update($this->validated($request));

        return $this->outcome($request, 'admin.education.index', 'Education entry updated successfully.');
    }

    public function destroy(Request $request, Education $education): JsonResponse|RedirectResponse
    {
        $education->delete();

        return $this->outcome($request, 'admin.education.index', 'Education entry deleted successfully.');
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'degree' => ['required', 'string', 'max:255'],
            'field_of_study' => ['required', 'string', 'max:255'],
            'institution' => ['required', 'string', 'max:255'],
            'location' => ['nullable', 'string', 'max:255'],
            'grade' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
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
