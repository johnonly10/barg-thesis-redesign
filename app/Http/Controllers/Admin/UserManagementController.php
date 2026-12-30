<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreUserRequest;
use App\Http\Requests\Admin\UpdateUserRequest;
use App\Models\College;
use App\Models\Course;
use App\Models\Position;
use App\Models\User;
use App\Services\Admin\UserManagementService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class UserManagementController extends Controller
{
    public function __construct(private UserManagementService $users) {}

    public function index(Request $request)
    {
        $users = $this->users->paginate($request->only(['search', 'year_level', 'college_id', 'course_id', 'email_filter', 'sort_by']));

        if ($request->ajax()) {
            return response()->json([
                'users' => view('admin.users.partials.table', compact('users'))->render(),
                'pagination' => view('admin.users.partials.pagination', compact('users'))->render(),
                'count' => $users->total(),
            ]);
        }

        return view('admin.users.index', [
            'users' => $users,
            'colleges' => College::orderBy('name')->get(),
            'courses' => Course::with('college')->orderBy('name')->get(),
        ]);
    }

    public function create()
    {
        return view('admin.users.create', [
            'colleges' => College::all(),
            'courses' => Course::all(),
            'positions' => Position::orderBy('name')->get(),
        ]);
    }

    public function store(StoreUserRequest $request)
    {
        try {
            $user = $this->users->create($request->validated(), $request->isAdminForm());
        } catch (\Exception $e) {
            Log::error('User creation failed: ' . $e->getMessage());

            return back()->withInput()->withErrors(['error' => 'Failed to create user. Please try again.']);
        }

        $message = $request->isAdminForm() ? 'Admin has been added successfully!' : 'User has been added successfully!';

        return redirect()->route('admin.users')->with('status', $message . ($this->users->sendPasswordLink($user)
            ? " A link to set the password was sent to {$user->email}."
            : ' The e-mail with the password link could not be sent. Ask them to use "Forgot password" on the login page.'));
    }

    public function edit($id)
    {
        return view('admin.users.edit', [
            'user' => User::findOrFail($id),
            'colleges' => College::all(),
            'courses' => Course::all(),
            'positions' => Position::orderBy('name')->get(),
        ]);
    }

    public function update(UpdateUserRequest $request)
    {
        $this->users->update($request->account(), $request->validated());

        return redirect()->route('admin.users')->with('status', 'User has been updated successfully!');
    }

    public function filter(Request $request)
    {
        return response()->json(
            User::when($request->input('year_level'), fn ($query, $level) => $query->where('year_level', $level))->get()
        );
    }

    public function search(Request $request)
    {
        return response()->json($this->users->search($request->input('query')));
    }

    public function coursesByCollege($collegeId)
    {
        return response()->json(
            Course::where('college_id', $collegeId)->select('id', 'code', 'name')->orderBy('name')->get()
        );
    }
}
