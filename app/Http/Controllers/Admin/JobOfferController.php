<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\RespondsToCrud;
use App\Http\Controllers\Admin\Concerns\StoresPublicFiles;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreJobOfferRequest;
use App\Http\Requests\UpdateJobOfferRequest;
use App\Models\JobOffer;
use App\Models\Skill;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use ZipArchive;

class JobOfferController extends Controller
{
    use RespondsToCrud, StoresPublicFiles;

    public function index(Request $request): View|JsonResponse
    {
        $query = JobOffer::withCount(['applications', 'applications as pending_count' => fn ($q) => $q->where('status', 'pending')])
            ->when($request->input('search'), fn ($query, $search) => $query->where(fn ($q) => $q
                ->where('title', 'like', "%{$search}%")
                ->orWhere('description', 'like', "%{$search}%")))
            ->when($request->input('type'), fn ($query, $type) => $query->where('project_type', $type));

        $counts = JobOffer::selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        $data = [
            'counts' => $counts->all() + ['' => $counts->sum()],
            'jobOffers' => $query->when($request->input('status'), fn ($query, $status) => $query->where('status', $status))
                ->latest()->paginate(15)->withQueryString(),
        ];

        return $request->ajax()
            ? $this->fragment('admin.job-offers._list', $data)
            : view('admin.job-offers.index', $data);
    }

    public function create(Request $request): JsonResponse|RedirectResponse
    {
        return $request->ajax()
            ? $this->fragment('admin.job-offers._form', ['jobOffer' => new JobOffer] + $this->formOptions(), 'Add job offer')
            : $this->openOnIndex('admin.job-offers.index', 'create');
    }

    public function show(Request $request, JobOffer $jobOffer): JsonResponse|RedirectResponse
    {
        return $request->ajax()
            ? $this->fragment('admin.job-offers._panel', ['jobOffer' => $jobOffer->load(['skills', 'applications' => fn ($query) => $query->latest('applied_at')])], $jobOffer->title)
            : $this->openOnIndex('admin.job-offers.index', 'show:' . $jobOffer->getRouteKey());
    }

    public function edit(Request $request, JobOffer $jobOffer): JsonResponse|RedirectResponse
    {
        return $request->ajax()
            ? $this->fragment('admin.job-offers._form', ['jobOffer' => $jobOffer] + $this->formOptions(), 'Edit job offer')
            : $this->openOnIndex('admin.job-offers.index', 'edit:' . $jobOffer->getRouteKey());
    }

    public function store(StoreJobOfferRequest $request): JsonResponse|RedirectResponse
    {
        $jobOffer = JobOffer::create($this->attributes($request) + ['user_id' => $request->user()->id]);
        $jobOffer->skills()->sync($request->input('skill_ids') ?: []);

        return $this->outcome($request, 'admin.job-offers.index', 'Job offer created successfully.');
    }

    public function update(UpdateJobOfferRequest $request, JobOffer $jobOffer): JsonResponse|RedirectResponse
    {
        $jobOffer->update($this->attributes($request, $jobOffer));

        if ($request->has('skill_ids')) {
            $jobOffer->skills()->sync($request->input('skill_ids') ?: []);
        }

        return $this->outcome($request, 'admin.job-offers.index', 'Job offer updated successfully.');
    }

    public function destroy(Request $request, JobOffer $jobOffer): JsonResponse|RedirectResponse
    {
        // One by one, so each applicant's CV file is removed too
        $jobOffer->applications->each->delete();
        $jobOffer->delete();

        return $this->outcome($request, 'admin.job-offers.index', 'Job offer deleted successfully.');
    }

    public function toggleFeatured(Request $request, JobOffer $jobOffer): JsonResponse|RedirectResponse
    {
        $jobOffer->update(['featured' => ! $jobOffer->featured]);

        return $this->outcome($request, 'admin.job-offers.index', $jobOffer->featured ? 'Job offer is now featured.' : 'Job offer is no longer featured.');
    }

    public function updateStatus(Request $request, JobOffer $jobOffer): JsonResponse|RedirectResponse
    {
        $jobOffer->update($request->validate(['status' => 'required|in:active,closed,filled,cancelled']));

        return $this->outcome($request, 'admin.job-offers.index', 'Job offer status updated successfully.');
    }

    private function formOptions(): array
    {
        return ['skills' => Skill::ordered()->get()];
    }

    /**
     * Column values. New pictures are added to the existing ones; only those
     * ticked for removal are deleted.
     */
    private function attributes(StoreJobOfferRequest|UpdateJobOfferRequest $request, ?JobOffer $jobOffer = null): array
    {
        $data = Arr::except($request->validated(), ['skill_ids', 'images']);
        $data['published_at'] ??= $jobOffer?->published_at ?? now();

        $images = $jobOffer->images ?? [];
        $removed = array_intersect($images, (array) $request->input('remove_images'));
        array_map($this->deletePublicFile(...), $removed);

        $added = array_map(fn ($image) => $image->store('images/job-offers', 'public'), $request->file('images', []));
        $data['images'] = [...array_diff($images, $removed), ...$added];

        return $data;
    }

    /**
     * Download all applicants' CVs for a job offer as a ZIP archive.
     */
    public function downloadCvs(JobOffer $jobOffer): BinaryFileResponse|RedirectResponse
    {
        $applications = $jobOffer->applications()->whereNotNull('cv_file_path')->get();

        $zipPath = tempnam(sys_get_temp_dir(), 'cvs_');
        $zip = new ZipArchive();
        if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            return back()->with('error', 'Could not create ZIP archive.');
        }

        $added = 0;
        $usedNames = [];
        foreach ($applications as $application) {
            $filePath = public_path($application->cv_file_path);
            if (! is_file($filePath)) {
                continue;
            }

            $extension = pathinfo($filePath, PATHINFO_EXTENSION);
            $baseName = Str::slug($application->full_name) ?: 'applicant-'.$application->id;
            $name = $baseName.'_CV.'.$extension;
            if (isset($usedNames[$name])) {
                $name = $baseName.'-'.$application->id.'_CV.'.$extension;
            }
            $usedNames[$name] = true;

            $zip->addFile($filePath, $name);
            $added++;
        }
        $zip->close();

        if ($added === 0) {
            @unlink($zipPath);

            return back()->with('error', 'No CV files found for this job offer.');
        }

        return response()->download($zipPath, $jobOffer->slug.'-cvs.zip')->deleteFileAfterSend(true);
    }
}
