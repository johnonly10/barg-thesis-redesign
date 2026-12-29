<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Concerns\ArchivesRecords;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreCollegesRequest;
use App\Http\Requests\Admin\UpdateCollegeRequest;
use App\Models\College;
use App\Services\Admin\CollegeService;
use Illuminate\Http\Request;

class CollegeController extends Controller
{
    use ArchivesRecords;

    protected function archivableModel(): string
    {
        return College::class;
    }

    protected function indexRoute(): string
    {
        return 'admin.colleges.index';
    }

    protected function archiveRoute(): string
    {
        return 'admin.colleges.archive';
    }

    public function __construct(private CollegeService $colleges) {}

    /**
     * The colleges page shows its own message after archiving.
     */
    protected function archivedMessage(): string
    {
        return '';
    }

    public function index(Request $request)
    {
        return view('admin.colleges.index', [
            'colleges' => College::search($request->input('search'))->orderBy('name')->paginate(15),
        ]);
    }

    public function create()
    {
        return view('admin.colleges.create');
    }

    public function store(StoreCollegesRequest $request)
    {
        $added = $this->colleges->createMany($request->validated('colleges'));

        if (empty($added)) {
            return redirect()->back()
                ->with('error', 'All colleges you tried to add already exist in the database.')
                ->withInput();
        }

        return redirect()->route('admin.colleges.index')->with('success', count($added) > 1
            ? 'Colleges added successfully: ' . implode(', ', $added)
            : 'College added successfully!');
    }

    public function edit($id)
    {
        return view('admin.colleges.edit', ['college' => College::findOrFail($id)]);
    }

    public function update(UpdateCollegeRequest $request)
    {
        try {
            $this->colleges->update($request->college(), $request->validated());
        } catch (\Exception $e) {
            return redirect()->back()
                ->with('error', 'Error updating college: ' . $e->getMessage())
                ->withInput();
        }

        return redirect()->route('admin.colleges.index')->with('success', 'College updated successfully!');
    }

    public function archive(Request $request)
    {
        return view('admin.colleges.archive', [
            'colleges' => College::onlyTrashed()->search($request->input('search'))->paginate(10),
        ]);
    }
}
