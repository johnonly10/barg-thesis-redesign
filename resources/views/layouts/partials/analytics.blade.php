{{-- Google Analytics 4 and Microsoft Clarity. Loaded by js/modules/analytics.js only after the visitor agrees. --}}
@inject('events', 'App\Services\Shared\EventRecorder')

<script type="application/json" id="analyticsData">{!! json_encode([
    'ga4' => config('services.analytics.ga4_id'),
    'clarity' => config('services.analytics.clarity_id'),
    'events' => $events->pullForBrowser(),
], JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>

<section class="consent" id="consent" aria-label="Cookie choice" hidden>
    <p>We would like to use cookies of Google Analytics and Microsoft Clarity to see how this site is used and improve it.
        The site works the same without them.</p>
    <div>
        <button type="button" class="btn btn-secondary" data-consent="no">Decline</button>
        <button type="button" class="btn btn-primary" data-consent="yes">Allow</button>
    </div>
</section>
