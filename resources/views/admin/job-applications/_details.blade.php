<div class="flex items-start gap-4">
    <span class="flex-shrink-0 w-12 h-12 rounded-full bg-blue-100 text-blue-700 flex items-center justify-center font-semibold">
        {{ Str::upper(Str::substr($application->full_name, 0, 1)) }}
    </span>
    <div class="min-w-0">
        <h2 class="text-xl font-bold text-gray-900 break-words">{{ $application->full_name }}</h2>
        <div class="flex items-center gap-2 mt-1">
            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-{{ $application->status_color }}-100 text-{{ $application->status_color }}-800">{{ $application->status_label }}</span>
            <span class="text-xs text-gray-500">Applied {{ $application->applied_at->format('M d, Y') }}</span>
        </div>
        @if(! empty($showJob) && $application->jobOffer)
            <a href="{{ route('admin.job-offers.show', $application->jobOffer) }}" class="inline-flex items-center mt-2 text-sm text-blue-600 hover:text-blue-700">
                <i class="fas fa-briefcase mr-1.5"></i>{{ $application->jobOffer->title }}
            </a>
        @endif
    </div>
</div>

<section>
    <h3 class="text-xs font-semibold uppercase tracking-wide text-gray-500 mb-2">Contact</h3>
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
            <h3 class="text-xs font-semibold uppercase tracking-wide text-gray-500">CV / Resume</h3>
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
            {{-- loading="lazy": in a list, each CV is fetched only once its panel is opened --}}
            <iframe src="{{ $application->cv_url }}#navpanes=0&view=FitH" loading="lazy" title="CV of {{ $application->full_name }}"
                    class="w-full h-[75vh] rounded-lg border border-gray-200 bg-gray-50"></iframe>
        @else
            <p class="text-sm text-gray-600 bg-gray-50 rounded-lg p-4">This CV is a Word document, which browsers cannot display. Download it to read it.</p>
        @endif
    </section>
@endif

@if($application->cover_letter)
    <section>
        <h3 class="text-xs font-semibold uppercase tracking-wide text-gray-500 mb-2">Cover Letter</h3>
        <p class="text-sm text-gray-700 whitespace-pre-line leading-relaxed bg-gray-50 rounded-lg p-4">{{ $application->cover_letter }}</p>
    </section>
@endif

<section>
    <h3 class="text-xs font-semibold uppercase tracking-wide text-gray-500 mb-2">Review</h3>
    <form method="POST" action="{{ route('admin.job-applications.update-status', $application) }}" class="space-y-3">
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
        <textarea name="notes" rows="3" placeholder="Private notes about this applicant..."
                  class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500">{{ $application->notes }}</textarea>
        <button type="submit" class="w-full inline-flex items-center justify-center px-3 py-2 text-sm font-medium text-white bg-blue-600 rounded-lg hover:bg-blue-700 transition-colors">
            <i class="fas fa-save mr-2"></i>Save Review
        </button>
    </form>
</section>

@if(! empty($showDelete))
    <section class="pt-4 border-t border-gray-100">
        <form method="POST" action="{{ route('admin.job-applications.destroy', $application) }}"
              onsubmit="return confirm('Delete this application? This cannot be undone.')">
            @csrf
            @method('DELETE')
            <button type="submit" class="w-full inline-flex items-center justify-center px-3 py-2 text-sm font-medium text-red-700 bg-red-50 border border-red-200 rounded-lg hover:bg-red-100 transition-colors">
                <i class="fas fa-trash mr-2"></i>Delete Application
            </button>
        </form>
    </section>
@endif
