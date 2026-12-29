<?php

namespace App\Services\User;

use App\Models\User;

class ProfileService
{
    /**
     * Save the profile. Details that do not belong to the selected role are cleared.
     */
    public function update(User $user, array $data, ?string $role): User
    {
        // A role can be chosen only once.
        if ($user->role !== $role && $user->role_change_allowed) {
            $user->role = $role;
            $user->role_change_allowed = false;
        }

        $user->phone_number = $data['phone_number'];
        $user->sex = $data['sex'];
        $user->year_level = $role === 'student' ? $data['year_level'] : null;
        $user->college_id = $role === 'student' ? $data['college_id'] : null;
        $user->course_id = $role === 'student' ? $data['course_id'] : null;
        $user->position_id = $role === 'employee' ? $data['position_id'] : null;
        $user->save();

        return $user;
    }
}
