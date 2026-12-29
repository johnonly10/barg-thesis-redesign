<?php

namespace App\Services\Admin;

use App\Mail\ReplyToContact;
use App\Models\Contact;
use App\Models\ContactReply;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Mail;

class ContactService
{
    public function paginate(array $filters): LengthAwarePaginator
    {
        $startDate = $filters['start_date'] ?? null;
        $endDate = $filters['end_date'] ?? null;

        $query = Contact::with(['user', 'replies.admin'])
            ->when($filters['search'] ?? null, fn (Builder $query, $search) => $query->whereHas('user', function ($user) use ($search) {
                $user->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            }));

        match ($filters['date_filter'] ?? null) {
            'today' => $query->whereDate('created_at', today()),
            '7days' => $query->where('created_at', '>=', now()->subDays(7)),
            '30days' => $query->where('created_at', '>=', now()->subDays(30)),
            'custom' => $startDate && $endDate ? $query->whereBetween('created_at', [$startDate, $endDate]) : null,
            default => null,
        };

        match ($filters['sort_by'] ?? 'newest') {
            'oldest' => $query->oldest(),
            'replied' => $query->has('replies')->latest(),
            default => $query->latest(),
        };

        return $query->paginate(10)->withQueryString();
    }

    /**
     * Save the reply and email it to the sender.
     */
    public function reply(Contact $contact, User $admin, string $message): ContactReply
    {
        $reply = ContactReply::create([
            'contact_id' => $contact->id,
            'admin_id' => $admin->id,
            'admin_reply' => $message,
        ]);

        Mail::to($contact->user?->email)->send(new ReplyToContact($contact, $message));

        return $reply;
    }
}
