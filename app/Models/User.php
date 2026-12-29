<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Models\College;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;

use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    public const TYPE_USER = 'USR';

    public const TYPE_ADMIN = 'ADM';

    public const TYPE_DIRECTOR = 'DIR';

    public const ROLES = ['student', 'employee', 'non-employee'];

    public const YEAR_LEVELS = ['1st Year', '2nd Year', '3rd Year', '4th Year', '5th Year'];

    protected $fillable = [
        'name',
        'email',
        'password',
        'password_set',
        'profile_image',
        'utype',
        'role',
        'sex',
        'position_id',
        'phone_number',
        'year_level',
        'course_id',
        'college_id',
        'isDefault',
        'colleges',
    ];

    public function isAdmin(): bool
    {
        return $this->utype === self::TYPE_ADMIN;
    }

    public function isDirector(): bool
    {
        return $this->utype === self::TYPE_DIRECTOR;
    }

    /**
     * Admins and directors share the admin panel.
     */
    public function canAccessAdminPanel(): bool
    {
        return $this->isAdmin() || $this->isDirector();
    }

    public function isStudent(): bool
    {
        return $this->role === 'student';
    }

    /**
     * Employees and admins hold a position in the university.
     */
    public function holdsPosition(): bool
    {
        return $this->role === 'employee' || $this->isAdmin();
    }

    public function getProfileImageUrlAttribute()
    {
        if ($this->profile_image) {
            return Storage::disk('public')->url($this->profile_image);
        }
        return asset('images/profile.jpg');
    }

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'password_set' => 'boolean',
        ];
    }

    public function getEmailForVerification()
    {
        return strtolower($this->email);
    }

    public function setEmailAttribute($value)
    {
        $this->attributes['email'] = strtolower($value);
    }

    public function orders()
    {
        return $this->hasMany(Order::class);
    }

    /** Products saved for later, newest first. */
    public function wishlist()
    {
        return $this->belongsToMany(Product::class, 'wishlists')->withTimestamps()->orderByPivot('created_at', 'desc');
    }

    public function reviews()
    {
        return $this->hasMany(Review::class);
    }

    public function facilities()
    {
        return $this->hasMany(Facility::class);
    }
    public function contacts()
    {
        return $this->hasMany(Contact::class);
    }

    public function sentReplies()
    {
        return $this->hasMany(ContactReply::class, 'admin_id');
    }
    public function payments()
    {
        return $this->hasMany(Payment::class);
    }

    public function college()
    {
        return $this->belongsTo(College::class);
    }

    public function course()
    {
        return $this->belongsTo(Course::class);
    }

    public function position()
    {
        return $this->belongsTo(Position::class);
    }

    public function addons()
    {
        return $this->hasMany(Addon::class);
    }
}
