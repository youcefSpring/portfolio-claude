<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Publication;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PublicationController extends Controller
{
    /**
     * Display a listing of publications.
     */
    public function index(Request $request): View
    {
        $query = Publication::with(['user', 'tags']);

        // Filter by year
        if ($request->has('year') && $request->year) {
            $query->byYear($request->year);
        }

        // Filter by journal
        if ($request->has('journal') && $request->journal) {
            $query->byJournal($request->journal);
        }

        // Search by title or authors
        if ($request->has('search') && $request->search) {
            $query->where(function ($q) use ($request) {
                $q->where('title', 'like', '%' . $request->search . '%')
                  ->orWhere('authors', 'like', '%' . $request->search . '%')
                  ->orWhere('abstract', 'like', '%' . $request->search . '%');
            });
        }

        $publications = $query->latest()->paginate(10);

        // Get available years for filtering
        $years = Publication::selectRaw('year')
            ->distinct()
            ->orderBy('year', 'desc')
            ->pluck('year');

        // Get available journals for filtering
        $journals = Publication::whereNotNull('journal')
            ->selectRaw('journal')
            ->distinct()
            ->orderBy('journal')
            ->pluck('journal');

        return view('public.publications.index', compact('publications', 'years', 'journals'));
    }

    /**
     * Display the specified publication.
     */
    public function show(Publication $publication): View
    {
        $publication->load(['user', 'tags']);

        return view('public.publications.show', compact('publication'));
    }

    /**
     * Download publication file.
     */
    public function download(Publication $publication)
    {
        $path = $publication->publication_file_path;

        abort_unless($path, 404, 'Publication file not found.');

        // Newer uploads live in public/, older ones on the private disk
        $file = collect([public_path($path), Storage::disk('local')->path($path)])->first(fn ($file) => is_file($file));

        abort_unless($file, 404, 'Publication file not found.');

        return response()->download($file, (Str::slug(Str::limit($publication->title, 80, '')) ?: 'publication') . '.pdf');
    }
}
