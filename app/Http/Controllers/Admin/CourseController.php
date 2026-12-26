<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\RespondsToCrud;
use App\Http\Controllers\Admin\Concerns\StoresPublicFiles;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreCourseRequest;
use App\Http\Requests\Admin\UpdateCourseRequest;
use App\Models\Course;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\View\View;

class CourseController extends Controller
{
    use RespondsToCrud, StoresPublicFiles;

    public function index(Request $request): View|JsonResponse
    {
        $data = ['courses' => Course::query()
            ->when($request->input('search'), fn ($query, $search) => $query->where(fn ($q) => $q
                ->where('title', 'like', "%{$search}%")
                ->orWhere('description', 'like', "%{$search}%")))
            ->when($request->input('status'), fn ($query, $status) => $query->where('status', $status))
            ->latest()->paginate(15)->withQueryString()];

        return $request->ajax()
            ? $this->fragment('admin.courses._list', $data)
            : view('admin.courses.index', $data);
    }

    public function create(Request $request): JsonResponse|RedirectResponse
    {
        return $request->ajax()
            ? $this->fragment('admin.courses._form', ['course' => new Course], 'Add course')
            : $this->openOnIndex('admin.courses.index', 'create');
    }

    public function show(Request $request, Course $course): JsonResponse|RedirectResponse
    {
        return $request->ajax()
            ? $this->fragment('admin.courses._panel', ['course' => $course], $course->title)
            : $this->openOnIndex('admin.courses.index', 'show:' . $course->getRouteKey());
    }

    public function edit(Request $request, Course $course): JsonResponse|RedirectResponse
    {
        return $request->ajax()
            ? $this->fragment('admin.courses._form', ['course' => $course], 'Edit course')
            : $this->openOnIndex('admin.courses.index', 'edit:' . $course->getRouteKey());
    }

    public function store(StoreCourseRequest $request): JsonResponse|RedirectResponse
    {
        Course::create($this->attributes($request) + ['user_id' => $request->user()->id]);

        return $this->outcome($request, 'admin.courses.index', 'Course created successfully.');
    }

    public function update(UpdateCourseRequest $request, Course $course): JsonResponse|RedirectResponse
    {
        $course->update($this->attributes($request, $course));

        return $this->outcome($request, 'admin.courses.index', 'Course updated successfully.');
    }

    public function destroy(Request $request, Course $course): JsonResponse|RedirectResponse
    {
        $this->deletePublicFile($course->image);
        $this->deletePublicFile($course->syllabus_file_path);
        $course->delete();

        return $this->outcome($request, 'admin.courses.index', 'Course deleted successfully.');
    }

    private function attributes(StoreCourseRequest|UpdateCourseRequest $request, ?Course $course = null): array
    {
        $data = Arr::except($request->validated(), ['image', 'syllabus_file']);

        // Columns that cannot be empty keep their current value or default
        foreach (['status', 'is_active', 'is_featured', 'is_published'] as $column) {
            if (! isset($data[$column])) {
                unset($data[$column]);
            }
        }

        if (isset($data['status'])) {
            $data['is_active'] = $data['status'] === 'active';
        }

        if ($request->hasFile('image')) {
            $this->deletePublicFile($course?->image);
            $data['image'] = $this->storePublicFile($request->file('image'), 'images/courses');
        } elseif ($request->boolean('remove_image')) {
            $this->deletePublicFile($course?->image);
            $data['image'] = null;
        }

        if ($request->hasFile('syllabus_file')) {
            $this->deletePublicFile($course?->syllabus_file_path);
            $data['syllabus_file_path'] = $request->file('syllabus_file')->store('documents/syllabi', 'public');
        } elseif ($request->boolean('remove_syllabus')) {
            $this->deletePublicFile($course?->syllabus_file_path);
            $data['syllabus_file_path'] = null;
        }

        return $data;
    }
}
