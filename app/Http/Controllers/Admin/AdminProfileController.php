<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateAdminPhoneRequest;
use App\Http\Requests\Admin\UpdateAdminProfileImageRequest;
use App\Http\Requests\Admin\UpdateAdminProfileRequest;
use App\Models\Position;
use App\Services\Shared\FileUploadService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class AdminProfileController extends Controller
{
    public function show()
    {
        return view('admin.profile.show', [
            'user' => Auth::user(),
            'positions' => Position::orderBy('name', 'asc')->get(),
        ]);
    }

    public function updatePhone(UpdateAdminPhoneRequest $request)
    {
        $request->user()->update(['phone_number' => $request->normalizedPhoneNumber()]);

        return redirect()->route('admin.profile.index')->with('success', 'Phone Number updated successfully!');
    }

    public function update(UpdateAdminProfileRequest $request)
    {
        $user = $request->user();
        $user->position_id = $request->position_id;

        if ($request->filled('password')) {
            $user->password = Hash::make($request->password);
        }

        $user->save();

        return redirect()->route('admin.profile.index')->with('success', $request->filled('password')
            ? 'Profile and password updated successfully!'
            : 'Profile updated successfully!');
    }

    public function updateImage(UpdateAdminProfileImageRequest $request, FileUploadService $uploads)
    {
        $uploads->replaceProfileImage($request->user(), $request->file('profile_image'));

        return response()->json([
            'success' => true,
            'message' => 'Profile image updated successfully!',
            'image_url' => $request->user()->profile_image_url,
        ]);
    }
}
