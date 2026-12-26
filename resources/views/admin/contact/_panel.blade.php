@php
    $button = 'inline-flex items-center px-4 py-2 text-gray-700 border border-gray-300 rounded-lg hover:bg-gray-50';
    $reply = 'mailto:' . $contactMessage->email . '?subject=' . rawurlencode('Re: ' . ($contactMessage->subject ?: 'Your message'));
@endphp
<x-admin.panel :delete="route('admin.contact.destroy', $contactMessage)" :confirm="'Delete the message from ' . $contactMessage->name . '? This cannot be undone.'">
    {{-- Opening a message marks it read, so the list behind has to follow --}}
    @if($wasUnread)<span data-crud-refresh></span>@endif
    <div class="text-sm">
        <p class="font-semibold text-gray-900">{{ $contactMessage->name }}</p>
        <a href="mailto:{{ $contactMessage->email }}" class="text-blue-600 hover:underline break-all">{{ $contactMessage->email }}</a>
        <p class="text-gray-500 mt-1">{{ $contactMessage->created_at->format('M j, Y, H:i') }}</p>
    </div>
    <p class="text-gray-800 leading-relaxed whitespace-pre-line break-words">{{ $contactMessage->message }}</p>

    <x-slot:actions>
        <a href="{{ $reply }}" class="inline-flex items-center px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700"><i class="fas fa-reply mr-2"></i>Reply by email</a>
        @foreach(['replied' => 'Mark as replied', 'unread' => 'Mark as unread', 'spam' => 'Spam'] as $status => $label)
            @continue($contactMessage->status === $status)
            <button type="button" data-crud-action="PUT" data-close-after data-url="{{ route('admin.contact.update-status', $contactMessage) }}" data-values='@json(['status' => $status])' class="{{ $button }}">{{ $label }}</button>
        @endforeach
    </x-slot:actions>
</x-admin.panel>
