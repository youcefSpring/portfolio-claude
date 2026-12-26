@php $colors = ['unread' => 'blue', 'replied' => 'green', 'spam' => 'red']; @endphp
<span data-unread="{{ $counts['unread'] }}"></span>
<x-admin.status-tabs :tabs="['' => 'All'] + ['unread' => 'Unread', 'read' => 'Read', 'replied' => 'Replied', 'spam' => 'Spam']" :counts="$counts" :index="route('admin.contact.index')" />

@if($counts['unread'])
    <button type="button" data-crud-action="POST" data-url="{{ route('admin.contact.mark-all-read') }}" class="mb-3 text-sm font-medium text-blue-600 hover:text-blue-700">Mark all as read</button>
@endif

<x-admin.list :items="$messages" noun="message" icon="fa-envelope" :index="route('admin.contact.index')" empty="Messages from your site’s contact form arrive here.">
    <x-slot:bulk>
        <form method="POST" action="{{ route('admin.contact.bulk-status') }}" data-ids="message_ids" class="flex items-center gap-2">
            <select name="status" aria-label="New status" class="px-2 py-1.5 border border-gray-300 rounded-lg bg-white">
                @foreach(['unread' => 'Unread', 'read' => 'Read', 'replied' => 'Replied', 'spam' => 'Spam'] as $key => $label)<option value="{{ $key }}">Mark as {{ Str::lower($label) }}</option>@endforeach
            </select>
            <button type="submit" class="px-3 py-1.5 font-medium text-white bg-blue-600 rounded-lg hover:bg-blue-700">Apply</button>
        </form>
        <form method="POST" action="{{ route('admin.contact.bulk-delete') }}" data-ids="message_ids" data-confirm="Delete :count selected messages? This cannot be undone.">
            @method('DELETE')
            <button type="submit" class="px-3 py-1.5 font-medium text-red-700 rounded-lg hover:bg-red-50">Delete</button>
        </form>
    </x-slot:bulk>

    @foreach($messages as $message)
        <x-admin.row :view="route('admin.contact.show', $message)" :check="$message->id" :strong="$message->isUnread()" :delete="route('admin.contact.destroy', $message)" :confirm="'Delete the message from ' . $message->name . '? This cannot be undone.'"
                     :title="$message->name" :subtitle="collect([$message->subject, $message->abbreviated_message])->filter()->join(': ')">
            <span class="text-sm text-gray-500 whitespace-nowrap">{{ $message->created_at->diffForHumans() }}</span>
            <x-admin.badge :color="$colors[$message->status] ?? 'gray'">{{ ucfirst($message->status) }}</x-admin.badge>
        </x-admin.row>
    @endforeach
</x-admin.list>
