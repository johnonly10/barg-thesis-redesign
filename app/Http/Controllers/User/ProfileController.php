<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Http\Requests\User\UpdateProfileImageRequest;
use App\Http\Requests\User\UpdateProfileRequest;
use App\Models\College;
use App\Models\Course;
use App\Models\Position;
use App\Services\Shared\FileUploadService;
use App\Services\User\AccountDashboardService;
use App\Services\User\CartService;
use App\Services\User\ProfileService;
use Illuminate\Support\Facades\Auth;

class ProfileController extends Controller
{
    public function dashboard(AccountDashboardService $dashboard)
    {
        return view('user.dashboard', $dashboard->data(Auth::user()));
    }

    public function show()
    {
        return view('user.profile.show', ['user' => Auth::user()->load('college', 'course')]);
    }

    public function edit($id)
    {
        // Users can only open their own profile.
        if ((int) $id !== Auth::id()) {
            return redirect()->route('user.profile')->with('error', 'User not found.');
        }

        return view('user.profile.edit', [
            'user' => Auth::user(),
            'colleges' => College::all(),
            'courses' => Course::all(),
            'positions' => Position::all(),
        ]);
    }

    public function update(UpdateProfileRequest $request, ProfileService $profiles, CartService $cart)
    {
        $profiles->update($request->user(), $request->validated(), $request->selectedRole());

        if (session()->has('url.intended')) {
            return redirect()->to(session()->pull('url.intended'))
                ->with('profile_completed', 'Your profile has been successfully updated!');
        }

        return redirect()->route($cart->isEmpty() ? 'shop.index' : 'cart.checkout')
            ->with('success', 'Profile updated successfully.');
    }

    public function editImage()
    {
        return view('user.profile.edit-image', ['user' => Auth::user()]);
    }

    public function updateImage(UpdateProfileImageRequest $request, FileUploadService $uploads)
    {
        try {
            $uploads->replaceProfileImage($request->user(), $request->file('profile_image'));
        } catch (\Exception $e) {
            report($e);

            return redirect()->back()
                ->with('error', 'An error occurred while updating your profile image. Please try again.');
        }

        return redirect()->route('user.profile')->with('success', 'Profile image updated successfully.');
    }

    public function destroyImage(FileUploadService $uploads)
    {
        try {
            $deleted = $uploads->deleteProfileImage(Auth::user());
        } catch (\Exception $e) {
            report($e);

            return redirect()->route('user.profile')
                ->with('error', 'An error occurred while deleting your profile image. Please try again.');
        }

        return $deleted
            ? redirect()->route('user.profile')->with('success', 'Profile image deleted successfully.')
            : redirect()->route('user.profile')->with('error', 'No profile image found to delete.');
    }

    public function collegeCourses(College $college)
    {
        return response()->json($college->courses->map->only(['id', 'name']));
    }
}
