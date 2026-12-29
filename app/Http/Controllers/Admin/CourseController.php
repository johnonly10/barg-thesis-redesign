<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Concerns\ArchivesRecords;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreCourseRequest;
use App\Http\Requests\Admin\UpdateCourseRequest;
use App\Models\College;
use App\Models\Course;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CourseController extends Controller
{
    use ArchivesRecords;

    protected function archivableModel(): string
    {
        return Course::class;
    }

    protected function indexRoute(): string
    {
        return 'admin.courses.index';
    }

    protected function archiveRoute(): string
    {
        return 'admin.courses.archive';
    }

    public function index(Request $request)
    {
        return view('admin.courses.index', [
            'courses' => Course::with('college')->search($request->input('search'))->orderBy('courses.name')->paginate(10),
        ]);
    }

    public function create()
    {
        return view('admin.courses.create', ['colleges' => College::all()]);
    }

    public function store(StoreCourseRequest $request)
    {
        $courses = $request->courses();

        DB::transaction(fn () => array_map(fn (array $course) => Course::create($course), $courses));

        return redirect()->route('admin.courses.index')->with('success', count($courses) > 1
            ? count($courses) . ' courses created successfully: ' . implode(', ', array_column($courses, 'code')) . '.'
            : 'Course created successfully.');
    }

    public function edit(Course $course)
    {
        return view('admin.courses.edit', [
            'course' => $course,
            'colleges' => College::orderBy('name', 'asc')->get(),
        ]);
    }

    public function update(UpdateCourseRequest $request, Course $course)
    {
        $course->update($request->validated());

        return redirect()->route('admin.courses.index')->with('success', 'Course updated successfully.');
    }

    public function archive(Request $request)
    {
        $search = $request->input('search');
        $courses = Course::onlyTrashed()
            ->with(['college' => fn ($query) => $query->withTrashed()])
            ->search($search, ['name', 'code'])
            ->orderBy('deleted_at', 'desc')
            ->paginate(10);

        return view('admin.courses.archive', compact('courses', 'search'));
    }
}
