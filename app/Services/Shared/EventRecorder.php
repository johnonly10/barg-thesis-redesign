<?php

namespace App\Services\Shared;

use App\Models\SiteEvent;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;

/**
 * Counts what visitors do on the public site. Nothing that names a person is stored, and administrators,
 * directors and search engines are not counted. A failure here never stops the visitor.
 */
class EventRecorder
{
    private const FOR_BROWSER = 'browser_events';

    public function record(string $name, ?Model $subject = null, array $details = []): void
    {
        $user = Auth::user();

        if ($user?->canAccessAdminPanel() || preg_match('/bot|crawl|spider|slurp|preview/i', (string) request()->userAgent())) {
            return;
        }

        rescue(fn () => SiteEvent::create([
            'name' => $name,
            'visit' => $this->visit(),
            'subject_type' => $subject?->getMorphClass(),
            'subject_id' => $subject?->getKey(),
            'details' => $details ?: null,
        ]));

        if (config('services.analytics.ga4_id')) {
            Session::push(self::FOR_BROWSER, ['name' => $name, 'details' => $details
                + ($subject ? ['item_id' => $subject->getKey(), 'item_name' => $subject->name ?? null] : [])]);
        }
    }

    /** Events for Google Analytics, handed to the next page that is shown. */
    public function pullForBrowser(): array
    {
        return Session::pull(self::FOR_BROWSER, []);
    }

    /** Stays the same when signing in gives the session a new id. */
    private function visit(): string
    {
        if (! Session::has('visit')) {
            Session::put('visit', hash('sha256', random_bytes(32)));
        }

        return Session::get('visit');
    }
}
