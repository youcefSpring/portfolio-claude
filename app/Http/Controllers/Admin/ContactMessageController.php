<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\RespondsToCrud;
use App\Http\Controllers\Controller;
use App\Models\ContactMessage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ContactMessageController extends Controller
{
    use RespondsToCrud;

    public function index(Request $request): View|JsonResponse
    {
        $counts = ContactMessage::selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        $data = [
            'counts' => $counts->all() + ['' => $counts->sum(), 'unread' => 0],
            'messages' => ContactMessage::query()
                ->when($request->input('search'), fn ($query, $search) => $query->where(fn ($q) => $q
                ->where('name', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%")
                ->orWhere('subject', 'like', "%{$search}%")
                ->orWhere('message', 'like', "%{$search}%")))
                ->when($request->input('status'), fn ($query, $status) => $query->where('status', $status))
                ->latest()->paginate(15)->withQueryString(),
        ];

        return $request->ajax()
            ? $this->fragment('admin.contact._list', $data)
            : view('admin.contact.index', $data);
    }

    public function show(Request $request, ContactMessage $contactMessage): JsonResponse|RedirectResponse
    {
        if (! $request->ajax()) {
            return $this->openOnIndex('admin.contact.index', 'show:' . $contactMessage->id);
        }

        if ($wasUnread = $contactMessage->isUnread()) {
            $contactMessage->markAsRead();
        }

        return $this->fragment('admin.contact._panel', compact('contactMessage', 'wasUnread'), $contactMessage->subject ?: 'No subject');
    }

    public function updateStatus(Request $request, ContactMessage $contactMessage): JsonResponse|RedirectResponse
    {
        $contactMessage->update($request->validate(['status' => 'required|in:unread,read,replied,spam']));

        return $this->outcome($request, 'admin.contact.index', "Message marked as {$contactMessage->status}.");
    }

    public function destroy(Request $request, ContactMessage $contactMessage): JsonResponse|RedirectResponse
    {
        $contactMessage->delete();

        return $this->outcome($request, 'admin.contact.index', 'Message deleted successfully.');
    }

    public function bulkUpdateStatus(Request $request): JsonResponse|RedirectResponse
    {
        $data = $request->validate([
            'message_ids' => ['required', 'array'],
            'message_ids.*' => ['exists:contact_messages,id'],
            'status' => ['required', 'in:unread,read,replied,spam'],
        ]);

        $count = ContactMessage::whereIn('id', $data['message_ids'])->update(['status' => $data['status']]);

        return $this->outcome($request, 'admin.contact.index', "{$count} message(s) updated successfully.");
    }

    public function markAllRead(Request $request): JsonResponse|RedirectResponse
    {
        $count = ContactMessage::unread()->update(['status' => 'read']);

        return $this->outcome($request, 'admin.contact.index', "{$count} message(s) marked as read.");
    }

    public function bulkDelete(Request $request): JsonResponse|RedirectResponse
    {
        $data = $request->validate([
            'message_ids' => ['required', 'array'],
            'message_ids.*' => ['exists:contact_messages,id'],
        ]);

        $count = ContactMessage::whereIn('id', $data['message_ids'])->delete();

        return $this->outcome($request, 'admin.contact.index', "{$count} message(s) deleted successfully.");
    }
}
