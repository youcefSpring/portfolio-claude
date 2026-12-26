<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BlogPost;
use App\Models\ContactMessage;
use App\Models\Course;
use App\Models\JobApplication;
use App\Models\JobOffer;
use App\Models\Project;
use App\Models\Publication;
use App\Models\Skill;
use App\Models\User;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $owner = User::siteOwner();

        return view('admin.dashboard', [
            'unreadMessages' => ContactMessage::unread()->latest()->limit(5)->get(),
            'unreadCount' => ContactMessage::unread()->count(),
            'pendingApplications' => JobApplication::with('jobOffer')->pending()->latest('applied_at')->limit(5)->get(),
            'pendingCount' => JobApplication::pending()->count(),

            // What visitors can see today, out of everything stored
            'content' => [
                ['Projects', 'admin.projects', Project::whereIn('status', ['active', 'featured'])->count(), Project::count()],
                ['Courses', 'admin.courses', Course::where('is_published', true)->count(), Course::count()],
                ['Publications', 'admin.publications', Publication::count(), Publication::count()],
                ['Blog posts', 'admin.blog', BlogPost::published()->count(), BlogPost::count()],
                ['Skills', 'admin.skills', Skill::featured()->count(), Skill::count()],
                ['Job offers', 'admin.job-offers', JobOffer::listed()->published()->count(), JobOffer::count()],
            ],

            'missing' => array_keys(array_filter([
                'Photo' => ! $owner?->avatar_url,
                'CV' => ! $owner?->hasCv(),
                'Title' => blank($owner?->title),
                'Biography' => blank($owner?->bio),
                'Years of experience' => blank($owner?->years_experience),
                'Phone' => blank($owner?->phone),
            ])),
        ]);
    }
}
