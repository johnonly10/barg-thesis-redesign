<?php

namespace App\Services\Admin;

use App\Models\Position;
use App\Models\User;
use App\Notifications\AccountCreatedNotification;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

class UserManagementService
{
    public function paginate(array $filters): LengthAwarePaginator
    {
        $filters = array_filter($filters, 'filled');

        $query = User::with(['college', 'course'])
            ->when($filters['search'] ?? null, fn (Builder $query, $term) => $this->applySearch($query, $term))
            ->when($filters['email_filter'] ?? null, fn (Builder $query, $domain) => $query->where('email', 'like', '%@' . $domain));

        foreach (['year_level', 'college_id', 'course_id'] as $column) {
            $query->when($filters[$column] ?? null, fn (Builder $query, $value) => $query->where($column, $value));
        }

        match ($filters['sort_by'] ?? 'newest') {
            'oldest' => $query->orderBy('created_at', 'asc'),
            'name_asc' => $query->orderBy('name', 'asc'),
            'name_desc' => $query->orderBy('name', 'desc'),
            default => $query->orderBy('created_at', 'desc'),
        };

        return $query->paginate(10);
    }

    /**
     * Create an admin or a customer account from the "add user" forms.
     * Nobody knows its first password: the owner chooses one through the link of sendPasswordLink().
     */
    public function create(array $data, bool $isAdmin): User
    {
        $data['password'] = Hash::make(Str::random(40));

        if ($isAdmin) {
            $data['utype'] = User::TYPE_ADMIN;
            $data['role'] = 'employee';
            $data['password_set'] = true;
        } else {
            $data['utype'] = User::TYPE_USER;
            $data['password_set'] = false;
            $data['sex'] = 'male';

            if ($data['role'] !== 'student') {
                $data['year_level'] = $data['college_id'] = $data['course_id'] = null;
            }
        }

        $data['isDefault'] = false;
        $data['position_id'] = $this->positionIdFromName($data);

        return User::create($data);
    }

    /**
     * E-mail the link to choose the first password. Returns false when the mail could not be sent; the account stays.
     */
    public function sendPasswordLink(User $user): bool
    {
        return rescue(fn () => Password::sendResetLink(
            ['email' => $user->email],
            fn (User $user, string $token) => $user->notify(new AccountCreatedNotification($token))
        ) === Password::RESET_LINK_SENT, false);
    }

    /**
     * Update the contact and school details that belong to the role of the user.
     */
    public function update(User $user, array $data): User
    {
        $isStudent = $user->isStudent();

        $user->phone_number = $data['phone_number'] ?? null;
        $user->year_level = $isStudent ? $data['year_level'] : null;
        $user->college_id = $isStudent ? $data['college_id'] : null;
        $user->course_id = $isStudent ? $data['course_id'] : null;
        $user->position_id = $user->holdsPosition() ? $data['position_id'] : null;
        $user->save();

        return $user;
    }

    public function search(?string $term): Collection
    {
        return User::where('name', 'LIKE', "%{$term}%")
            ->orWhere('email', 'LIKE', "%{$term}%")
            ->get();
    }

    /**
     * The "add user" form takes the position as text; link it when it matches a known position.
     */
    private function positionIdFromName(array $data): ?int
    {
        if ($data['role'] !== 'employee' || empty($data['position'])) {
            return null;
        }

        return Position::where('name', $data['position'])->value('id');
    }

    private function applySearch(Builder $query, string $term): Builder
    {
        $matchesCodeOrName = fn ($related) => $related->where('code', 'like', "%{$term}%")->orWhere('name', 'like', "%{$term}%");

        return $query->where(fn ($q) => $q
            ->where('name', 'like', "%{$term}%")
            ->orWhere('email', 'like', "%{$term}%")
            ->orWhereHas('college', $matchesCodeOrName)
            ->orWhereHas('course', $matchesCodeOrName));
    }
}
