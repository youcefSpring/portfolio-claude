<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Http\Requests\Public\StoreContactMessageRequest;
use App\Models\ContactMessage;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ContactController extends Controller
{
    /**
     * Display the contact form.
     */
    public function show(): View
    {
        $teacher = User::siteOwner();

        return view('public.contact', compact('teacher'));
    }

    /**
     * Store a new contact message.
     */
    public function store(StoreContactMessageRequest $request): RedirectResponse|JsonResponse
    {
        try {
            // Create contact message with validated data plus tracking info
            $data = $request->validated();
            $data['status'] = 'unread'; // Set default status

            $contactMessage = ContactMessage::create($data);

            // Send notification email (optional)
            // $this->sendContactNotification($contactMessage);

            $thanks = 'Thank you for your message! I will get back to you soon.';

            return $request->expectsJson()
                ? response()->json(['message' => $thanks])
                : back()->with('success', $thanks);

        } catch (\Exception $e) {
            report($e);

            if ($request->expectsJson()) {
                return response()->json(['message' => 'Message not sent.'], 500);
            }

            return back()
                ->with('error', 'Sorry, there was an error sending your message. Please try again.')
                ->withInput();
        }
    }

    /**
     * Send notification email to admin/teacher.
     */
    // private function sendContactNotification(ContactMessage $contactMessage): void
    // {
    //     $teacher = User::where('role', 'teacher')->first();
    //
    //     if ($teacher) {
    //         Mail::to($teacher->email)->send(new ContactMessageReceived($contactMessage));
    //     }
    // }
}