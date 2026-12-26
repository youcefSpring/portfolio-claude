<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\RespondsToCrud;
use App\Http\Controllers\Controller;
use App\Models\JobApplication;
use App\Models\JobOffer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class JobApplicationController extends Controller
{
    use RespondsToCrud;

    public function index(Request $request): View|JsonResponse
    {
        $query = JobApplication::with('jobOffer')
            ->when($request->input('job_offer_id'), fn ($query, $id) => $query->where('job_offer_id', $id))
            ->when($request->input('search'), fn ($query, $search) => $query->where(fn ($q) => $q
                ->where('full_name', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%")
                ->orWhere('phone', 'like', "%{$search}%")));

        // Counts follow the other filters, so each tab shows what it would list
        $counts = (clone $query)->toBase()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        $data = [
            'counts' => $counts->all() + ['' => $counts->sum()],
            'jobOffers' => JobOffer::orderBy('title')->pluck('title', 'id'),
            'applications' => $query->when($request->input('status'), fn ($query, $status) => $query->where('status', $status))
                ->latest('applied_at')->paginate(15)->withQueryString(),
        ];

        return $request->ajax()
            ? $this->fragment('admin.job-applications._list', $data)
            : view('admin.job-applications.index', $data);
    }

    public function show(Request $request, JobApplication $jobApplication): JsonResponse|RedirectResponse
    {
        return $request->ajax()
            ? $this->fragment('admin.job-applications._panel', ['application' => $jobApplication->load('jobOffer')], $jobApplication->full_name)
            : $this->openOnIndex('admin.job-applications.index', 'show:' . $jobApplication->id);
    }

    public function updateStatus(Request $request, JobApplication $jobApplication): JsonResponse|RedirectResponse
    {
        $jobApplication->update($request->validate([
            'status' => ['required', Rule::in(array_keys(JobApplication::STATUSES))],
            'notes' => ['nullable', 'string'],
        ]) + ['reviewed_at' => now()]);

        return $this->outcome($request, 'admin.job-applications.index', 'Review saved.');
    }

    public function downloadCv(JobApplication $jobApplication): BinaryFileResponse
    {
        // CVs are uploaded to public/cvs (see Public\JobOfferController::apply), not the storage disk
        $path = $jobApplication->cv_file_path ? public_path($jobApplication->cv_file_path) : null;

        if (!$path || !is_file($path)) {
            abort(404, 'CV file not found.');
        }

        return response()->download(
            $path,
            Str::slug($jobApplication->full_name) . '_CV.' . pathinfo($path, PATHINFO_EXTENSION)
        );
    }

    public function destroy(Request $request, JobApplication $jobApplication): JsonResponse|RedirectResponse
    {
        $jobApplication->delete();

        return $this->outcome($request, 'admin.job-applications.index', 'Application deleted successfully.');
    }

    public function bulkUpdateStatus(Request $request): JsonResponse|RedirectResponse
    {
        $data = $request->validate([
            'application_ids' => ['required', 'array'],
            'application_ids.*' => ['exists:job_applications,id'],
            'status' => ['required', Rule::in(array_keys(JobApplication::STATUSES))],
        ]);

        $count = JobApplication::whereIn('id', $data['application_ids'])->update(['status' => $data['status'], 'reviewed_at' => now()]);

        return $this->outcome($request, 'admin.job-applications.index', "{$count} application(s) updated successfully.");
    }

    public function bulkDelete(Request $request): JsonResponse|RedirectResponse
    {
        $data = $request->validate([
            'application_ids' => ['required', 'array'],
            'application_ids.*' => ['exists:job_applications,id'],
        ]);

        // One by one, so the model's deleting event also removes the CV files
        $applications = JobApplication::findMany($data['application_ids'])->each->delete();

        return $this->outcome($request, 'admin.job-applications.index', "{$applications->count()} application(s) deleted successfully.");
    }
}
