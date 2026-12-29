<?php

namespace App\Http\Controllers\Shared;

use App\Http\Controllers\Controller;
use App\Http\Requests\Shared\StoreContactRequest;
use App\Models\Contact;
use App\Services\Shared\NotificationService;
use Illuminate\Support\Facades\Auth;

class ContactController extends Controller
{
    public function create()
    {
        $user = Auth::user();
        $messagesToday = $user?->contacts()->whereDate('created_at', today())->count() ?? 0;

        return view('shared.contact', [
            'user' => $user,
            'messagesToday' => $messagesToday,
            'dailyLimit' => StoreContactRequest::MAX_MESSAGES_PER_DAY,
            'limitReached' => $messagesToday >= StoreContactRequest::MAX_MESSAGES_PER_DAY,
        ]);
    }

    public function store(StoreContactRequest $request, NotificationService $notifications)
    {
        if ($request->hasReachedDailyLimit()) {
            return redirect()->back()->withErrors([
                'message_limit' => 'You have reached your daily limit of 3 messages. Please try again tomorrow.',
            ]);
        }

        $contact = new Contact();
        $contact->user_id = $request->user()->id;
        $contact->message = $request->message;
        $contact->save();

        $notifications->sendNewContactMessage($contact);

        return redirect()->back()->with('success', 'Your message has been sent successfully.');
    }
}
