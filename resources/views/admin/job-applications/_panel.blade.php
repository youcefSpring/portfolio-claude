<x-admin.panel :delete="route('admin.job-applications.destroy', $application)" :confirm="'Delete the application from ' . $application->full_name . ' and its CV? This cannot be undone.'">
<p class="text-sm text-gray-600">Applied {{ $application->applied_at->format('M j, Y') }}@if($application->jobOffer) for <a href="{{ route('admin.job-offers.show', $application->jobOffer) }}" class="font-medium text-blue-600 hover:underline">{{ $application->jobOffer->title }}</a>@endif</p>

<section>
    <h3 class="text-sm font-semibold text-gray-900 mb-2">Contact</h3>
    <div class="space-y-1.5 text-sm">
        <a href="mailto:{{ $application->email }}" class="flex items-center text-gray-700 hover:text-blue-600"><i class="fas fa-envelope w-5 text-gray-400"></i>{{ $application->email }}</a>
        @if($application->phone)
            <a href="tel:{{ $application->phone }}" class="flex items-center text-gray-700 hover:text-blue-600"><i class="fas fa-phone w-5 text-gray-400"></i>{{ $application->phone }}</a>
        @endif
    </div>
    @if($application->github_url || $application->linkedin_url || $application->telegram || $application->portfolio_url)
        <div class="flex flex-wrap gap-2 mt-3">
            @if($application->github_url)
                <a href="{{ $application->github_url }}" target="_blank" rel="noopener" class="inline-flex items-center px-3 py-1.5 text-xs font-medium rounded-lg border border-gray-200 text-gray-700 hover:bg-gray-50"><i class="fab fa-github mr-1.5"></i>GitHub</a>
            @endif
            @if($application->linkedin_url)
                <a href="{{ $application->linkedin_url }}" target="_blank" rel="noopener" class="inline-flex items-center px-3 py-1.5 text-xs font-medium rounded-lg border border-gray-200 text-gray-700 hover:bg-gray-50"><i class="fab fa-linkedin mr-1.5"></i>LinkedIn</a>
            @endif
            @if($application->telegram)
                <a href="{{ $application->telegram_url }}" target="_blank" rel="noopener" class="inline-flex items-center px-3 py-1.5 text-xs font-medium rounded-lg border border-gray-200 text-gray-700 hover:bg-gray-50"><i class="fab fa-telegram mr-1.5"></i>{{ '@' . $application->telegram }}</a>
            @endif
            @if($application->portfolio_url)
                <a href="{{ $application->portfolio_url }}" target="_blank" rel="noopener" class="inline-flex items-center px-3 py-1.5 text-xs font-medium rounded-lg border border-gray-200 text-gray-700 hover:bg-gray-50"><i class="fas fa-globe mr-1.5"></i>Portfolio</a>
            @endif
        </div>
    @endif
</section>

@if($application->cv_path)
    @php
        $cvExists = is_file(public_path($application->cv_path));
        $cvIsPdf = Str::lower(pathinfo($application->cv_path, PATHINFO_EXTENSION)) === 'pdf';
    @endphp
    <section>
        <div class="flex items-center justify-between gap-3 mb-2">
            <h3 class="text-sm font-semibold text-gray-900">CV / Resume</h3>
            @if($cvExists)
                <div class="flex gap-4 text-sm font-medium text-blue-600">
                    @if($cvIsPdf)
                        <a href="{{ $application->cv_url }}" target="_blank" rel="noopener" class="hover:text-blue-800"><i class="fas fa-external-link-alt mr-1.5"></i>Full screen</a>
                    @endif
                    <a href="{{ route('admin.job-applications.download-cv', $application) }}" class="hover:text-blue-800"><i class="fas fa-download mr-1.5"></i>Download</a>
                </div>
            @endif
        </div>
        @if(! $cvExists)
            <p class="text-sm text-red-700 bg-red-50 rounded-lg p-4">The CV file is missing from the server.</p>
        @elseif($cvIsPdf)
            <iframe src="{{ $application->cv_url }}#navpanes=0&view=FitH" title="CV of {{ $application->full_name }}"
                    class="w-full h-[75vh] rounded-lg border border-gray-200 bg-gray-50"></iframe>
        @else
            <p class="text-sm text-gray-600 bg-gray-50 rounded-lg p-4">This CV is a Word document, which browsers cannot display. Download it to read it.</p>
        @endif
    </section>
@endif

@if($application->cover_letter)
    <section>
        <h3 class="text-sm font-semibold text-gray-900 mb-2">Cover Letter</h3>
        <p class="text-sm text-gray-700 whitespace-pre-line leading-relaxed bg-gray-50 rounded-lg p-4">{{ $application->cover_letter }}</p>
    </section>
@endif

<section>
    <h3 class="text-sm font-semibold text-gray-900 mb-2">Review</h3>
    <form method="POST" action="{{ route('admin.job-applications.update-status', $application) }}" data-crud-save class="space-y-3">
        @csrf
        @method('PUT')
        <div class="grid grid-cols-2 sm:grid-cols-3 gap-2">
            @foreach(\App\Models\JobApplication::STATUSES as $key => $label)
                <label class="cursor-pointer">
                    <input type="radio" name="status" value="{{ $key }}" class="peer sr-only" {{ $application->status === $key ? 'checked' : '' }}>
                    <span class="block text-center px-3 py-2 text-xs font-medium rounded-lg border border-gray-200 text-gray-600 peer-checked:border-blue-500 peer-checked:bg-blue-50 peer-checked:text-blue-700 hover:bg-gray-50">{{ $label }}</span>
                </label>
            @endforeach
        </div>
        <textarea name="notes" aria-label="Private notes" rows="3" placeholder="Private notes about this applicant..."
                  class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500">{{ $application->notes }}</textarea>
        <button type="submit" class="w-full inline-flex items-center justify-center px-3 py-2 text-sm font-medium text-white bg-blue-600 rounded-lg hover:bg-blue-700 transition-colors">
            <i class="fas fa-save mr-2"></i>Save review
        </button>
    </form>
</section>
</x-admin.panel>
