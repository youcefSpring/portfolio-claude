<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\RespondsToCrud;
use App\Http\Controllers\Admin\Concerns\StoresPublicFiles;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StorePublicationRequest;
use App\Http\Requests\Admin\UpdatePublicationRequest;
use App\Models\Publication;
use App\Models\Tag;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\View\View;

class PublicationController extends Controller
{
    use RespondsToCrud, StoresPublicFiles;

    public function index(Request $request): View|JsonResponse
    {
        $data = ['publications' => Publication::query()
            ->when($request->input('search'), fn ($query, $search) => $query->where(fn ($q) => $q
                ->where('title', 'like', "%{$search}%")
                ->orWhere('authors', 'like', "%{$search}%")
                ->orWhere('journal', 'like', "%{$search}%")))
            ->when($request->input('type'), fn ($query, $type) => $query->where('type', $type))
            ->when($request->input('status'), fn ($query, $status) => $query->where('status', $status))
            ->orderByDesc('year')->orderByDesc('id')->paginate(15)->withQueryString()];

        return $request->ajax()
            ? $this->fragment('admin.publications._list', $data)
            : view('admin.publications.index', $data);
    }

    public function create(Request $request): JsonResponse|RedirectResponse
    {
        return $request->ajax()
            ? $this->fragment('admin.publications._form', ['publication' => new Publication] + $this->formOptions(), 'Add publication')
            : $this->openOnIndex('admin.publications.index', 'create');
    }

    public function show(Request $request, Publication $publication): JsonResponse|RedirectResponse
    {
        return $request->ajax()
            ? $this->fragment('admin.publications._panel', ['publication' => $publication->load('tags')], $publication->title)
            : $this->openOnIndex('admin.publications.index', 'show:' . $publication->getRouteKey());
    }

    public function edit(Request $request, Publication $publication): JsonResponse|RedirectResponse
    {
        return $request->ajax()
            ? $this->fragment('admin.publications._form', ['publication' => $publication] + $this->formOptions(), 'Edit publication')
            : $this->openOnIndex('admin.publications.index', 'edit:' . $publication->getRouteKey());
    }

    public function store(StorePublicationRequest $request): JsonResponse|RedirectResponse
    {
        $publication = Publication::create($this->attributes($request) + ['user_id' => $request->user()->id]);
        $publication->tags()->sync($request->input('tags') ?: []);

        return $this->outcome($request, 'admin.publications.index', 'Publication created successfully.');
    }

    public function update(UpdatePublicationRequest $request, Publication $publication): JsonResponse|RedirectResponse
    {
        $publication->update($this->attributes($request, $publication));

        if ($request->has('tags')) {
            $publication->tags()->sync($request->input('tags') ?: []);
        }

        return $this->outcome($request, 'admin.publications.index', 'Publication updated successfully.');
    }

    public function destroy(Request $request, Publication $publication): JsonResponse|RedirectResponse
    {
        $this->deletePublicFile($publication->publication_file_path);
        $publication->tags()->detach();
        $publication->delete();

        return $this->outcome($request, 'admin.publications.index', 'Publication deleted successfully.');
    }

    private function formOptions(): array
    {
        return ['tags' => Tag::orderBy('name')->get()];
    }

    private function attributes(StorePublicationRequest|UpdatePublicationRequest $request, ?Publication $publication = null): array
    {
        $data = Arr::except($request->validated(), ['tags', 'journal_name', 'publication_file']);

        // The form calls this column "journal_name"
        if ($request->has('journal_name')) {
            $data['journal'] = $request->validated('journal_name');
        }

        if ($request->hasFile('publication_file')) {
            $this->deletePublicFile($publication?->publication_file_path);
            $data['publication_file_path'] = $this->storePublicFile($request->file('publication_file'), 'documents/publications');
        } elseif ($request->boolean('remove_file')) {
            $this->deletePublicFile($publication?->publication_file_path);
            $data['publication_file_path'] = null;
        }

        return $data;
    }
}
