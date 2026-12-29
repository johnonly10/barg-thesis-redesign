<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreFacilityRequest;
use App\Http\Requests\Admin\UpdateFacilityRequest;
use App\Models\Discount;
use App\Models\Facility;
use App\Services\Admin\FacilityDashboardService;
use App\Services\Admin\FacilityInsightService;
use App\Services\Admin\FacilityService;
use Illuminate\Http\Request;

class FacilityController extends Controller
{
    public function __construct(private FacilityService $facilities) {}

    public function dashboard(FacilityDashboardService $dashboard)
    {
        return view('admin.facilities.dashboard', $dashboard->data());
    }

    public function index(Request $request)
    {
        $archived = $request->query('archived', 0);
        $facilities = $this->facilities->paginate(
            $request->input('search'),
            $archived,
            $request->input('sort_column', 'created_at'),
            $request->input('sort_direction', 'DESC')
        );

        if ($request->ajax()) {
            return response()->json([
                'facilities' => view('admin.facilities.partials.table', compact('facilities'))->render(),
                'pagination' => view('admin.facilities.partials.pagination', compact('facilities'))->render(),
            ]);
        }

        return view('admin.facilities.index', compact('facilities', 'archived'));
    }

    public function show(Facility $facility, FacilityInsightService $insights)
    {
        $facility->load(['facilityAttributes', 'prices', 'addons', 'discounts']);

        return view('admin.facilities.show', ['facility' => $facility] + $insights->data($facility));
    }

    /** Open a facility for booking, or close it for maintenance. */
    public function updateStatus(Request $request, Facility $facility)
    {
        abort_unless($request->user()->isAdmin(), 403);

        $facility->update($request->validate([
            'status' => 'required|in:available,maintenance',
            'status_note' => 'nullable|string|max:255',
        ]));

        return back()->with('success', $facility->isUnderMaintenance()
            ? "{$facility->name} is under maintenance. Customers cannot reserve it until you open it again; existing reservations stay as they are."
            : "{$facility->name} can be reserved again.");
    }

    public function create()
    {
        return view('admin.facilities.create', [
            'discounts' => Discount::where('active', 1)->orderBy('name')->get(),
            'addons' => $this->facilities->selectableAddons(),
        ]);
    }

    public function store(StoreFacilityRequest $request)
    {
        if ($request->hasFile('requirements') && $this->facilities->requirementsNameIsTaken($request->file('requirements'))) {
            return redirect()->back()->withErrors([
                'requirements' => 'The Requirements file name already exists. Please rename the file.',
            ])->withInput();
        }

        try {
            $this->facilities->create($request);
        } catch (\Exception $e) {
            report($e);

            return redirect()->back()
                ->withErrors(['general' => 'An error occurred while creating the facility. Please try again.'])
                ->withInput();
        }

        return redirect()->route('admin.facilities.index')->with('success', 'Facility created successfully.');
    }

    public function edit($id)
    {
        $facility = Facility::with(['facilityAttributes', 'prices', 'discounts', 'addons'])->findOrFail($id);

        return view('admin.facilities.edit', [
            'facility' => $facility,
            'facilityAttributes' => $facility->facilityAttributes,
            'prices' => $facility->prices,
            'discounts' => Discount::where('active', 1)->orderBy('name')->get(),
            'addons' => $this->facilities->selectableAddons($facility),
        ]);
    }

    public function update(UpdateFacilityRequest $request)
    {
        try {
            $this->facilities->update($request->facility(), $request);
        } catch (\Exception $e) {
            report($e);

            return redirect()->back()
                ->withErrors(['general' => 'An error occurred while updating the facility. Please try again.'])
                ->withInput();
        }

        return redirect()->route('admin.facilities.index')->with('success', 'Facility updated successfully.');
    }

    public function archive($id)
    {
        try {
            $this->facilities->archive(Facility::findOrFail($id));
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => 'Failed to archive the facility.']);
        }

        return response()->json(['success' => true, 'message' => 'Facility archived successfully!', 'facility_id' => $id]);
    }

    public function archived()
    {
        return view('admin.facilities.archive', [
            'archivedFacilities' => Facility::where('archived', 1)->orderBy('created_at', 'DESC')->paginate(10),
            'facilities' => Facility::all(),
        ]);
    }

    public function restore(Request $request)
    {
        $this->facilities->restore($request->input('ids'));

        return response()->json([
            'status' => 'Facilities restored successfully',
            'restoredIds' => $request->input('ids'),
        ]);
    }
}
