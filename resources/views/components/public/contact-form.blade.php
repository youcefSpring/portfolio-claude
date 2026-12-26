{{-- Sends without a reload (public/js/site.js); works as an ordinary form without JavaScript --}}
<form method="POST" action="{{ route('contact.store') }}" data-contact class="card rounded-2xl p-6 lg:p-8 grid sm:grid-cols-2 gap-5 text-left">
    @csrf
    @foreach([['name', 'Your name', 'text', 'name', ''], ['email', 'Email', 'email', 'email', ''], ['subject', 'Subject', 'text', 'off', 'sm:col-span-2']] as [$name, $label, $type, $autocomplete, $span])
        <div class="{{ $span }}">
            <label for="contact-{{ $name }}" class="block text-sm font-semibold t-hi mb-2">{{ $label }}</label>
            <input type="{{ $type }}" id="contact-{{ $name }}" name="{{ $name }}" value="{{ old($name) }}" required maxlength="255" autocomplete="{{ $autocomplete }}" aria-describedby="error-{{ $name }}" class="field w-full">
            <p id="error-{{ $name }}" data-error="{{ $name }}" class="mt-1 text-sm text-red-500">{{ $errors->first($name) }}</p>
        </div>
    @endforeach
    <div class="sm:col-span-2">
        <label for="contact-message" class="block text-sm font-semibold t-hi mb-2">Message</label>
        <textarea id="contact-message" name="message" rows="5" required minlength="10" maxlength="5000" aria-describedby="error-message" class="field w-full">{{ old('message') }}</textarea>
        <p id="error-message" data-error="message" class="mt-1 text-sm text-red-500">{{ $errors->first('message') }}</p>
    </div>
    {{-- Spam trap: people never see this field --}}
    <div class="hidden" aria-hidden="true"><input type="text" name="website" tabindex="-1" autocomplete="off"></div>
    <div class="sm:col-span-2 flex flex-wrap items-center gap-4">
        <button type="submit" class="px-8 py-3 text-sm font-semibold rounded-full btn-solid disabled:opacity-60">Send message</button>
        <p data-status role="status" class="text-sm font-medium {{ session('error') ? 'text-red-500' : 'accent' }}">{{ session('success') ?? session('error') }}</p>
    </div>
</form>
