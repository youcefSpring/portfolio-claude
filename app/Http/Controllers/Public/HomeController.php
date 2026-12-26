<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\BlogPost;
use App\Models\Course;
use App\Models\JobOffer;
use App\Models\Project;
use App\Models\User;
use App\Models\Experience;
use App\Models\Education;
use App\Models\Skill;
use App\Models\Publication;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class HomeController extends Controller
{
    /**
     * Display the homepage.
     */
    public function index(): View
    {
        // Get the main admin user (our profile)
        $teacher = User::siteOwner()?->load([
            'experiences' => fn ($query) => $query->orderByDesc('is_current')->orderByDesc('start_date'),
            'education' => fn ($query) => $query->orderByDesc('is_current')->orderByDesc('start_date'),
        ]);

        // Get ALL active projects with tags and skills
        $projects = Project::with(['tags', 'skills'])
            ->where(function($query) {
                $query->where('status', 'active')
                      ->orWhere('status', 'featured');
            })
            ->orderByRaw("case when status = 'featured' then 0 else 1 end")
            ->orderBy('date_completed', 'desc')
            ->get();

        // Get latest blog posts
        $latestPosts = BlogPost::published()
            ->latest()
            ->limit(3)
            ->get();

        // Get featured skills
        $featuredSkills = Skill::where('is_featured', true)
            ->ordered()
            ->get();

        // Get latest publications
        $latestPublications = Publication::latest()
            ->limit(3)
            ->get();

        $publicationCount = Publication::count();

        // Get latest published courses
        $courses = Course::where('is_published', true)
            ->latest()
            ->get();

        // Get recent active job offers
        $recentJobs = JobOffer::active()
            ->published()
            ->with('skills')
            ->orderBy('featured', 'desc')
            ->orderBy('published_at', 'desc')
            ->limit(6)
            ->get();

        return view('welcome', compact(
            'teacher',
            'projects',
            'latestPosts',
            'featuredSkills',
            'latestPublications',
            'publicationCount',
            'courses',
            'recentJobs'
        ));
    }

    /**
     * Display the about page.
     */
    public function about(): View
    {
        $teacher = User::siteOwner()?->load([
            'credentials' => fn ($query) => $query->valid()->latest(),
            'education' => fn ($query) => $query->orderByDesc('start_date'),
            'experiences' => fn ($query) => $query->orderByDesc('start_date'),
        ]);

        return view('public.about', compact('teacher'));
    }

    /**
     * Download CV file.
     */
    public function downloadCV()
    {
        $teacher = User::siteOwner();

        abort_unless($teacher?->hasCv(), 404, 'CV not found.');

        return Storage::disk('local')->download(
            $teacher->cv_file_path,
            Str::slug($teacher->name, '_') . '_CV.pdf'
        );
    }
}
