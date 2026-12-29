<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Concerns\ArchivesRecords;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StorePositionRequest;
use App\Http\Requests\Admin\UpdatePositionRequest;
use App\Models\Position;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PositionController extends Controller
{
    use ArchivesRecords;

    protected function archivableModel(): string
    {
        return Position::class;
    }

    protected function indexRoute(): string
    {
        return 'positions.index';
    }

    protected function archiveRoute(): string
    {
        return 'positions.archive';
    }

    public function index(Request $request)
    {
        return view('admin.positions.index', [
            'positions' => Position::search($request->input('search'))->orderBy('name')->paginate(10),
        ]);
    }

    public function create()
    {
        return view('admin.positions.create');
    }

    public function store(StorePositionRequest $request)
    {
        DB::transaction(function () use ($request) {
            foreach ($request->positions() as $position) {
                Position::create($position);
            }
        });

        return redirect()->route('positions.index')->with('success', $request->has('positions')
            ? 'Positions created successfully.'
            : 'Position created successfully.');
    }

    public function edit(Position $position)
    {
        return view('admin.positions.edit', compact('position'));
    }

    public function update(UpdatePositionRequest $request, Position $position)
    {
        $position->update($request->validated());

        return redirect()->route('positions.index')->with('success', 'Position updated successfully.');
    }

    public function archive(Request $request)
    {
        return view('admin.positions.archive', [
            'positions' => Position::onlyTrashed()->search($request->input('search'))->orderBy('deleted_at', 'desc')->paginate(10),
        ]);
    }
}
