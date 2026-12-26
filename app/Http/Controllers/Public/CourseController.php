<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Course;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class CourseController extends Controller
{
    /**
     * Display a listing of courses.
     */
    public function index(): View
    {
        $courses = Course::where('is_published', true)
            ->with('user')
            ->latest()
            ->paginate(12);

        return view('public.courses.index', compact('courses'));
    }

    /**
     * Display the specified course.
     */
    public function show(Course $course): View
    {
        // Only published courses are publicly visible
        abort_unless($course->is_published, 404);

        return view('public.courses.show', compact('course'));
    }

    /**
     * Download syllabus file.
     */
    public function downloadSyllabus(Course $course)
    {
        $disk = Storage::disk('public');

        abort_unless($course->syllabus_file_path && $disk->exists($course->syllabus_file_path), 404, 'Syllabus not found.');

        return $disk->download($course->syllabus_file_path, $course->slug . '-syllabus.pdf');
    }
}
