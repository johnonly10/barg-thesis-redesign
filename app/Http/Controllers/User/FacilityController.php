<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\Facility;
use App\Services\Shared\EventRecorder;
use App\Services\Shared\FacilityCatalogService;
use App\Services\Shared\ReviewService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class FacilityController extends Controller
{
    private const COMPARE_LIMIT = 3;

    public function __construct(private FacilityCatalogService $catalog, private EventRecorder $events) {}

    public function index(Request $request)
    {
        // A mistyped filter is ignored, the list itself always opens.
        $filters = validator($request->query(), [
            'search' => 'nullable|string|max:80',
            'type' => 'nullable|in:individual,whole_place',
            'guests' => 'nullable|integer|min:1|max:100000',
            'date' => 'nullable|date_format:Y-m-d|after_or_equal:today',
            'sort' => 'nullable|in:' . implode(',', array_keys(FacilityCatalogService::SORTS)),
        ])->valid();
        $filters = array_filter(array_intersect_key($filters, array_flip(['search', 'type', 'guests', 'date', 'sort'])));

        if ($filters) {
            $this->events->record('filter', details: ['list' => 'facilities'] + $filters);
        }

        return view('user.facilities.index', [
            'facilities' => $this->catalog->find($filters),
            'filters' => $filters,
            'compareLimit' => self::COMPARE_LIMIT,
        ]);
    }

    /** Two or three facilities side by side. */
    public function compare(Request $request)
    {
        $ids = is_string($ids = $request->query('ids')) ? $ids : '';
        $ids = array_slice(array_values(array_filter(array_map('intval', explode(',', $ids)))), 0, self::COMPARE_LIMIT);

        return view('user.facilities.compare', ['facilities' => $this->catalog->findMany($ids)]);
    }

    public function show($slug, ReviewService $reviews)
    {
        $user = Auth::user();

        if (! $user) {
            session()->put('url.intended', route('user.facilities.details', $slug));

            return redirect()->route('login');
        }

        if (! $user->isAdmin() && (empty($user->phone_number) || empty($user->sex))) {
            session()->put('url.intended', route('user.facilities.details', $slug));

            return redirect()->route('user.profile')
                ->with('error', 'Please complete your profile by adding your phone number and selecting your sex before accessing facilities.');
        }

        $facility = Facility::with('facilityAttributes', 'prices', 'addons')->where('slug', $slug)->firstOrFail();

        if (in_array($facility->facility_type, ['whole_place', 'both'])) {
            $facility->load(['availabilities' => fn ($query) => $query
                ->where(fn ($q) => $q
                    ->where('date_from', '>=', now()->toDateString())
                    ->orWhere('date_to', '>=', now()->toDateString()))
                ->orderBy('created_at', 'desc')]);
        }

        $this->events->record('facility_view', $facility);

        return view('user.facilities.show', [
            'facility' => $facility,
            'reviews' => $reviews->forPage($facility, $user),
            'services' => $this->catalog->services($facility),
            'similar' => $this->catalog->similar($facility),
            'availableRoom' => $facility->facilityAttributes->first(fn ($attribute) => $attribute->capacity > 0),
            'wholeAttr' => $facility->wholePlaceAttribute(),
            'sexRestriction' => $facility->facilityAttributes->pluck('sex_restriction')->filter()->first(),
        ]);
    }
}
