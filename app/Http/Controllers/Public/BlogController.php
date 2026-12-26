<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\BlogPost;
use App\Models\Tag;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class BlogController extends Controller
{
    /**
     * Display a listing of blog posts.
     */
    public function index(Request $request): View
    {
        $query = BlogPost::published()->with(['user', 'tags']);

        // Filter by tag
        if ($request->has('tag') && $request->tag) {
            $query->whereHas('tags', function ($q) use ($request) {
                $q->where('slug', $request->tag);
            });
        }

        // Filter by month/year
        if ($request->has('month') && $request->month) {
            $query->whereMonth('published_at', $request->month);
        }

        if ($request->has('year') && $request->year) {
            $query->whereYear('published_at', $request->year);
        }

        // Search by title or content
        if ($request->has('search') && $request->search) {
            $query->where(function ($q) use ($request) {
                $q->where('title', 'like', '%' . $request->search . '%')
                  ->orWhere('content', 'like', '%' . $request->search . '%');
            });
        }

        $posts = $query->latest('published_at')->paginate(6)->withQueryString();

        // Get available tags for filtering
        $tags = Tag::whereHas('blogPosts', function ($q) {
            $q->published();
        })->orderBy('name')->get();

        // Months that have posts. Grouped in PHP so it works on any database.
        $archives = BlogPost::published()
            ->latest('published_at')
            ->pluck('published_at')
            ->countBy(fn ($date) => $date->format('Y-m'))
            ->map(fn ($count, $month) => (object) [
                'date' => Carbon::createFromFormat('Y-m-d', $month . '-01'),
                'count' => $count,
            ])
            ->values();

        return view('public.blog.index', compact('posts', 'tags', 'archives'));
    }

    /**
     * Display the specified blog post.
     */
    public function show(BlogPost $blogPost): View
    {
        // Ensure post is published
        if (!$blogPost->isPublished()) {
            abort(404);
        }

        $blogPost->load(['user', 'tags']);

        // Get related posts (same tags)
        $relatedPosts = BlogPost::published()
            ->where('id', '!=', $blogPost->id)
            ->whereHas('tags', function ($q) use ($blogPost) {
                $q->whereIn('tags.id', $blogPost->tags->pluck('id'));
            })
            ->with('tags')
            ->limit(3)
            ->get();

        return view('public.blog.show', compact('blogPost', 'relatedPosts'));
    }
}