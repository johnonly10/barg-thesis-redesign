<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Concerns\ArchivesRecords;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreAddonRequest;
use App\Http\Requests\Admin\UpdateAddonRequest;
use App\Models\Addon;
use App\Models\Facility;
use App\Services\Admin\AddonService;
use Illuminate\Http\Request;

class AddonController extends Controller
{
    use ArchivesRecords;

    protected function archivableModel(): string
    {
        return Addon::class;
    }

    protected function indexRoute(): string
    {
        return 'admin.addons';
    }

    protected function archiveRoute(): string
    {
        return 'admin.addons.archive';
    }

    public function __construct(private AddonService $addons) {}

    public function index(Request $request)
    {
        $addons = $this->addons->paginate($request->only([
            'search', 'facility', 'price_type', 'availability', 'refundable', 'billing_cycle', 'quantity_based', 'sort_by',
        ]));

        if ($request->ajax()) {
            return response()->json([
                'addons' => view('admin.addons.partials.table', compact('addons'))->render(),
                'mobile' => view('admin.addons.partials.mobile', compact('addons'))->render(),
                'pagination' => view('admin.addons.partials.pagination', compact('addons'))->render(),
                'count' => $addons->total(),
            ]);
        }

        return view('admin.addons.index', [
            'addons' => $addons,
            'facilities' => Facility::orderBy('name')->get(),
        ]);
    }

    public function create()
    {
        return view('admin.addons.create');
    }

    public function names()
    {
        return response()->json(['names' => Addon::pluck('name')->toArray()]);
    }

    public function store(StoreAddonRequest $request)
    {
        $this->addons->create($request->addonData(), $request->user());

        return redirect()->route('admin.addons')->with('success', 'Addon created successfully.');
    }

    public function edit($id)
    {
        return view('admin.addons.edit', [
            'addon' => Addon::findOrFail($id),
            'facilities' => Facility::all(),
        ]);
    }

    public function update(UpdateAddonRequest $request)
    {
        $this->addons->update($request->addon(), $request->addonData());

        return redirect()->route('admin.addons')->with('success', 'Addon updated successfully.');
    }

    public function archive(Request $request)
    {
        return view('admin.addons.archive', ['addons' => $this->addons->paginateArchived($request->input('search'))]);
    }
}
